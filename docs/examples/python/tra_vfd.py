"""TRA VFD sandbox connector. Sign and submit a single stored XML payload."""
import argparse
import base64
import os
import time
from pathlib import Path
from urllib.parse import urlsplit
from xml.etree import ElementTree as ET

import requests
from cryptography.exceptions import UnsupportedAlgorithm
from cryptography.hazmat.primitives import hashes
from cryptography.hazmat.primitives.asymmetric import padding, rsa
from cryptography.hazmat.primitives.serialization import pkcs12
from defusedxml.ElementTree import fromstring
from defusedxml.common import DefusedXmlException

SANDBOX = "https://virtual.tra.go.tz/efdmsRctApi"


class VfdError(Exception):
    pass


def read_xml(data):
    try:
        return fromstring(data, forbid_dtd=True)
    except (ET.ParseError, DefusedXmlException):
        raise VfdError("Invalid or unsafe XML.") from None


class TraVfd:
    def __init__(self, config, session=None):
        self.config = config
        self.http = session if session is not None else requests.Session()
        self.token = ""
        self.expires = 0

    def need(self, name):
        value = self.config.get("TRA_" + name)
        if not value:
            raise VfdError("Set TRA_" + name)
        return value

    def post(self, path, *, headers=None, data=None):
        base = self.config.get("TRA_BASE_URL") or SANDBOX
        address = urlsplit(base)
        if (address.scheme != "https" or not address.hostname or address.username is not None
                or address.query or address.fragment):
            raise VfdError("TRA_BASE_URL must be an approved HTTPS base URL.")
        try:
            response = self.http.post(
                base.rstrip("/") + path, headers=headers, data=data,
                timeout=(5, 25), allow_redirects=False,
            )
        except requests.RequestException:
            raise VfdError("TRA request failed. Check connectivity and delivery status.") from None
        if not 200 <= response.status_code < 300:
            raise VfdError(f"TRA returned HTTP {response.status_code}.")
        return response

    def access_token(self):
        if time.monotonic() < self.expires:
            return self.token
        started = time.monotonic()
        response = self.post("/vfdtoken", data={
            "username": self.need("USERNAME"),
            "password": self.need("PASSWORD"),
            "grant_type": "password",
        })
        try:
            body = response.json()
            token = body["access_token"]
            lifetime = int(body["expires_in"])
            if not isinstance(token, str) or not token or any(c.isspace() for c in token):
                raise ValueError
            if body.get("token_type", "bearer").lower() != "bearer" or lifetime <= 0:
                raise ValueError
        except (ValueError, KeyError, TypeError, AttributeError):
            raise VfdError("TRA returned an invalid token response.") from None
        self.token = token
        self.expires = started + lifetime
        if time.monotonic() >= self.expires:
            raise VfdError("TRA token expired before it could be used.")
        return token

    def signed_message(self, payload):
        try:
            key, _, _ = pkcs12.load_key_and_certificates(
                Path(self.need("PFX_PATH")).read_bytes(),
                self.need("PFX_PASSWORD").encode("utf-8"),
            )
            if not isinstance(key, rsa.RSAPrivateKey):
                raise VfdError("The TRA certificate bundle must contain an RSA private key.")
            signature = key.sign(payload, padding.PKCS1v15(), hashes.SHA1())
        except (OSError, ValueError, UnsupportedAlgorithm):
            raise VfdError("Cannot load the certificate or sign the XML.") from None
        return (b"<EFDMS>" + payload + b"<EFDMSSIGNATURE>" + base64.b64encode(signature)
                + b"</EFDMSSIGNATURE></EFDMS>")

    def exchange(self, operation, payload):
        methods = {
            "register": ("REGDATA", "/api/vfdRegReq", "EFDMSRESP", None, None),
            "receipt": ("RCT", "/api/efdmsRctInfo", "RCTACK", "RCTNUM", "vfdrct"),
            "z-report": ("ZREPORT", "/api/efdmszreport", "ZACK", "ZNUMBER", "vfdzreport"),
        }
        tag, path, ack_tag, reference, route = methods[operation]
        payload = payload.strip()
        if b"{{" in payload:
            raise VfdError("Replace every XML template placeholder before submitting.")
        if not payload.startswith(f"<{tag}>".encode()) or not payload.endswith(f"</{tag}>".encode()):
            raise VfdError(f"Supply a UTF-8 <{tag}> block without an XML declaration.")
        try:
            node = read_xml(payload.decode("utf-8"))
        except UnicodeDecodeError:
            raise VfdError("The payload must be UTF-8.") from None
        expected = node.findtext(reference, "").strip() if reference else None
        if reference and (not expected or not expected.isascii() or not expected.isdecimal()):
            raise VfdError(f"Supply a numeric {reference}.")
        headers = {
            "Content-Type": "application/xml",
            "Cert-Serial": base64.b64encode(self.need("CERT_SERIAL").encode()).decode("ascii"),
        }
        message = self.signed_message(payload)
        if route is None:
            headers["Client"] = "webapi"
        else:
            route_setting = "TRA_RECEIPT_ROUTING_KEY" if operation == "receipt" else "TRA_Z_ROUTING_KEY"
            headers["Routing-Key"] = self.config.get(route_setting) or route
            headers["Authorization"] = "bearer " + self.access_token()
        response = self.post(path, headers=headers, data=message)
        root = read_xml(response.content)
        matches = [root] if root.tag == ack_tag else root.findall(ack_tag) if root.tag == "EFDMS" else []
        if len(matches) != 1:
            raise VfdError(f"Missing or ambiguous {ack_tag} acknowledgment.")
        ack = matches[0]
        codes = ack.findall("ACKCODE")
        code = (codes[0].text or "").strip() if len(codes) == 1 else ""
        if code != "0":
            label = code if code.isascii() and code.isdecimal() and len(code) <= 12 else "invalid"
            raise VfdError(f"TRA did not acknowledge success (ACKCODE {label}).")
        if reference:
            values = ack.findall(reference)
            echoed = (values[0].text or "").strip() if len(values) == 1 else ""
            if not echoed.isascii() or not echoed.isdecimal() or echoed.lstrip("0") != expected.lstrip("0"):
                raise VfdError(f"TRA acknowledgment does not match the submitted {reference}.")
        return response.content


def run(client, operation, input_path, output_path):
    payload = Path(input_path).read_bytes()
    # Reserve a private destination before a request with side effects.
    fd = os.open(output_path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(fd, "wb") as target:
        target.write(client.exchange(operation, payload))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("operation", choices=("register", "receipt", "z-report"))
    parser.add_argument("payload")
    parser.add_argument("ack_file")
    args = parser.parse_args()
    try:
        run(TraVfd(os.environ), args.operation, args.payload, args.ack_file)
    except (OSError, VfdError) as error:
        parser.exit(1, f"{error}\n")
    print("TRA returned ACKCODE 0. Acknowledgment saved.")


if __name__ == "__main__":
    main()
