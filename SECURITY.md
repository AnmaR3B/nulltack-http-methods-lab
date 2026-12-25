# Security Policy

## This is a deliberately vulnerable application

NullTack — Dangerous HTTP Methods Lab is a **training target**. It intentionally enables
insecure behaviour (PUT file upload, unauthenticated DELETE, TRACE/XST). This is by design.

- **Do not report the intentional lab vulnerabilities as bugs** — they are the lesson.
- **Run it only on `localhost` or an isolated private lab network.** The endpoint refuses
  requests from public IP addresses, but that is a safety net, not a licence to expose it.
- **Never deploy it on a shared host, a production server, or the public internet.**

## Reporting a real issue

If you find a problem that is *not* one of the intended lab vulnerabilities — for example the
localhost/private-range guard can be bypassed from a public address, or the app writes outside
the `uploads/` sandbox — please open an issue, or contact NullTack at nulltack.com.

## Authorised use only

Use this lab only against systems you own or are explicitly authorised to test.

© 2026 NullTack — nulltack.com · Author: Anmar (AnmaR)
