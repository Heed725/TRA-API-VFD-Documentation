# TRA VFD API Developer Guide

[![Live guide](docs/assets/badges/live-guide.png)](https://heed725.github.io/TRA-API-VFD-Documentation/) [![PHP](docs/assets/badges/php.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#php) [![Laravel](docs/assets/badges/laravel.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#laravel) [![Python](docs/assets/badges/python.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#python) [![Django](docs/assets/badges/django.png)](https://heed725.github.io/TRA-API-VFD-Documentation/#django)

**[Open the live TRA VFD Developer Guide](https://heed725.github.io/TRA-API-VFD-Documentation/)** · [Official TRA website](https://www.tra.go.tz/)

A community guide to integrating billing systems with the Tanzania Revenue Authority Virtual Fiscal Device API. It covers onboarding, registration, bearer tokens, XML signing, fiscal receipts, Z reports, and acknowledgment handling. The samples cover PHP, Laravel, Python and Django.

## Open locally

Run this from the repository root and visit [http://localhost:8000](http://localhost:8000/).

```bash
python -m http.server 8000
```

GitHub Pages publishes from the root of `main`. The site starts at `index.html`. Connector source files live under [docs/examples](docs/examples). They run on your server or workstation with your sandbox certificate and credentials. Use TRA's current onboarding specification for your device.

## Credits

<a href="https://www.tra.go.tz/"><img src="docs/assets/tra-logo.png" alt="Tanzania Revenue Authority logo" width="88"></a>

The logo is sourced from the [Tanzania Revenue Authority](https://www.tra.go.tz/public/dist/images/tra-logo.png).

The protocol guide draws on [Alpha Olomi's tra-docs](https://github.com/alphaolomi/tra-docs) and its contributors. The connector samples were written for this guide.
