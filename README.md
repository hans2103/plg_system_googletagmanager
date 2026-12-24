# Joomla System Plugin - Google Tag Manager

A Joomla 6.x system plugin for Google Tag Manager (GTM) integration with GDPR-compliant consent mode support and full server-side tagging (sGTM) capabilities.

## Features

- Google Tag Manager integration (standard and server-side)
- GDPR consent mode support (grants/denials wired to `localStorage`)
- Automatic GTM script injection in HTML `<head>`
- Configurable GTM Container ID
- Frontend-only execution
- GTM Environments support (test before publishing live)
- Server-side tagging via your own sGTM domain
- **Google tag gateway** support: load `gtm.js` from the first-party measurement path on your own domain (e.g. Cloudflare)
- **Stape Custom Loader** support for enhanced ad blocker protection:
  - Paste the full snippet from the Stape dashboard
  - Or let the plugin call the Stape API to fetch it automatically
  - Or enter a Container Identifier for local deterministic obfuscation
  - Or enter the filename and params manually
- **Cookie Keeper** support for Safari ITP bypass (Stape power-up)
- Optional **native cookie consent banner** that works fully independently of GTM's client-side script loading

## Requirements

- Joomla 6.x
- PHP 8.3 or higher

## Installation

1. Download the latest release package from the [Releases](../../releases) page
2. In Joomla administrator, go to **Extensions** → **Manage** → **Install**
3. Upload and install the package
4. Go to **System** → **Plugins**
5. Find **System - Google Tag Manager** and enable it
6. Configure your GTM Container ID in the plugin settings

## Configuration

### Basic — Standard GTM

1. Navigate to **Extensions** → **Plugins**
2. Search for **Google Tag Manager** and open the plugin
3. Enter your **Container ID** (e.g. `GTM-XXXXXXX`)
4. Save and verify the GTM snippet appears in your page source

### Advanced — GTM Environments

Use this to target a specific GTM environment (e.g. a staging preview) instead of the published live container.

| Field | Description |
|---|---|
| **GTM Environment Auth Token** | The `gtm_auth` value from **GTM Admin → Environments → Actions → Get snippet** |
| **GTM Environment Name** | The `gtm_preview` value from the same snippet URL (e.g. `env-2`) |

Both fields must be filled in together. Leave both empty to use the live container.

---

## Google Tag Gateway

[Google tag gateway for advertisers](https://developers.google.com/tag-platform/tag-manager/gateway/setup-guide) serves `gtm.js` and all measurement requests from a path on your own domain (the *measurement path*, e.g. `/89w8`), set up in your CDN such as [Cloudflare](https://developers.cloudflare.com/google-tag-gateway/) or in the Google tag console.

With the gateway active on your domain, the container must be loaded once, through the measurement path. Cloudflare's gateway injects its own GTM loader at the top of `<head>` on every page (only for real browsers; `curl` does not see it). A second loader from the plugin, whether from `googletagmanager.com` or from the measurement path, downloads the container twice. GTM runs it only once, but the bytes are wasted.

| Field | Description |
|---|---|
| **Use Google tag gateway?** | Switch to gateway mode. Only shown while server-side tagging is off; server-side tagging takes precedence. |
| **Loader injected by the gateway?** | **Yes** (default, Cloudflare): the plugin adds no GTM loader and leaves loading to the gateway. **No**: the plugin loads `gtm.js` itself from the measurement path, for gateways that do not inject a loader. |
| **Measurement path** | Only for **No** above: the path configured for the gateway, e.g. `/89w8`. Letters, digits, dashes and underscores only; leading/trailing slashes are optional. Empty or invalid (e.g. a full URL): GTM loads from `googletagmanager.com`. |

In every mode the plugin keeps adding the Consent Mode defaults, as the first script in `<head>` (right after the opening tag, with the CSP nonce when Joomla's HTTP Headers plugin sets one), so they run before any loader.

When the plugin loads `gtm.js` itself, it uses a root-relative URL (`/89w8/gtm.js?id=GTM-XXXXXXX`), so it follows whichever host serves the page; the gateway works zone-wide, including subdomains.

To verify, check in a real browser (DevTools → Network): a single container request from the measurement path (Cloudflare's loader requests `/89w8/`), plus a tiny `gtg_health` request to `googletagmanager.com`, which is the gateway's own health check.

---

## Server-Side Tagging

Enable **Use server-side tagging?** to route GTM through your own sGTM container. The GTM JavaScript tag still loads in the visitor's browser, but tracking requests go to your server instead of directly to Google. Your server then forwards the data to configured destinations.

[Learn more about server-side tagging](https://developers.google.com/tag-platform/tag-manager/server-side)

### Required

| Field | Description |
|---|---|
| **Server-side GTM Domain** | The full URL of your sGTM container (e.g. `https://sst.example.com`). Must match the **Server Container URL** in **GTM Admin → Container Settings**. |

### Optional

| Field | Description |
|---|---|
| **Script Loader URL** | Override the domain used to load `gtm.js` in the `<head>`. Use this when your sGTM provider proxies the loader through a different domain (e.g. Stape Custom Loader with **Use original GTM code** enabled, e.g. `https://example.com/mos`). |
| **Server-side GTM Path** | Sub-path prefix if your sGTM scripts are not served from the domain root (e.g. `/gtm`). Leave empty in most setups. |

---

## Stape Custom Loader

The Stape [Custom Loader](https://stape.io/blog/custom-loader-for-google-tag-manager) power-up serves `gtm.js` through an obfuscated filename and query string to reduce ad blocker interference. The plugin supports several configuration methods, evaluated in priority order:

### Priority 1 — Paste snippet (recommended)

Copy the full code snippet from **Stape Dashboard → Container → Custom Loader** and paste it into the **Stape Custom Loader Script** textarea. The plugin strips `<script>` tags and HTML comments automatically. This method always produces the exact script Stape generates.

### Priority 2 — Stape API (automatic)

Fill in a **Container Identifier** and optionally a **Stape API Key**. The plugin calls Stape's API to fetch the obfuscated script and caches the result for 3 hours. If the API is unavailable the plugin falls back to local generation (Priority 3).

| Field | Where to find it |
|---|---|
| **Container Identifier** | Stape Dashboard → Container Settings (e.g. `kpxlywlp`) |
| **Stape API Key** | Stape Dashboard → Container Settings → Container API Key |

### Priority 3 — Local generation (automatic fallback)

When only a **Container Identifier** is set (and the API is unavailable or not configured), the plugin generates the obfuscated filename and query string locally using the same deterministic algorithm as Stape. The result is stable for a given identifier + GTM ID combination and requires no caching.

### Priority 4 — Manual override

Enter the exact values copied from the Stape-generated snippet:

| Field | Example |
|---|---|
| **Custom Script Filename** | `1afjvqgtsh.js` |
| **Custom Script Params** | `c1ky2=ARdJICU7...` |

Both fields must be filled in together.

### Cookie Keeper (Safari ITP support)

Enable **Cookie Keeper** to activate Stape's Cookie Keeper power-up. Safari 16.4+ visitors load the GTM script via a `kp`-prefixed identifier. Stape's server detects this prefix and responds with a server-side cookie carrying a 2-year expiry, bypassing Safari's ITP 7-day cap on JavaScript-set cookies.

Requires **Container Identifier** to be set.

---

## Consent Mode

The plugin injects a consent mode initialisation block before the GTM loader. Defaults are applied on first visit; on subsequent visits the stored consent from `localStorage` (`consentMode`) is used.

| Storage type | Default |
|---|---|
| `ad_storage` | denied |
| `ad_user_data` | denied |
| `ad_personalization` | denied |
| `analytics_storage` | denied |
| `personalization_storage` | denied |
| `functionality_storage` | granted |
| `security_storage` | granted |

A `gtm_consent_update` event is pushed to `dataLayer` after consent defaults are set, allowing GTM triggers to fire on consent state.

To update consent from your cookie banner, write a JSON object to `localStorage` under the key `consentMode` and reload the page (or push a `consent` update directly to `dataLayer`).

The stored value may be either a flat object of consent types (`{ "ad_storage": "granted", ... }`) or wrapped by the banner with extra metadata (`{ "consentMode": { "ad_storage": "granted", ... }, "expiration": ... }`). The plugin unwraps the inner `consentMode` object automatically when present, so both shapes work.

When the wrapped value carries an `expiration` timestamp (milliseconds since epoch) that has passed, the plugin discards the stored choice and falls back to the denied defaults, letting your banner re-prompt for fresh consent instead of replaying a stale choice.

---

## Native Consent Banner

By default the plugin assumes a consent banner is provided elsewhere (e.g. a Custom HTML tag inside your GTM container, such as the one in the [starter container](#google-tag-manager-container) below). Enable **Render the consent banner natively?** to have the plugin render and manage a self-contained cookie banner itself, independently of whether `gtm.js` loads — it writes directly to the same `localStorage['consentMode']` key and calls `gtag('consent', 'update', …)`.

| Field | Description |
|---|---|
| **Render the consent banner natively?** | Off by default (zero behaviour change). When enabled, the plugin's own banner handles consent end-to-end. |
| **Load GTM only after consent?** | Off by default. When on, the container loads only once the visitor accepts Analytics or Marketing (or did so on an earlier visit); after a refusal nothing is requested from Google. Tags that need no consent do not run before that either. No effect while the gateway injects the loader: Cloudflare keeps injecting it even with `setUpTag` off, so turn the gateway off there to use this option. |
| **Show Marketing category?** | On by default. Disable if the site runs no advertising/marketing tags, or must not (e.g. a site for children). Without the category no choice grants ad consent: *Accept all* keeps `ad_storage`, `ad_user_data` and `ad_personalization` denied, a stored choice made while the category was shown no longer grants them, and leftover `_gcl_*` data is removed. |
| **Load banner stylesheet?** | On by default. Turn it off when your site template styles the banner completely: `media/css/consent-banner.css` is a render-blocking request on every page. The template then also has to hide `.plg-consent-banner__preferences` until the dialog has `.is-preferences-open` (and hide `.plg-consent-banner__prompt` then), and position the `.plg-consent-banner__icon` reopen button. |
| **Consent validity (days)** | Default `365`. Number of days a visitor's choice remains valid before they're asked again. No fixed duration is legally mandated. |

When a visitor refuses a category, the banner also removes the cookies Google already set for it (`_ga*` / `_gid` for analytics, `_gcl_*` for marketing), on the current host and every parent domain.

The banner opens while the page is still loading, through a small inline script after its markup (with the CSP nonce when Joomla's HTTP Headers plugin sets one). Where the CSP blocks inline scripts, `media/js/consent-banner.js` opens it a little later.

**Avoid showing two banners at once** — if you enable this, disable or remove any existing consent banner tag inside your GTM container first.

The default banner is intentionally plain (functional/analytics/marketing categories, accept/reject/customize). To match your site's design, override `layouts/consent-banner.php` from a site template at:

```
templates/<your-template>/html/layouts/googletagmanager/consent-banner.php
```

It receives `$displayData['showMarketing']` (bool) and `$displayData['expirationMilliseconds']` (int), and must render markup using the same `data-consent-banner` / `data-consent-action` / `data-consent-category` / `data-consent-icon` attribute contract that `media/js/consent-banner.js` reads — the bundled layout in this plugin is the reference implementation for that contract.

---

## Google Tag Manager container

This plugin only injects the GTM loader and the consent-mode bootstrap; the tags, triggers and consent logic live inside your GTM container. A ready-to-import starter container is provided at [`docs/gtm-starter-container.json`](docs/gtm-starter-container.json).

**Import it:** GTM → *Admin* → *Import Container* → choose the file → import into a new or existing workspace (use *Merge* to keep your existing setup).

It contains:

| Item | Type | Purpose |
|---|---|---|
| `00.01 - Google Tag \| GA4` | Tag (Google tag) | Loads GA4; fires on the `gtm_consent_update` event |
| `98.00 - Consent Mode \| Cookie Wall` | Tag (Custom HTML) | Accessible cookie-wall modal (NL/EN) that writes the wrapped `consentMode` value and calls `gtag('consent', 'update', …)` |
| `Event - GTM Consent Update` | Trigger | Custom event matching `gtm_consent_update` (pushed by this plugin on every page load and by the banner after a choice) |
| `Consent State - *` | Variables | Read each consent type (`ad_storage`, `analytics_storage`, …) via the *GTM Consent State* community template |
| `Google Analytics \| GA4 \| Measurement ID` | Variable (Constant) | **Set this to your `G-XXXXXXXXXX` measurement ID after import** |
| `Consent Mode - privacy policy` | Variable (Constant) | Placeholder privacy-policy URL — point it at your own |

The plugin and this container are co-designed: the plugin sets the consent **defaults** and emits `gtm_consent_update`, which is the only trigger that fires GA4. The banner provides the UI and issues consent **updates**. The starter container is generic (no account, container or property IDs); GTM assigns fresh IDs on import.

---

## Development

### Version Numbering

This project uses the format `YY.WW.NN`:

- `YY` — Last 2 digits of the year (e.g. `26` for 2026)
- `WW` — ISO week number (e.g. `03` for week 3)
- `NN` — Incremental counter starting at `00` each week

Example: `26.03.00`, `26.03.01`, `26.04.00`

The version must be updated manually in `googletagmanager.xml`. The `update.xml` file is updated automatically by GitHub Actions on release.

### Git Workflow

This project follows the git-flow branching model:

| Branch | Purpose |
|---|---|
| `main` | Production-ready releases only |
| `develop` | Integration branch (default for development) |
| `feature/*` | New features (branch from `develop`) |
| `release/*` | Release preparation (branch from `develop`) |
| `hotfix/*` | Production fixes (branch from `main`) |

### Building a Release

```bash
# Start a new release
git flow release start 26.04.00

# Update version in googletagmanager.xml
# Update CHANGELOG.md

# Finish the release (creates tag, merges to main and develop)
git flow release finish 26.04.00

# Push everything including tags
git push origin main develop --tags
```

The GitHub Actions workflow automatically:

1. Creates a GitHub release
2. Builds an installable ZIP package (`plg_system_googletagmanager-{version}.zip`) containing:
   - `googletagmanager.xml`
   - `services/`
   - `src/`
   - `language/`
   - `layouts/`
   - `media/`
3. Attaches the package to the release
4. Extracts the changelog section from `CHANGELOG.md`
5. Updates `update.xml` with the new version and download URL

---

## License

GNU General Public License v3.0 or later — see [LICENSE](https://www.gnu.org/licenses/gpl-3.0.html)

## Author

**HKweb**
- Website: [hkweb.nl](https://hkweb.nl)
- Email: info@hkweb.nl

## Support

For issues, questions, or feature requests, please use the [GitHub Issues](../../issues) page.
