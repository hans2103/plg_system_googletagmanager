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
 * Opens the native consent banner while the page is still loading.
 *
 * The banner is often the largest element on a phone, so waiting for the deferred
 * consent-banner.js delays the Largest Contentful Paint.
 *
 * @since 26.52.02
 */
final class EarlyOpenScript
{
	/**
	 * Get the script that opens the banner
	 *
	 * Must be placed after the banner markup. It only opens the dialog; saving a
	 * choice stays with consent-banner.js. Until that file runs, a click is kept and
	 * Escape is ignored. The file ends this phase by calling dialog.showModal(), which
	 * is intercepted once, so it needs no knowledge of this script and a site's own
	 * older copy keeps working. If the call never comes (an ad blocker, a network
	 * error, a choice made in another tab), the dialog closes again, because a modal
	 * with dead buttons would lock the page.
	 *
	 * Where the CSP blocks this script, consent-banner.js opens the banner as before.
	 *
	 * The check on the stored choice mirrors readStoredConsent() in consent-banner.js;
	 * EarlyOpenScriptTest runs both on the same values.
	 *
	 * @return  string  The inline JavaScript
	 *
	 * @since   26.52.02
	 */
	public static function build(): string
	{
		return <<<'JS'
(function () {
	var root = document.querySelector('[data-consent-banner]');
	var clicked = null;

	function hasChoice() {
		try {
			var stored = JSON.parse(window.localStorage.getItem('consentMode'));

			return !!stored && typeof stored === 'object' && !(stored.expiration && Date.now() > stored.expiration);
		} catch (e) {
			return false;
		}
	}

	if (!root || root.open || typeof root.showModal !== 'function' || hasChoice()) {
		return;
	}

	function keepClick(event) {
		clicked = event.target.closest('[data-consent-action]') || clicked;
	}

	function keepOpen(event) {
		if (event.type === 'cancel' || event.key === 'Escape') {
			event.preventDefault();
		}
	}

	function release() {
		root.removeEventListener('click', keepClick);
		root.removeEventListener('keydown', keepOpen);
		root.removeEventListener('cancel', keepOpen);
		delete root.showModal;
	}

	function takeOver() {
		release();

		if (clicked) {
			clicked.click();
		}
	}

	root.addEventListener('click', keepClick);
	root.addEventListener('keydown', keepOpen);
	root.addEventListener('cancel', keepOpen);

	// Deferred scripts run before DOMContentLoaded. The timeout lets the other listeners go first.
	document.addEventListener('DOMContentLoaded', function () {
		window.setTimeout(function () {
			if (root.showModal === takeOver) {
				release();
				root.close();
			}
		});
	});

	root.showModal();

	// From here on consent-banner.js calling showModal() means that its handlers are in place.
	root.showModal = takeOver;
})();
JS;
	}
}
