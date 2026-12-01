# Add to your Django settings.py.
import os

TRA_VFD = {
    name: os.environ[name]
    for name in (
        "TRA_BASE_URL", "TRA_CERT_SERIAL", "TRA_PFX_PATH", "TRA_PFX_PASSWORD",
        "TRA_USERNAME", "TRA_PASSWORD", "TRA_RECEIPT_ROUTING_KEY", "TRA_Z_ROUTING_KEY",
    )
    if name in os.environ
}
