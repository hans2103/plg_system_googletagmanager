# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to the versioning scheme `YY.WW.NN` (Year.Week.Increment).

## [26.52.02] - 2026-12-24

### Changed
- Native banner: opens right after its markup instead of after all deferred scripts, so it no longer delays the Largest Contentful Paint on phones. An inline script after the banner (new `ConsentBanner\EarlyOpenScript`, with the CSP nonce when there is one) opens the dialog; `consent-banner.js` still handles every choice. A click made before that file has loaded is applied once it runs. If the file never loads (e.g. an ad blocker), the dialog closes again. Works with a layout override and with a site's own copy of `consent-banner.js`; where the CSP blocks inline scripts the banner opens as before

### Fixed
- Native banner: a stored value that is valid JSON but not a choice (e.g. `null`) no longer stops `consent-banner.js`; the visitor is asked again

## [26.52.01] - 2026-12-21

### Fixed
- PHPStan errors from 26.52.00: `getPrivacyUrl()` now checks for `SiteApplication` before calling `getMenu()` (not on `CMSApplicationInterface`), and the banner layout reads `privacyUrl` from `$displayData` instead of `??=` on a variable that its docblock declared as always set. No change in behaviour

## [26.52.00] - 2026-12-21

### Added
- Native banner: option **Privacy statement menu item** (`consent_privacy_menuitem`). The prompt and the preferences step link to it; on a multilingual site the link follows the menu item's association in the visitor's language. No link when empty, unpublished or not viewable
- Native banner: a visible title in both steps (`CONSENT_TITLE`); the dialog is now labelled by it (`aria-labelledby`) instead of `aria-label`. `CONSENT_DIALOG_LABEL` is no longer used by the default layout
- Native banner: a short intro above the categories in the preferences step (`CONSENT_PREFERENCES_INTRO`)

### Changed
- Native banner texts (en-GB, nl-NL): the prompt says the cookies come from Google through Google Tag Manager, only with permission, and how to change the choice later; the category descriptions say what each one does (Analytics names Google Analytics as an example and that Google processes the data); the reopen button reads "Change cookie preferences"

## [26.51.00] - 2026-12-16

### Added
- Option **Load GTM only after consent?** (`load_after_consent`, default off, native banner only): the container loads once the visitor accepts Analytics or Marketing, or right away with a stored grant. Before, the container was downloaded for every visitor, also after a refusal. New `ConsentBanner\ConsentGate::wrap()` and `ConsentBannerConfig::waitsForConsent()`. No effect while the Google tag gateway injects the loader itself

## [26.47.00] - 2026-11-18

### Fixed
- Native banner: Escape no longer closes the dialog while no choice is stored. Before, it closed with nothing saved and came back on the next page. Once a choice is stored (reopened via the icon), Escape still closes it and keeps that choice
- Native banner: *Customize* moves focus to the first category checkbox; before, focus stayed on the button that the preferences view hides (WCAG 2.4.3). Reopening via the icon starts there too

## [26.46.00] - 2026-11-13

### Added
- Option **Load banner stylesheet?** (`consent_banner_stylesheet`, default on): a template that styles the native banner completely can switch off `consent-banner.css`, a render-blocking request on every page. New `ConsentBannerConfig::loadsStylesheet()`; the script always loads
- The full GPL-3.0 licence text

## [26.44.00] - 2026-10-28

### Fixed
- The manifest now declares `layouts/`. The release ZIP already contained it, but Joomla only installs declared folders, so on a site without a template override the native consent banner rendered empty
- PHPUnit check that every plugin folder is declared in the manifest

## [26.42.00] - 2026-10-16

### Fixed
- The Consent Mode script now also reads `localStorage` inside its `try`. A browser that blocks storage throws on `localStorage.getItem()`; before, that stopped the script before `gtag('consent', 'default', …)`, so GTM loaded without Consent Mode defaults. Now the denied defaults apply
- PHPUnit coverage for blocked storage

## [26.41.04] - 2026-10-10

### Changed
- No more noscript `<iframe>` after `<body>`: it loaded `ns.html` from Google for visitors without JavaScript, who can't give consent. Field descriptions no longer mention the noscript fallback
- When the native banner runs without its Marketing category, no choice grants ad consent: *Accept all* keeps `ad_storage`, `ad_user_data` and `ad_personalization` denied, and the Consent Mode script overrides a stored choice made while the category was still shown. Use this for sites that must not run ad tracking, e.g. a site for children
- The Consent Mode default script moved to `ConsentBanner\ConsentScript::build()`; new `ConsentBannerConfig::isMarketingOffered()`

### Added
- A refused category now also removes the cookies Google already set for it (`_ga*` / `_gid` for analytics, `_gcl_*` and `_gcl_ls` for marketing) on the current host and every parent domain, so a `_ga` set on the parent domain from another subdomain goes too
- Without the Marketing category the banner clears leftover `_gcl_*` data on page load
- PHPUnit coverage for `isMarketingOffered()` and for `ConsentScript` (runs the generated script in node; skipped when node is missing)

## [26.41.03] - 2026-10-06

### Fixed
- Gateway mode with an injected loader (26.41.02) no longer breaks Page View triggers: Cloudflare's injected loader only loads the container and does not push the `gtm.js` event the standard snippet pushes, so tags on "All Pages" / Page View (e.g. GA4 event tags, link click listeners) stopped firing. The plugin now pushes `{'gtm.start': …, event: 'gtm.js'}` right after the Consent Mode defaults in that mode

## [26.41.02] - 2026-10-06

### Added
- `tag_gateway_injects` param ("Loader injected by the gateway?", default on): in gateway mode the plugin adds no GTM loader of its own, because Cloudflare's Google tag gateway injects one at the top of `<head>` on every page; with both, the container was downloaded twice. Defaults to on in code too, so sites already in gateway mode switch over on update without re-saving. Turn it off for gateways that do not inject a loader; the plugin then loads `gtm.js` from the measurement path as in 26.41.01

### Changed
- The Consent Mode default script is now the first script in `<head>` (right after the opening tag, with the CSP nonce when set) instead of a Web Asset Manager inline script further down, so it runs before any Google tag loader, including one a CDN injects, and before blocking scripts in the head
- New `Html\HeadScript` helper places that script, with PHPUnit coverage
- README describes the gateway's injected loader and how to verify a single container load

## [26.41.01] - 2026-10-06

### Added
- Google tag gateway mode (`tag_gateway` + `tag_gateway_path` params): loads `gtm.js` from the first-party measurement path (e.g. `/89w8`) as a root-relative URL instead of `googletagmanager.com`, so a site behind Cloudflare's Google tag gateway no longer loads the container twice. The noscript fallback stays on `googletagmanager.com`; server-side tagging takes precedence
- `TagGateway\GatewayPath::normalize()` validates the measurement path (plain `[A-Za-z0-9_-]` segments only; full URLs, protocol-relative hosts, dot segments and quotes fall back to `googletagmanager.com`), with PHPUnit coverage
- `nl-NL` and `en-GB` strings for the new fields

### Changed
- README documents the Google tag gateway mode

## [26.41.00] - 2026-10-06

### Fixed
- Native consent banner now pushes `{event: 'gtm_consent_update'}` to the dataLayer after every choice, like the head script does on page load; GTM tags triggered on that event previously only fired from the next page view on
- Reopening the native consent banner via the icon now ticks the Analytics and Marketing checkboxes to match the stored choice instead of always showing them unchecked

## [26.35.00] - 2026-08-30

### Added
- Native, self-contained cookie consent banner (`native_consent_banner` param, off by default) that renders and manages consent entirely independently of whether GTM's client-side script loads, reusing the existing `localStorage['consentMode']` Consent Mode v2 contract
- `consent_category_marketing` param to hide the Marketing category on sites that run no advertising/marketing tags
- `consent_expiration_days` param (default 365) controlling how long a visitor's stored choice remains valid before they're re-prompted
- Default banner layout, JS behaviour, and CSS (`layouts/consent-banner.php`, `media/js/consent-banner.js`, `media/css/consent-banner.css`), overridable per site template via `templates/<template>/html/layouts/googletagmanager/consent-banner.php`
- Full `nl-NL` translation of the plugin's admin interface

### Changed
- README documents the native consent banner: enabling it, its params, the site-template override path, and the "disable any existing GTM-based banner tag" caveat to avoid showing two banners at once

## [26.24.00] - 2026-06-10

### Fixed
- Consent mode now unwraps the `consentMode` object when the cookie banner stores it wrapped with metadata (`{ consentMode: {...}, expiration: ... }`); previously the whole wrapper was passed to `gtag('consent', 'default', …)` and silently ignored, dropping the visitor's stored choice on return visits
- Expired stored consent (past its `expiration` timestamp) now falls back to the denied defaults so the banner can re-prompt, instead of replaying a stale choice
- Stored consent parsing wrapped in `try/catch` so a malformed `consentMode` value can no longer break the head script

### Added
- `docs/gtm-starter-container.json`: importable Google Tag Manager starter container (GA4 tag, accessible NL/EN cookie-wall banner, consent-state variables, and the `gtm_consent_update` trigger), genericized with placeholder IDs

### Changed
- README documents both the flat and wrapped `consentMode` shapes, the expiration fallback, and a new "Google Tag Manager container" section covering the starter container and its contents

## [26.15.01] - 2026-04-07

### Fixed
- `HttpFactory::getHttp()` (deprecated since Joomla 6.0, removed in 7.0) replaced with `(new \Joomla\Http\HttpFactory())->getHttp()` — uses the vendor package instance method directly

### Changed
- README updated with full documentation for server-side tagging, Stape Custom Loader configuration methods, Cookie Keeper, consent mode defaults, and GTM Environments

## [26.15.00] - 2026-04-07

### Added
- `stape_loader_script` textarea field: paste the complete code snippet from the Stape Custom Loader dashboard — the plugin strips `<script>` tags and HTML comments automatically. Takes priority over all other loader settings (API fetch, Container Identifier, Manual override)
- `stape_api_key` config field: when provided, used as the URL identifier when calling Stape's custom-loader API (the API accepts either the container identifier or the API key)
- `getPastedLoaderScript()` method: reads and sanitises the pasted script, returning null when empty

### Changed
- Stape API request now uses `source: other` (valid enum value) instead of `joomla`
- Stape API now called without auth header (matching the WordPress plugin behaviour — the endpoint is unauthenticated)
- `getStapeApiScript()` uses the API key as the URL token when configured, falling back to the container identifier
- Cache key bumped (`stape_v2_`) to invalidate stale failure results from previous attempts
- Language files recreated and extended with new field strings for `stape_api_key`, `stape_loader_script`, and `cookie_keeper`

## [26.14.10] - 2026-04-03

### Fixed
- `getScriptLoaderUrl()` now appends `server_side_path` to the custom script loader URL, matching the behaviour of `getGtmBaseUrl()` for the default sGTM domain

## [26.14.09] - 2026-04-03

### Fixed
- Noscript iframe URL now uses `server_side_domain` only — `server_side_path` is for the head script loader and must not be appended to the `ns.html` endpoint

## [26.14.08] - 2026-04-03

### Added
- `container_identifier` config field: enter the identifier from your sGTM provider (e.g. Stape) and the plugin auto-generates the obfuscated filename and query string
- `generateLoaderFromIdentifier()`: replicates Stape's Custom Loader obfuscation algorithm using a seeded `Random\Engine\Mt19937` RNG — values are stable across requests for a given identifier + GTM ID pair without needing a cache
- `LOADER_CHARS` class constant for the alphanumeric character set used in obfuscation

### Changed
- `getCustomLoader()` now checks manual fields first (explicit override), then falls back to identifier-based auto-generation
- Custom loader note and manual override note updated to explain both configuration paths

## [26.14.07] - 2026-04-03

### Added
- `custom_script_filename` and `custom_script_params` config fields for enhanced ad blocker protection (e.g. Stape Custom Loader with "Enhanced ad blocker protection" enabled)
- `getCustomLoader()` method returning the obfuscated filename + params pair when both are configured, or null to fall back to the standard loader
- When custom loader is active the plugin generates a stripped IIFE (no `dl` variable) matching the obfuscated snippet format exactly

## [26.14.06] - 2026-04-03

### Added
- `script_loader_url` config field: optional base URL from which `gtm.js` is served when it differs from the sGTM domain (e.g. Stape Custom Loader with "Use original GTM code" enabled)
- `getScriptLoaderUrl()` method: returns the script loader URL when configured, falls back to `getGtmBaseUrl()`

### Changed
- Head script now uses `getScriptLoaderUrl()` instead of `getGtmBaseUrl()`, allowing the GTM loader and the noscript iframe to be served from different domains

## [26.14.05] - 2026-04-03

### Fixed
- Release workflow now extracts the curated changelog section from CHANGELOG.md instead of overwriting it with auto-generated git log output

## [26.14.04] - 2026-04-03

### Added
- Language files (`language/en-GB/plg_system_googletagmanager.ini` and `.sys.ini`) for full i18n support
- Release workflow now includes `language/` folder in the installable ZIP

### Changed
- All hardcoded UI strings in `googletagmanager.xml` replaced with language constant keys
- `<name>` and `<description>` in the manifest now use translatable keys
- Yes/No radio options use built-in Joomla constants (`JYES`/`JNO`)
- `<languages>` section added to manifest so Joomla installs the language files on extension install

## [26.14.03] - 2026-04-03

### Added
- `server_side_path` config field to support sGTM instances served from a custom path prefix
- `gtm_auth` and `gtm_preview` config fields for targeting specific GTM environments
- `getGtmBaseUrl()` helper combining domain and path into a single base URL
- `getGtmEnvironmentParams()` helper returning environment query params (gtm_auth, gtm_preview, gtm_cookies_win)

### Changed
- `$gtmBaseUrl` and `$gtmId` are now properly escaped before JS/HTML interpolation (`addcslashes` for JS string literals, `htmlspecialchars` for HTML attributes)
- `getServerSideDomain()` now enforces `https://` on the configured sGTM domain
- Server-side tagging admin note corrected to accurately describe the sGTM data flow
- `server_side_domain` field description updated to explicitly require `https://`

## [26.14.02] - 2026-04-02

### Added
- Server-side tagging support with configurable custom sGTM domain
- Typed class constant `GTM_DEFAULT_BASE_URL` (PHP 8.3) replacing duplicated URL string

### Changed
- `#[\Override]` attribute added to `getSubscribedEvents()` for explicit interface implementation

### Fixed
- `getServerSideDomain()` caching now correctly avoids repeated param lookups when server-side tagging is disabled

## [26.04.04] - 2026-01-20

### Changed
- Service provider uses standard Joomla pattern with `Factory::getApplication()`
- Added clarifying comment that Factory usage is acceptable in service provider infrastructure
- Follows Joomla core plugin conventions for Application injection

### Removed
- Unused `CMSApplicationInterface` import from plugin class

## [26.04.03] - 2026-01-20

### Added
- GTM Container ID caching to improve performance and avoid repeated parameter lookups

### Changed
- Improved code formatting with cleaner heredoc syntax for inline JavaScript
- Enhanced regex pattern for body tag injection (uses `$0` and limit of 1)
- Added explicit type casting for preg_replace result
- Application object now cached in methods to reduce method calls
- Removed unnecessary HTML comments from inline scripts for cleaner output

### Fixed
- GitHub Actions workflow now correctly checks out main branch before committing update.xml

## [26.04.02] - 2026-01-20

### Changed
- **BREAKING**: Minimum Joomla version increased from 4.0 to 6.0
- **BREAKING**: Minimum PHP version increased from 8.1 to 8.3.0
- Plugin now targets Joomla 6.x only
- Service provider now uses DI for Application injection instead of Factory pattern
- Improved type safety with `HtmlDocument` type checks instead of string comparison
- Protocol-relative URL changed to explicit HTTPS for better security

### Removed
- Support for Joomla 4.x and 5.x
- Factory::getApplication() usage in favor of proper DI

### Fixed
- Noscript iframe now uses `https://` instead of protocol-relative `//` URL

## [26.04.01] - 2026-01-20

### Fixed
- Plugin installation error "Field 'element' doesn't have a default value"
- Added `plugin="googletagmanager"` attribute to services folder in manifest

## [26.04.00] - 2026-01-20

### Added
- Joomla update system integration via `update.xml`
- Update server configuration in plugin manifest
- CLAUDE.md documentation for development guidance

### Changed
- GitHub Actions workflow now automatically updates `update.xml` on release
- Improved release automation with automatic version updates

## [26.03.00] - 2026-01-20

### Added
- Initial release of Google Tag Manager plugin
- Google Tag Manager integration with consent mode support
- GDPR-compliant consent mode implementation
- Configurable GTM Container ID
- Automatic script injection in HTML head
- Noscript fallback support for users without JavaScript
- Frontend-only execution to prevent admin interference

### Technical Details
- Namespace: HKweb\Plugin\System\GoogleTagManager
- Minimum Joomla version: 4.0
- Minimum PHP version: 8.1
- Uses Joomla's event subscriber interface
- Implements onBeforeCompileHead and onAfterRender events

[26.14.02]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.14.02
[26.04.04]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.04.04
[26.04.03]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.04.03
[26.04.02]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.04.02
[26.04.01]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.04.01
[26.04.00]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.04.00
[26.03.00]: https://github.com/hans2103/plg_system_googletagmanager/releases/tag/26.03.00
