"""Generate a QR PNG from a verification URL and a stored VFD receipt code."""
import argparse
from urllib.parse import quote, urlsplit

import qrcode


def make_qr(verification_base: str, receipt_code: str, output: str) -> str:
    base = urlsplit(verification_base)
    if (base.scheme != "https" or not base.hostname or base.username is not None
            or base.query or base.fragment):
        raise ValueError("Use the approved HTTPS verification base without a query or fragment.")
    if not receipt_code or receipt_code.strip() != receipt_code or receipt_code in {".", ".."}:
        raise ValueError("Use the exact stored RCTVNUM or EasyVFD rctv_num.")
    # This example applies to a profile where the code is the final path segment.
    url = f"{verification_base.rstrip('/')}/{quote(receipt_code, safe='')}"
    qr = qrcode.QRCode(error_correction=qrcode.constants.ERROR_CORRECT_M, box_size=8, border=4)
    qr.add_data(url)
    qr.make(fit=True)
    qr.make_image(fill_color="black", back_color="white").save(output)
    return url


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("verification_base")
    parser.add_argument("receipt_code")
    parser.add_argument("output")
    arguments = parser.parse_args()
    try:
        print(make_qr(arguments.verification_base, arguments.receipt_code, arguments.output))
    except (ValueError, OSError) as exc:
        parser.exit(1, f"{exc}\n")
