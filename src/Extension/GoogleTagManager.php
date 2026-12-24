<?php

declare(strict_types=1);

/**
 * @package    GoogleTagManager
 *
 * @author     HKweb <info@hkweb.nl>
 * @copyright  Copyright (C) 2025 HKweb. All rights reserved.
 * @license    GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 * @link       https://hkweb.nl
 */

namespace HKweb\Plugin\System\GoogleTagManager\Extension;

defined('_JEXEC') or die;

use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\ConsentBannerConfig;
use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\ConsentGate;
use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\ConsentScript;
use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\EarlyOpenScript;
use HKweb\Plugin\System\GoogleTagManager\Html\HeadScript;
use HKweb\Plugin\System\GoogleTagManager\Html\InlineScript;
use HKweb\Plugin\System\GoogleTagManager\TagGateway\GatewayPath;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Layout\FileLayout;
use Joomla\Http\HttpFactory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\Event\SubscriberInterface;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * System plugin to add Google Tag Manager script to head and beginning of body
 *
 * Implements consent mode support for GDPR compliance and adds GTM tracking code
 * to both the HTML head and body sections.
 *
 * @since   26.03.00
 */
final class GoogleTagManager extends CMSPlugin implements SubscriberInterface
{
	/**
	 * Default GTM base URL
	 *
	 * @since  26.14.02
	 */
	private const string GTM_DEFAULT_BASE_URL = 'https://www.googletagmanager.com';

	/**
	 * Cached GTM Container ID
	 *
	 * @var    string|null
	 * @since  26.04.00
	 */
	private ?string $gtmId = null;

	/**
	 * Cached server-side GTM domain
	 *
	 * @var    string|null
	 * @since  26.14.01
	 */
	private ?string $serverSideDomain = null;

	/**
	 * Whether the server-side domain has been resolved
	 *
	 * @var    bool
	 * @since  26.14.02
	 */
	private bool $serverSideDomainResolved = false;

	/**
	 * Cached server-side GTM path prefix (e.g. '/custom-path')
	 *
	 * @var    string
	 * @since  26.14.03
	 */
	private string $serverSidePath = '';

	/**
	 * Whether the server-side path has been resolved
	 *
	 * @var    bool
	 * @since  26.14.03
	 */
	private bool $serverSidePathResolved = false;

	/**
	 * Cached script loader URL (overrides the sGTM domain for the head script only)
	 *
	 * @var    string|null
	 * @since  26.14.06
	 */
	private ?string $scriptLoaderUrl = null;

	/**
	 * Whether the script loader URL has been resolved
	 *
	 * @var    bool
	 * @since  26.14.06
	 */
	private bool $scriptLoaderUrlResolved = false;

	/**
	 * Cached Google tag gateway measurement path (e.g. '/89w8')
	 *
	 * @var    string|null
	 * @since  26.41.01
	 */
	private ?string $gatewayPath = null;

	/**
	 * Whether the Google tag gateway path has been resolved
	 *
	 * @var    bool
	 * @since  26.41.01
	 */
	private bool $gatewayPathResolved = false;

	/**
	 * Cached custom loader configuration (filename + obfuscated params)
	 *
	 * @var    array{filename: string, params: string}|null
	 * @since  26.14.07
	 */
	private ?array $customLoader = null;

	/**
	 * Whether the custom loader has been resolved
	 *
	 * @var    bool
	 * @since  26.14.07
	 */
	private bool $customLoaderResolved = false;

	/**
	 * Whether Cookie Keeper (Safari ITP support) is enabled
	 *
	 * @var    bool
	 * @since  26.14.12
	 */
	private bool $cookieKeeperEnabled = false;

	/**
	 * Whether the cookie keeper enabled state has been resolved
	 *
	 * @var    bool
	 * @since  26.14.12
	 */
	private bool $cookieKeeperResolved = false;

	/**
	 * Cached consent banner configuration
	 *
	 * @var    ConsentBannerConfig|null
	 * @since  26.25.00
	 */
	private ?ConsentBannerConfig $consentBannerConfig = null;

	/**
	 * Get the consent banner configuration
	 *
	 * @return  ConsentBannerConfig
	 *
	 * @since   26.25.00
	 */
	private function getConsentBannerConfig(): ConsentBannerConfig
	{
		return $this->consentBannerConfig ??= new ConsentBannerConfig($this->params);
	}

	/**
	 * Character set used when generating obfuscated loader strings
	 *
	 * @since  26.14.08
	 */
	private const string LOADER_CHARS = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

	/**
	 * Returns an array of events this subscriber will listen to.
	 *
	 * @return  array
	 *
	 * @since   26.03.00
	 */
	#[\Override]
	public static function getSubscribedEvents(): array
	{
		return [
			'onBeforeCompileHead' => 'onBeforeCompileHead',
			'onAfterRender'       => 'onAfterRender',
		];
	}

	/**
	 * Get the GTM Container ID
	 *
	 * @return  string|null  The GTM Container ID or null if not configured
	 *
	 * @since   26.03.00
	 */
	private function getGTMId(): ?string
	{
		if ($this->gtmId === null)
		{
			$id = $this->params->get('container_id', '');
			$this->gtmId = $id !== '' ? $id : null;
		}

		return $this->gtmId;
	}

	/**
	 * Get the server-side GTM domain, enforcing https://
	 *
	 * Returns the custom sGTM domain (e.g. https://sst.example.com) when configured,
	 * or null to fall back to the standard Google CDN.
	 *
	 * @return  string|null  The server-side domain or null if not configured
	 *
	 * @since   26.14.01
	 */
	private function getServerSideDomain(): ?string
	{
		if (!$this->serverSideDomainResolved)
		{
			$this->serverSideDomainResolved = true;

			if ((bool) $this->params->get('server_side_tagging', 0))
			{
				$domain = rtrim((string) $this->params->get('server_side_domain', ''), '/');

				if ($domain !== '')
				{
					// Enforce https://
					if (!str_starts_with($domain, 'https://'))
					{
						$domain = 'https://' . ltrim($domain, '/');
					}

					$this->serverSideDomain = $domain;
				}
			}
		}

		return $this->serverSideDomain;
	}

	/**
	 * Get the server-side GTM path prefix
	 *
	 * Returns a slash-prefixed path (e.g. '/custom') when configured, or an empty
	 * string when scripts are served from the root of the sGTM domain.
	 * Only applies when server-side tagging is enabled.
	 *
	 * @return  string  The path prefix or empty string
	 *
	 * @since   26.14.03
	 */
	private function getServerSidePath(): string
	{
		if (!$this->serverSidePathResolved)
		{
			$this->serverSidePathResolved = true;

			if ((bool) $this->params->get('server_side_tagging', 0))
			{
				$path = trim((string) $this->params->get('server_side_path', ''), '/');
				$this->serverSidePath = $path !== '' ? '/' . $path : '';
			}
		}

		return $this->serverSidePath;
	}

	/**
	 * Get the effective GTM base URL (domain + optional path prefix)
	 *
	 * @return  string  The GTM base URL to load scripts from
	 *
	 * @since   26.14.03
	 */
	private function getGtmBaseUrl(): string
	{
		return ($this->getServerSideDomain() ?? self::GTM_DEFAULT_BASE_URL) . $this->getServerSidePath();
	}

	/**
	 * Whether Google tag gateway mode is active
	 *
	 * Server-side tagging takes precedence because it brings its own loader URL.
	 *
	 * @return  bool
	 *
	 * @since   26.41.02
	 */
	private function isTagGatewayEnabled(): bool
	{
		return !(bool) $this->params->get('server_side_tagging', 0) && (bool) $this->params->get('tag_gateway', 0);
	}

	/**
	 * Whether the gateway injects the GTM loader itself
	 *
	 * Cloudflare's Google tag gateway adds its own loader at the top of <head> for
	 * every page; a second loader from this plugin would download the container
	 * twice. That loader does not push the gtm.js event, so onAfterRender() pushes
	 * it in this mode. Defaults to true, so sites already in gateway mode switch
	 * over on update without re-saving the plugin.
	 *
	 * @return  bool
	 *
	 * @since   26.41.02
	 */
	private function isLoaderInjectedByGateway(): bool
	{
		return $this->isTagGatewayEnabled() && (bool) $this->params->get('tag_gateway_injects', 1);
	}

	/**
	 * Get the Google tag gateway measurement path
	 *
	 * Only applies in gateway mode when this plugin loads gtm.js itself, i.e. the
	 * gateway does not inject a loader.
	 *
	 * @return  string|null  The root-relative measurement path, or null when not in use
	 *
	 * @since   26.41.01
	 */
	private function getGatewayPath(): ?string
	{
		if (!$this->gatewayPathResolved)
		{
			$this->gatewayPathResolved = true;

			if ($this->isTagGatewayEnabled() && !$this->isLoaderInjectedByGateway())
			{
				$this->gatewayPath = GatewayPath::normalize((string) $this->params->get('tag_gateway_path', ''));
			}
		}

		return $this->gatewayPath;
	}

	/**
	 * Get the base URL used to load the GTM head script
	 *
	 * When the Google tag gateway is enabled, the root-relative measurement path is
	 * returned so gtm.js loads from whichever host serves the page (the gateway works
	 * zone-wide in Cloudflare). When a dedicated script loader URL is configured (e.g.
	 * via Stape's Custom Loader power-up, where gtm.js is proxied through the site's own
	 * domain), that URL is returned. Otherwise falls back to the sGTM base URL or the
	 * Google CDN default.
	 *
	 * @return  string  The base URL from which gtm.js is served
	 *
	 * @since   26.14.06
	 */
	private function getScriptLoaderUrl(): string
	{
		$gatewayPath = $this->getGatewayPath();

		if ($gatewayPath !== null)
		{
			return $gatewayPath;
		}

		if (!$this->scriptLoaderUrlResolved)
		{
			$this->scriptLoaderUrlResolved = true;

			if ((bool) $this->params->get('server_side_tagging', 0))
			{
				$url = rtrim((string) $this->params->get('script_loader_url', ''), '/');

				if ($url !== '')
				{
					if (!str_starts_with($url, 'https://'))
					{
						$url = 'https://' . ltrim($url, '/');
					}

					$this->scriptLoaderUrl = $url;
				}
			}
		}

		// Append server_side_path when a custom loader URL is set, just as getGtmBaseUrl() does
		// for the default sGTM domain. Falls back to getGtmBaseUrl() (which already includes
		// the path) when no custom loader URL is configured.
		if ($this->scriptLoaderUrl !== null)
		{
			return $this->scriptLoaderUrl . $this->getServerSidePath();
		}

		return $this->getGtmBaseUrl();
	}

	/**
	 * Get a manually pasted custom loader script from the plugin settings
	 *
	 * Returns the raw JavaScript (stripped of any <script> wrapper) when the field is filled,
	 * or null when empty. This has the highest priority — it bypasses the Stape API, local
	 * generation, and manual filename/params fields.
	 *
	 * @return  string|null  JavaScript to inject, or null when not configured
	 *
	 * @since   26.14.13
	 */
	private function getPastedLoaderScript(): ?string
	{
		if (!(bool) $this->params->get('server_side_tagging', 0))
		{
			return null;
		}

		$script = trim((string) $this->params->get('stape_loader_script', ''));

		if ($script === '')
		{
			return null;
		}

		// Strip <script> tags and HTML comments in case the user pasted the full snippet
		$script = (string) preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '$1', $script);
		$script = (string) preg_replace('/<!--.*?-->/s', '', $script);
		$script = trim($script);

		return $script !== '' ? $script : null;
	}

	/**
	 * Fetch the obfuscated GTM loader script from Stape's API
	 *
	 * Returns the jsCode string when the API call succeeds, or null when the container
	 * identifier is not configured, the API is unreachable, or the response is invalid.
	 * The result is cached for 3 hours (matching Stape's WordPress plugin behaviour).
	 *
	 * @return  string|null  Raw JavaScript to inject, or null to fall back to local generation
	 *
	 * @since   26.14.11
	 */
	private function getStapeApiScript(): ?string
	{
		// The API key (or container identifier) is used as the URL path segment.
		// If an explicit API key is configured use that; otherwise fall back to the container identifier.
		$apiKey     = trim((string) $this->params->get('stape_api_key', ''));
		$identifier = trim((string) $this->params->get('container_identifier', ''));
		$urlToken   = $apiKey !== '' ? $apiKey : $identifier;
		$gtmId      = $this->getGTMId();

		if ($urlToken === '' || $gtmId === null)
		{
			return null;
		}

		$cacheKey = md5('stape_v2_' . $urlToken . $gtmId . $this->getScriptLoaderUrl());

		// Try the Joomla cache (3 hours = 180 minutes)
		try
		{
			$cache = Factory::getCache('plg_system_googletagmanager', '');
			$cache->setCaching(true);
			$cache->setLifeTime(180);

			$cached = $cache->get($cacheKey);

			if ($cached !== false)
			{
				return $cached !== '' ? $cached : null;
			}
		}
		catch (\Throwable)
		{
			// Cache unavailable — continue to API call
			$cache = null;
		}

		$script = $this->fetchStapeApi($urlToken, $gtmId);

		// Store in cache; empty string signals a failed API call so we don't hammer the endpoint
		if (isset($cache))
		{
			try
			{
				$cache->store($script ?? '', $cacheKey);
			}
			catch (\Throwable)
			{
				// Ignore cache write failures
			}
		}

		return $script;
	}

	/**
	 * Call the Stape custom-loader API and return the jsCode
	 *
	 * @param   string  $identifier  The Stape container identifier
	 * @param   string  $gtmId       The GTM container ID
	 *
	 * @return  string|null  The jsCode from the API response, or null on failure
	 *
	 * @since   26.14.11
	 */
	private function fetchStapeApi(string $identifier, string $gtmId): ?string
	{
		$scriptLoaderUrl = $this->getScriptLoaderUrl();
		$parsed          = parse_url($scriptLoaderUrl);
		$domain          = $parsed['host'] ?? '';
		$path            = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';

		$apiUrl = 'https://api.app.stape.io/api/v2/container/' . rawurlencode($identifier) . '/custom-loader';

		$payload = json_encode([
            'webGtmId'            => $gtmId,
            'domain'              => $domain,
            'source'              => 'other',
            'dataLayerObjectName' => 'dataLayer',
            'sameOriginPath'      => $path,
        ], JSON_THROW_ON_ERROR);

		$headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];

		try
		{
			$http     = (new HttpFactory())->getHttp();
			$response = $http->post(
				$apiUrl,
				$payload,
				$headers,
				10
			);

			if ($response->code !== 200)
			{
				return null;
			}

			$data = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);

			if (!is_array($data) || empty($data['body']['jsCode']))
			{
				return null;
			}

			return (string) $data['body']['jsCode'];
		}
		catch (\Throwable)
		{
			return null;
		}
	}

	/**
	 * Get custom loader configuration for enhanced ad blocker protection
	 *
	 * Priority order:
	 * 1. Manual fields (custom_script_filename + custom_script_params) — explicit override
	 * 2. Container identifier — auto-generates filename and params using the same
	 *    algorithm as Stape's Custom Loader power-up (seeded deterministic RNG so
	 *    values are stable across requests without needing a cache)
	 * 3. null — fall back to the standard gtm.js loader
	 *
	 * @return  array{filename: string, params: string}|null
	 *
	 * @since   26.14.07
	 */
	private function getCustomLoader(): ?array
	{
		if (!$this->customLoaderResolved)
		{
			$this->customLoaderResolved = true;

			if ((bool) $this->params->get('server_side_tagging', 0))
			{
				// Priority 1: manual filename + params (explicit override)
				$filename = trim((string) $this->params->get('custom_script_filename', ''));
				$params   = trim((string) $this->params->get('custom_script_params', ''));

				if ($filename !== '' && $params !== '')
				{
					$this->customLoader = ['filename' => $filename, 'params' => $params];
				}
				else
				{
					// Priority 2: auto-generate from container identifier
					$identifier = trim((string) $this->params->get('container_identifier', ''));
					$gtmId      = $this->getGTMId();

					if ($identifier !== '' && $gtmId !== null)
					{
						$this->customLoader = $this->generateLoaderFromIdentifier($identifier, $gtmId);
					}
				}
			}
		}

		return $this->customLoader;
	}

	/**
	 * Generate an obfuscated custom loader from a container identifier and GTM container ID
	 *
	 * Replicates the algorithm used by Stape's Custom Loader power-up:
	 * - Filename: random 1–5 char prefix (not ending in 'kp'/'gt') + identifier + '.js'
	 * - Params:   random 1–8 char name + '=' + urlencode(base64('id=GTM-ID')) + '&' + random suffix
	 *
	 * Values are stable for a given identifier + GTM ID combination because the RNG is seeded
	 * deterministically — no caching or database storage required.
	 *
	 * @param   string  $identifier  The container identifier from the sGTM provider
	 * @param   string  $gtmId       The GTM container ID (e.g. GTM-XXXXXXX)
	 *
	 * @return  array{filename: string, params: string}
	 *
	 * @since   26.14.08
	 */
	private function generateLoaderFromIdentifier(string $identifier, string $gtmId): array
	{
		$chars = self::LOADER_CHARS;
		$len   = strlen($chars);

		// Seed the RNG deterministically so the same inputs always produce the same output
		$rng = new Randomizer(new Mt19937(abs(crc32($identifier . $gtmId))));

		// --- Filename prefix: 1–5 chars, must not end in 'kp' or 'gt' ---
		$prefix = '';

		for ($i = 0, $prefixLen = $rng->getInt(1, 5); $i < $prefixLen; $i++)
		{
			$prefix .= $chars[$rng->getInt(0, $len - 1)];
		}

		while (preg_match('/(kp|gt)$/i', $prefix))
		{
			$prefix .= $chars[$rng->getInt(0, $len - 1)];
		}

		$filename = $prefix . $identifier . '.js';

		// --- Obfuscated params ---
		$paramName = '';

		for ($i = 0, $paramLen = $rng->getInt(1, 8); $i < $paramLen; $i++)
		{
			$paramName .= $chars[$rng->getInt(0, $len - 1)];
		}

		$encodedId = urlencode(base64_encode('id=' . $gtmId));

		$suffixes = [
			'cgm=nmB',
			'asq=2',
			'tl=dr',
			'type=' . substr(md5($identifier), 0, 8),
			'sort=asc',
			'sort=desc',
		];

		$suffix = $suffixes[$rng->getInt(0, count($suffixes) - 1)];
		$params = $paramName . '=' . $encodedId . '&' . $suffix;

		return ['filename' => $filename, 'params' => $params];
	}

	/**
	 * Get whether Cookie Keeper (Safari ITP support) is enabled
	 *
	 * When enabled, Safari 16.4+ visitors load the GTM loader via a kp-prefixed
	 * container identifier. Stape's server-side container detects this prefix and
	 * responds with a long-lived server-side cookie, bypassing Safari's ITP
	 * 7-day cap on JavaScript-set cookies.
	 *
	 * Requires server-side tagging and a container identifier to be configured.
	 *
	 * @return  bool
	 *
	 * @since   26.14.12
	 */
	private function getCookieKeeperEnabled(): bool
	{
		if (!$this->cookieKeeperResolved)
		{
			$this->cookieKeeperResolved = true;

			if ($this->params->get('server_side_tagging', 0))
			{
				$this->cookieKeeperEnabled = (bool) $this->params->get('cookie_keeper', 0);
			}
		}

		return $this->cookieKeeperEnabled;
	}

	/**
	 * Get additional GTM environment query parameters for gtm_auth / gtm_preview
	 *
	 * Returns an array with 'gtm_auth', 'gtm_preview', and 'gtm_cookies_win' keys
	 * when both tokens are configured, or an empty array otherwise.
	 *
	 * @return  array<string, string>
	 *
	 * @since   26.14.03
	 */
	private function getGtmEnvironmentParams(): array
	{
		$auth    = trim((string) $this->params->get('gtm_auth', ''));
		$preview = trim((string) $this->params->get('gtm_preview', ''));

		if ($auth !== '' && $preview !== '')
		{
			return [
				'gtm_auth'        => $auth,
				'gtm_preview'     => $preview,
				'gtm_cookies_win' => 'x',
			];
		}

		return [];
	}

	/**
	 * Add a GTM script to <head>
	 *
	 * Registers the consent banner assets and adds the GTM loader script to the
	 * document head. The Consent Mode defaults are placed in onAfterRender().
	 *
	 * @return  void
	 *
	 * @since   26.03.00
	 */
	public function onBeforeCompileHead(): void
	{
		$application = $this->getApplication();

		// Only for frontend
		if (!$application->isClient('site'))
		{
			return;
		}

		$document = $application->getDocument();

		// Type check for HTML document
		if (!$document instanceof HtmlDocument)
		{
			return;
		}

		$gtmId = $this->getGTMId();

		if ($gtmId === null)
		{
			return;
		}

		$consentBannerConfig = $this->getConsentBannerConfig();

		if ($consentBannerConfig->isEnabled())
		{
			$wa = $document->getWebAssetManager()
				->registerAndUseScript('plg_system_googletagmanager.consent-banner', 'plg_system_googletagmanager/consent-banner.js', [], ['defer' => true]);

			// A template that styles the banner itself can do without this render-blocking request.
			if ($consentBannerConfig->loadsStylesheet())
			{
				$wa->registerAndUseStyle('plg_system_googletagmanager.consent-banner', 'plg_system_googletagmanager/consent-banner.css');
			}
		}

		// The Google tag gateway injects its own loader; adding ours would load the container twice.
		if ($this->isLoaderInjectedByGateway())
		{
			return;
		}

		// Highest priority: manually pasted custom loader script from the Stape dashboard.
		$pastedScript = $this->getPastedLoaderScript();

		if ($pastedScript !== null)
		{
			$this->addLoaderScript($document, $pastedScript);

			return;
		}

		// When a container identifier is set, fetch the obfuscated script from Stape's API.
		// The API returns the exact jsCode Stape generates, including the correct obfuscated
		// filename and encrypted params. Falls back to local generation on failure.
		$stapeScript = $this->getStapeApiScript();

		if ($stapeScript !== null)
		{
			$this->addLoaderScript($document, $stapeScript);

			return;
		}

		$jsEscapedBaseUrl = addcslashes($this->getScriptLoaderUrl(), "\\'");
		$customLoader     = $this->getCustomLoader();

		if ($customLoader !== null && $this->getCookieKeeperEnabled())
		{
			// Cookie Keeper: extends cookie lifetime for Safari 16.4+ visitors by routing the
			// loader request through a kp-prefixed identifier. Stape's server detects the prefix
			// and responds with a server-side Set-Cookie header (2-year expiry), bypassing
			// Safari's ITP 7-day cap on JavaScript-set cookies.
			//
			// Safari visitors get: {baseUrl}/kp{identifier}.js?{params}&bi={browserId}
			// Other visitors get the standard obfuscated loader for ad blocker protection.
			//
			// Browser ID priority: _sbp cookie (set by Stape's server) → _stape_id localStorage.
			$jsEscapedIdentifier = addcslashes(trim((string) $this->params->get('container_identifier', '')), "\\'");
			$jsEscapedFilename   = addcslashes($customLoader['filename'], "\\'");
			$jsEscapedParams     = addcslashes($customLoader['params'], "\\'");

			$headScript = <<<JS
(function(w,d,s,l){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),bi='',ck=d.cookie.split(';');for(var k=0;k<ck.length;k++){var p=ck[k].split('=');if(p[0].trim()==='_sbp'){bi=p[1]?p[1].trim():'';break;}}if(!bi){try{bi=localStorage.getItem('_stape_id')||'';}catch(e){}}var sm=new RegExp('Version/([0-9._]+)(.*Mobile)?.*Safari.*').exec(w.navigator.userAgent),isCk=!!sm&&16.4<=parseFloat(sm[1]),id='{$jsEscapedIdentifier}';if(isCk){id=8<id.length?id.replace(/([a-z]{8}\$)/,'kp\$1'):'kp'+id;}j.async=true;j.src=isCk?'{$jsEscapedBaseUrl}/'+id+'.js?{$jsEscapedParams}'+(bi?'&bi='+encodeURIComponent(bi):''):'{$jsEscapedBaseUrl}/{$jsEscapedFilename}?{$jsEscapedParams}';f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer');
JS;
		}
		elseif ($customLoader !== null)
		{
			// Enhanced ad blocker protection: obfuscated filename and pre-built query string
			// (e.g. Stape Custom Loader with enhanced protection enabled).
			// The container ID is already embedded inside the obfuscated params string.
			$jsEscapedFilename = addcslashes($customLoader['filename'], "\\'");
			$jsEscapedParams   = addcslashes($customLoader['params'], "\\'");

			$headScript = <<<JS
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='{$jsEscapedBaseUrl}/{$jsEscapedFilename}?'+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$jsEscapedParams}');
JS;
		}
		else
		{
			// Standard loader: build URL from container ID
			$jsEscapedGtmId = addcslashes($gtmId, "\\'");
			$envParams      = $this->getGtmEnvironmentParams();
			$jsEnvParamsStr = $envParams !== [] ? '&' . http_build_query($envParams) : '';

			$headScript = <<<JS
(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='{$jsEscapedBaseUrl}/gtm.js?id='+i+dl+'{$jsEnvParamsStr}';f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$jsEscapedGtmId}');
JS;
		}

		$this->addLoaderScript($document, $headScript);
	}

	/**
	 * Add the GTM loader to <head>, held back until consent when configured
	 *
	 * @param   HtmlDocument  $document      The document
	 * @param   string        $loaderScript  The JavaScript that loads the container
	 *
	 * @return  void
	 *
	 * @since   26.51.00
	 */
	private function addLoaderScript(HtmlDocument $document, string $loaderScript): void
	{
		if ($this->getConsentBannerConfig()->waitsForConsent())
		{
			$loaderScript = ConsentGate::wrap($loaderScript);
		}

		$document->getWebAssetManager()->addInlineScript($loaderScript);
	}

	/**
	 * Render the consent banner markup, preferring a site template override.
	 *
	 * Uses an explicit include path list (site override first, this plugin's
	 * bundled default second) rather than LayoutHelper::render()'s $basePath
	 * argument, because FileLayout::getDefaultIncludePaths() gives an explicit
	 * $basePath *higher* priority than the site template override path - which
	 * would make the plugin default always win. Mirrors the pattern used by
	 * Joomla core's own plg_system_stats (see AbstractStatsField::getRenderer()).
	 *
	 * @param   ConsentBannerConfig  $config  The resolved consent banner configuration
	 *
	 * @return  string  The rendered banner HTML
	 *
	 * @since   26.25.00
	 */
	private function renderConsentBanner(ConsentBannerConfig $config): string
	{
		// Joomla doesn't auto-load a system plugin's language file for frontend Text::_()
		// calls, so the layout's strings would render as raw language keys without this.
		// Same pattern used by plg_captcha_recaptcha_v3 for the same reason; JPATH_ADMINISTRATOR
		// is correct because Joomla installs plugin language files there, not under site/language.
		$this->getApplication()->getLanguage()->load('plg_system_googletagmanager', JPATH_ADMINISTRATOR);

		$template = $this->getApplication()->getTemplate();

		$renderer = new FileLayout('consent-banner');
		$renderer->setIncludePaths([
			JPATH_THEMES . '/' . $template . '/html/layouts/googletagmanager',
			JPATH_PLUGINS . '/system/googletagmanager/layouts',
		]);

		return $renderer->render([
			'showMarketing'          => $config->showMarketingCategory(),
			'expirationMilliseconds' => $config->getExpirationMilliseconds(),
			'privacyUrl'             => $this->getPrivacyUrl($config),
		]);
	}

	/**
	 * The URL of the privacy statement the banner links to, or '' for no link.
	 *
	 * On a multilingual site the configured menu item is swapped for its association in the
	 * visitor's language, so a Dutch page links to the Dutch statement. The item must be
	 * published and viewable by the visitor; otherwise there is no link.
	 *
	 * @param   ConsentBannerConfig  $config  The resolved consent banner configuration
	 *
	 * @return  string
	 *
	 * @since   26.52.00
	 */
	private function getPrivacyUrl(ConsentBannerConfig $config): string
	{
		$itemId = $config->getPrivacyMenuItemId();

		if ($itemId === 0)
		{
			return '';
		}

		$application = $this->getApplication();

		// Only the site application has a menu; the banner never renders elsewhere.
		if (!$application instanceof SiteApplication)
		{
			return '';
		}

		if (Multilanguage::isEnabled())
		{
			$associations = Associations::getAssociations('com_menus', '#__menu', 'com_menus.item', $itemId, 'id', '', '');
			$tag          = $application->getLanguage()->getTag();

			if (isset($associations[$tag]))
			{
				$itemId = (int) $associations[$tag]->id;
			}
		}

		$item = $application->getMenu()->getItem($itemId);

		if ($item === null || !\in_array((int) $item->access, $application->getIdentity()->getAuthorisedViewLevels()))
		{
			return '';
		}

		return Route::_('index.php?Itemid=' . $itemId, false);
	}

	/**
	 * Add the Consent Mode defaults at the top of head
	 *
	 * Injects the Consent Mode default script right after the opening head tag.
	 * There is deliberately no GTM noscript iframe: it would load ns.html from
	 * Google for visitors without JavaScript, who can't give consent.
	 *
	 * @return  void
	 *
	 * @since   26.03.00
	 */
	public function onAfterRender(): void
	{
		$application = $this->getApplication();

		// Only for frontend
		if (!$application->isClient('site'))
		{
			return;
		}

		$document = $application->getDocument();

		// Type check for HTML document
		if (!$document instanceof HtmlDocument)
		{
			return;
		}

		$gtmId = $this->getGTMId();

		if ($gtmId === null)
		{
			return;
		}

		$buffer = $application->getBody();

		// Consent Mode defaults go first in <head>, ahead of any loader (ours, or one the gateway injects)
		$headScript = ConsentScript::build($this->getConsentBannerConfig()->isMarketingOffered());

		// The gateway's injected loader only loads the container: it does not push the gtm.js
		// event that the standard snippet does, so Page View (All Pages) triggers would never fire.
		if ($this->isLoaderInjectedByGateway())
		{
			$headScript .= "\n\ndataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});";
		}

		$nonce  = (string) $application->get('csp_nonce', '');
		$buffer = HeadScript::prepend($buffer, $headScript, $nonce);

		$consentBannerConfig = $this->getConsentBannerConfig();

		if ($consentBannerConfig->isEnabled())
		{
			// Outside the layout, so a site override of the layout opens early too.
			$bannerHtml = $this->renderConsentBanner($consentBannerConfig)
				. InlineScript::tag(EarlyOpenScript::build(), $nonce);

			// A callback, because $ and \ have a meaning in a replacement string.
			$buffer = (string) preg_replace_callback(
				'/<\/body>/i',
				static fn (array $match): string => $bannerHtml . $match[0],
				$buffer,
				1
			);
		}

		$application->setBody($buffer);
	}
}
