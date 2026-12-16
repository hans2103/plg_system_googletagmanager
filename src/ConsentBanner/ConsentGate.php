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

/**
 * Holds back the GTM loader until the visitor grants analytics or ad consent.
 *
 * @since 26.51.00
 */
final class ConsentGate
{
	/**
	 * Wrap a loader script so it runs once, after the first granted consent
	 *
	 * The gate reads the data layer: first what ConsentScript already put in it (a
	 * stored choice loads the container right away), then every new push. The push
	 * override is removed before the loader runs, so GTM finds a plain data layer.
	 * Must be placed after the ConsentScript output.
	 *
	 * @param   string  $loaderScript  The JavaScript that loads the container
	 *
	 * @return  string  The inline JavaScript
	 *
	 * @since   26.51.00
	 */
	public static function wrap(string $loaderScript): string
	{
		return <<<JS
(function (dataLayer) {
	function load() {
{$loaderScript}
	}

	// A consent command is the arguments object of gtag('consent', 'default' | 'update', {…}).
	function grants(item) {
		return !!item && item[0] === 'consent' && !!item[2]
			&& ['analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization'].some(function (type) {
				return item[2][type] === 'granted';
			});
	}

	if (dataLayer.some(grants)) {
		load();

		return;
	}

	var push = dataLayer.push;

	dataLayer.push = function () {
		var result = push.apply(dataLayer, arguments);

		if (Array.prototype.some.call(arguments, grants)) {
			dataLayer.push = push;
			load();
		}

		return result;
	};
})(window.dataLayer = window.dataLayer || []);
JS;
	}
}
