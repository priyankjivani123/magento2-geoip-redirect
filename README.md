# Magento 2 GeoIP Redirect (`Priyank_GeoIpRedirect`)

**Copyright (c) 2026 Priyank Jivani. All rights reserved.**

A lightweight, **Full Page Cache / Varnish-safe**, **Hyvä Themes (Strict CSP) & Luma compatible** Magento 2 GeoIP Redirect extension that detects visitor country from IP/headers and handles Store View redirection, Custom URL redirection, Currency switching, and Confirmation Popups without hurting SEO or cache hit rates.

## Key Features
- **Zero-Latency & Local GeoIP Detection:**
  - Auto-detects visitor country via Cloudflare / Nginx headers (`CF-IPCountry`, `GEOIP_COUNTRY_CODE`, `X-Country-Code`) with automatic fallback to a local `.mmdb` database (`geoip2/geoip2`).
  - One-click **Download & Import** in Magento Admin (`DB-IP Country Lite` free/no-key or `MaxMind GeoLite2` with encrypted license key) plus CLI command `php bin/magento priyank:geoip:download`.
  - Built-in **Admin Live IP Tester** and optional `?priyank_geoip_test=IT` QA query override.
- **Store View, Custom URL & Currency Rules:**
  - **Country → Store View** matrix (preserves equivalent page path when switching store views).
  - **Country → Custom URL** matrix (redirect specific countries to external domains or custom landing pages).
  - **Country → Currency** matrix (automatic display currency switch).
- **Automatic Redirect or Confirmation Popup (with Country Flags):**
  - Choose between **Automatic Redirect** or a clean **Confirmation Popup** (Centered Modal or Top Bar) featuring crisp **inline SVG country flags** (zero external CDN/CSP issues, works identically on Windows/macOS/iOS/Android) with customizable `{country}`, `{store}`, and `{currency}` placeholders.
  - **First-Visit & Manual Switch Respect:** Stores visitor choice in `priyank_geoip_decided` cookie and hooks into Magento's store switcher so manual switches are never overridden.
- **SEO & Restrictions:**
  - Built-in crawler ignore list (`Googlebot`, `Google-Extended`, `Bingbot`, `GPTBot`, `OAI-SearchBot`, etc.) + customizable User Agents.
  - Exclude URLs (`/checkout/`, `/customer/`, `/rest/`, `/graphql`, etc.) or restrict to specified URLs only.
  - IP / CIDR whitelist and optional Restricted Countries redirect.
- **FPC / Varnish & Hyvä Ready:**
  - Evaluates via a non-cacheable JSON endpoint (`/priyank_geoip/resolve/index`, `Cache-Control: no-store`) so Varnish/FPC pages remain 100% cacheable.
  - Zero jQuery/RequireJS dependency on storefront; registers inline script cleanly with `$hyvaCsp->registerInlineScript()`.

## Installation
```bash
# Option 1: App/code installation
cp -r magento2-geoip-redirect app/code/Priyank/GeoIpRedirect

# Enable module & compile
php bin/magento module:enable Priyank_GeoIpRedirect
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento cache:flush

# Download local GeoIP Country MMDB database
php bin/magento priyank:geoip:download
```

## Admin Configuration
Navigate to: **Stores → Configuration → Priyank → GeoIP Redirect**
1. Click **Download and Import GeoIP Database** (or run `php bin/magento priyank:geoip:download`).
2. Configure **Country to Store View Mapping** (e.g., `DE,AT,CH` → `German`, `IT,SM,VA` → `Italiano`).
3. Choose **Confirmation Popup** or **Automatic Redirect** and set **Enable GeoIP Redirect = Yes**.
4. Verify rules anytime using the built-in **Test IP Resolution** widget or `?priyank_geoip_test=IT` on the storefront.
