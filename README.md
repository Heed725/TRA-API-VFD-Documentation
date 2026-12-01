# TRA VFD API Developer Guide

[Open the GitHub Pages guide once published](https://heed725.github.io/TRA-API-VFD-Documentation/)

A community guide to integrating billing systems with the Tanzania Revenue Authority Virtual Fiscal Device API. It covers onboarding, registration, bearer tokens, XML signing, fiscal receipts, Z reports, and acknowledgment handling. The samples cover PHP, Laravel, Python and Django.

## Open locally

Run this from the repository root and visit [http://localhost:8000](http://localhost:8000/).

```bash
python -m http.server 8000 --directory docs
```

## Publish on GitHub Pages

In [Settings → Pages](https://github.com/Heed725/TRA-API-VFD-Documentation/settings/pages), choose **Deploy from a branch**, select **main** and **/docs**, then save. GitHub builds the site from those static files.

Connector source files live under [docs/examples](docs/examples). They run on your server or workstation with your sandbox certificate and credentials. Use TRA's current onboarding specification for your device.

## Credit

The protocol guide draws on [Alpha Olomi's tra-docs](https://github.com/alphaolomi/tra-docs) and its contributors. The connector samples were written for this guide.
