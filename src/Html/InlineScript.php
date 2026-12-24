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

namespace HKweb\Plugin\System\GoogleTagManager\Html;

defined('_JEXEC') or die;

/**
 * Renders an inline script element
 *
 * @since  26.52.02
 */
final class InlineScript
{
	/**
	 * Get the script element
	 *
	 * @param   string       $script  The JavaScript to inline (inserted as is)
	 * @param   string|null  $nonce   CSP nonce for the script tag; omitted when empty
	 *
	 * @return  string
	 *
	 * @since   26.52.02
	 */
	public static function tag(string $script, ?string $nonce = null): string
	{
		$nonceAttribute = $nonce !== null && $nonce !== ''
			? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"'
			: '';

		return "<script{$nonceAttribute}>{$script}</script>";
	}
}
