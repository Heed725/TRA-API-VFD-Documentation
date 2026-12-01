# TRA VFD API Developer Guide

[![Live guide](docs/assets/badges/live-guide.png)](https://heed725.github.io/TRA-API-VFD-Documentation/) [![PHP](docs/assets/badges/php.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#php) [![Laravel](docs/assets/badges/laravel.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#laravel) [![Python](docs/assets/badges/python.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#python) [![Django](docs/assets/badges/django.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#django)

**[Open the live TRA VFD Developer Guide](https://heed725.github.io/TRA-API-VFD-Documentation/)** · [Official TRA website](https://www.tra.go.tz/)

A community guide to integrating billing systems with the Tanzania Revenue Authority Virtual Fiscal Device API. It covers onboarding, registration, bearer tokens, XML signing, fiscal receipts, Z reports, and acknowledgment handling. The samples cover PHP, Laravel, Python and Django.

## API reference

The [API reference](https://heed725.github.io/TRA-API-VFD-Documentation/api-reference.html) covers endpoint headers, registration responses, token handling, receipt and invoice fields, counters, Z report layouts, signatures, acknowledgments, and retry rules.

**Disclaimer.** This independent community guide is unaffiliated with TRA. The examples are illustrative. If anything is unclear or differs from your onboarding pack, refer to the original technical documents issued by TRA for your device. Ask [TRA](https://www.tra.go.tz/) or your authorised integration provider for the current specification, approved XML samples, and production requirements. [Alpha Olomi’s tra-docs](https://tra-docs.netlify.app/) is a community reference.

## Open locally

Run this from the repository root and visit [http://localhost:8000](http://localhost:8000/).

```bash
python -m http.server 8000
```

GitHub Pages publishes from the root of `main`. The site starts at `index.html`. Connector source files live under [docs/examples](docs/examples). They run on your server or workstation with your sandbox certificate and credentials. Use TRA's current onboarding specification for your device.

## Extra Knowledge

### EasyVFD

[EasyVFD by MikeMasam](https://github.com/mikemasam/easyvfd) is a TypeScript service for TRA VFD integration. It runs on Bun, stores records in MySQL, and accepts JSON at `POST /api/receipts/create`. The create response includes `data.rctv_num`. Separate jobs upload receipts and Z reports to TRA. The create response confirms local issuance. Review the upload job’s TRA acknowledgment separately before recording delivery as accepted. See the [upstream setup and API examples](https://github.com/mikemasam/easyvfd/blob/master/readme.md).

### Paper sizes and invoice QR codes

Thermal stock is specified as **paper width × outside roll diameter**. Check the paper width, maximum roll diameter, and core against your printer. Receipt length depends on the content.

| Format | Dimensions | Typical use |
| --- | --- | --- |
| 58 mm thermal profile | 57 × 40 mm or 57 × 50 mm rolls | Handheld EFDs and mobile printers |
| 80 mm thermal profile | 80 × 70 mm or 80 × 80 mm rolls | Desktop POS printers |
| A4 portrait | 210 × 297 mm sheet | Detailed B2B tax invoices and VFD PDFs |
| A5 portrait | 148 × 210 mm sheet | Shorter commercial invoices and compact copies |

The thermal samples use 48 mm and 70 mm of content width, with 27 mm and 30 mm QR codes respectively. The A4 and A5 examples use fixed sheet formats for printing or Save as PDF.

The printable HTML sample lets you switch among the four paper formats and between a cash receipt and a credit invoice. A cash receipt displays the amount paid. The credit invoice displays the balance due. Each demo prints a scannable QR and a readable verification code. In your integration, build the QR from the **approved TRA verification URL** and the **stored `RCTVNUM`** (EasyVFD calls it `rctv_num`). Keep the same code when reprinting.

- [Open the interactive receipt and invoice sample](https://heed725.github.io/TRA-API-VFD-Documentation/docs/examples/printing/receipt.html)
- [Open the A4 invoice sample](https://heed725.github.io/TRA-API-VFD-Documentation/docs/examples/printing/receipt.html?paper=a4&document=invoice) · [Open the A5 invoice sample](https://heed725.github.io/TRA-API-VFD-Documentation/docs/examples/printing/receipt.html?paper=a5&document=invoice)
- [Read the printing and invoicing walkthrough](https://heed725.github.io/TRA-API-VFD-Documentation/#receipt-printing)
- [View the HTML/CSS receipt template](docs/examples/printing/receipt.html) · [View the Python QR generator](docs/examples/printing/make_verification_qr.py)

![Sample result showing a 58 mm cash receipt and an 80 mm credit invoice with QR codes](docs/examples/printing/sample-result.png)

![Sample A4 and A5 credit invoices with QR codes](docs/examples/printing/sheet-sample.png)

## Credits

<a href="https://www.tra.go.tz/"><img src="docs/assets/tra-logo.png" alt="Tanzania Revenue Authority logo" width="88"></a>

The logo is sourced from the [Tanzania Revenue Authority](https://www.tra.go.tz/public/dist/images/tra-logo.png).

The protocol guide draws on [Alpha Olomi's tra-docs](https://github.com/alphaolomi/tra-docs) and its contributors. The connector samples were written for this guide.
