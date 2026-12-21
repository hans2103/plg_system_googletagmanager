<?php

/**
 * @package    GoogleTagManager
 *
 * @author     HKweb <info@hkweb.nl>
 * @copyright  Copyright (C) 2025 HKweb. All rights reserved.
 * @license    GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

declare(strict_types=1);

namespace HKweb\Plugin\System\GoogleTagManager\ConsentBanner;

defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Reads the native consent banner's plugin parameters.
 *
 * @since 26.25.00
 */
final class ConsentBannerConfig
{
	/**
	 * @param   Registry  $params  The plugin's parameters registry.
	 *
	 * @since 26.25.00
	 */
	public function __construct(private readonly Registry $params)
	{
	}

	/**
	 * Whether the plugin should render and manage the consent banner itself.
	 *
	 * @return boolean
	 *
	 * @since 26.25.00
	 */
	public function isEnabled(): bool
	{
		return (bool) $this->params->get('native_consent_banner', 0);
	}

	/**
	 * Whether the Marketing category should be shown in the banner.
	 *
	 * @return boolean
	 *
	 * @since 26.25.00
	 */
	public function showMarketingCategory(): bool
	{
		return (bool) $this->params->get('consent_category_marketing', 1);
	}

	/**
	 * Whether the plugin loads its own banner stylesheet.
	 *
	 * Off when the template styles the banner completely: the stylesheet is a
	 * render-blocking request on every page.
	 *
	 * @return boolean
	 *
	 * @since 26.46.00
	 */
	public function loadsStylesheet(): bool
	{
		return (bool) $this->params->get('consent_banner_stylesheet', 1);
	}

	/**
	 * Whether the GTM container waits until the visitor grants consent.
	 *
	 * Only with the native banner: a banner inside the container would never
	 * show when the container waits for it.
	 *
	 * @return boolean
	 *
	 * @since 26.51.00
	 */
	public function waitsForConsent(): bool
	{
		return $this->isEnabled() && (bool) $this->params->get('load_after_consent', 0);
	}

	/**
	 * Whether visitors can grant ad consent on this site.
	 *
	 * False only when the native banner is used without its Marketing category;
	 * with the banner off, consent comes from elsewhere (e.g. a GTM banner).
	 *
	 * @return boolean
	 *
	 * @since 26.41.04
	 */
	public function isMarketingOffered(): bool
	{
		return !$this->isEnabled() || $this->showMarketingCategory();
	}

	/**
	 * The menu item the banner links to for the privacy statement; 0 means no link.
	 *
	 * @return integer
	 *
	 * @since 26.52.00
	 */
	public function getPrivacyMenuItemId(): int
	{
		return max((int) $this->params->get('consent_privacy_menuitem', 0), 0);
	}

	/**
	 * How long a visitor's consent choice stays valid, in milliseconds.
	 *
	 * @return integer
	 *
	 * @since 26.25.00
	 */
	public function getExpirationMilliseconds(): int
	{
		$days = max((int) $this->params->get('consent_expiration_days', 365), 1);

		return $days * 24 * 60 * 60 * 1000;
	}
}
