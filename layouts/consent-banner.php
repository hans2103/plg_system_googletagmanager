<?php

/**
 * @package    GoogleTagManager
 *
 * @author     HKweb <info@hkweb.nl>
 * @copyright  Copyright (C) 2025 HKweb. All rights reserved.
 * @license    GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array $displayData */
extract($displayData);

/** @var bool $showMarketing */
/** @var int $expirationMilliseconds */
// '' when no privacy statement is configured; an older caller may not pass it at all.
$privacyUrl  = (string) ($displayData['privacyUrl'] ?? '');
$privacyLink = $privacyUrl === '' ? '' : '<p class="plg-consent-banner__privacy"><a href="' . htmlspecialchars($privacyUrl, ENT_QUOTES, 'UTF-8') . '">' . Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_PRIVACY_LINK') . '</a></p>';
?>
<dialog class="plg-consent-banner" data-consent-banner data-consent-expiration-ms="<?php echo (int) $expirationMilliseconds; ?>" aria-labelledby="plg-consent-banner-title">
	<h2 class="plg-consent-banner__title" id="plg-consent-banner-title"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_TITLE'); ?></h2>
	<div class="plg-consent-banner__prompt">
		<p class="plg-consent-banner__text"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_BANNER_TEXT'); ?></p>
		<?php echo $privacyLink; ?>
		<div class="plg-consent-banner__actions">
			<button type="button" data-consent-action="accept-all"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_ACCEPT_ALL'); ?></button>
			<button type="button" data-consent-action="reject-all"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_REJECT_ALL'); ?></button>
			<button type="button" data-consent-action="open-preferences"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CUSTOMIZE'); ?></button>
		</div>
	</div>
	<div class="plg-consent-banner__preferences">
		<p class="plg-consent-banner__text"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_PREFERENCES_INTRO'); ?></p>
		<?php echo $privacyLink; ?>
		<fieldset>
			<legend><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORIES_LEGEND'); ?></legend>
			<div class="plg-consent-banner__category">
				<label>
					<input type="checkbox" checked disabled aria-describedby="plg-consent-banner-functional-desc">
					<?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORY_FUNCTIONAL'); ?>
				</label>
				<p id="plg-consent-banner-functional-desc"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORY_FUNCTIONAL_DESC'); ?></p>
			</div>
			<div class="plg-consent-banner__category">
				<label>
					<input type="checkbox" data-consent-category="analytics" aria-describedby="plg-consent-banner-analytics-desc">
					<?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORY_ANALYTICS'); ?>
				</label>
				<p id="plg-consent-banner-analytics-desc"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORY_ANALYTICS_DESC'); ?></p>
			</div>
			<?php if ($showMarketing) : ?>
			<div class="plg-consent-banner__category">
				<label>
					<input type="checkbox" data-consent-category="marketing" aria-describedby="plg-consent-banner-marketing-desc">
					<?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORY_MARKETING'); ?>
				</label>
				<p id="plg-consent-banner-marketing-desc"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_CATEGORY_MARKETING_DESC'); ?></p>
			</div>
			<?php endif; ?>
		</fieldset>
		<div class="plg-consent-banner__actions">
			<button type="button" data-consent-action="accept-all"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_ACCEPT_ALL'); ?></button>
			<button type="button" data-consent-action="reject-all"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_REJECT_ALL'); ?></button>
			<button type="button" data-consent-action="save"><?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_SAVE_PREFERENCES'); ?></button>
		</div>
	</div>
</dialog>
<button type="button" class="plg-consent-banner__icon" data-consent-icon aria-label="<?php echo Text::_('PLG_SYSTEM_GOOGLETAGMANAGER_CONSENT_REOPEN'); ?>"><span aria-hidden="true">🍪</span></button>
