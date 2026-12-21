<?php

/**
 * @package    GoogleTagManager
 *
 * @author     HKweb <info@hkweb.nl>
 * @copyright  Copyright (C) 2025 HKweb. All rights reserved.
 * @license    GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

declare(strict_types=1);

namespace HKweb\Plugin\System\GoogleTagManager\Tests\ConsentBanner;

use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\ConsentBannerConfig;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Tests for ConsentBannerConfig.
 *
 * @since 26.25.00
 */
class ConsentBannerConfigTest extends TestCase
{
	/**
	 * @since 26.25.00
	 */
	public function testIsDisabledByDefault(): void
	{
		$config = new ConsentBannerConfig(new Registry());

		$this->assertFalse($config->isEnabled());
	}

	/**
	 * @since 26.25.00
	 */
	public function testIsEnabledWhenParamIsSetToOne(): void
	{
		$config = new ConsentBannerConfig(new Registry(['native_consent_banner' => '1']));

		$this->assertTrue($config->isEnabled());
	}

	/**
	 * @since 26.25.00
	 */
	public function testShowsMarketingCategoryByDefault(): void
	{
		$config = new ConsentBannerConfig(new Registry());

		$this->assertTrue($config->showMarketingCategory());
	}

	/**
	 * @since 26.25.00
	 */
	public function testHidesMarketingCategoryWhenParamIsSetToZero(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_category_marketing' => '0']));

		$this->assertFalse($config->showMarketingCategory());
	}

	/**
	 * @since 26.25.00
	 */
	public function testDefaultExpirationIsThreeHundredSixtyFiveDaysInMilliseconds(): void
	{
		$config = new ConsentBannerConfig(new Registry());

		$this->assertSame(365 * 24 * 60 * 60 * 1000, $config->getExpirationMilliseconds());
	}

	/**
	 * @since 26.25.00
	 */
	public function testConvertsConfiguredExpirationDaysToMilliseconds(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_expiration_days' => '30']));

		$this->assertSame(30 * 24 * 60 * 60 * 1000, $config->getExpirationMilliseconds());
	}

	/**
	 * @since 26.25.00
	 */
	public function testTreatsZeroOrNegativeExpirationDaysAsOneDay(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_expiration_days' => '0']));

		$this->assertSame(24 * 60 * 60 * 1000, $config->getExpirationMilliseconds());
	}

	/**
	 * @since 26.41.04
	 */
	public function testOffersMarketingWhenTheNativeBannerIsOff(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_category_marketing' => '0']));

		$this->assertTrue($config->isMarketingOffered());
	}

	/**
	 * @since 26.41.04
	 */
	public function testOffersMarketingWhenTheBannerShowsTheCategory(): void
	{
		$config = new ConsentBannerConfig(new Registry(['native_consent_banner' => '1']));

		$this->assertTrue($config->isMarketingOffered());
	}

	/**
	 * @since 26.41.04
	 */
	public function testDoesNotOfferMarketingWhenTheBannerHidesTheCategory(): void
	{
		$config = new ConsentBannerConfig(new Registry(['native_consent_banner' => '1', 'consent_category_marketing' => '0']));

		$this->assertFalse($config->isMarketingOffered());
	}

	/**
	 * @since 26.46.00
	 */
	public function testLoadsBannerStylesheetByDefault(): void
	{
		$config = new ConsentBannerConfig(new Registry());

		$this->assertTrue($config->loadsStylesheet());
	}

	/**
	 * @since 26.46.00
	 */
	public function testSkipsBannerStylesheetWhenParamIsSetToZero(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_banner_stylesheet' => '0']));

		$this->assertFalse($config->loadsStylesheet());
	}

	/**
	 * @since 26.51.00
	 */
	public function testLoadsTheContainerWithoutWaitingByDefault(): void
	{
		$config = new ConsentBannerConfig(new Registry(['native_consent_banner' => '1']));

		$this->assertFalse($config->waitsForConsent());
	}

	/**
	 * @since 26.51.00
	 */
	public function testWaitsForConsentWhenParamIsSetToOne(): void
	{
		$config = new ConsentBannerConfig(new Registry(['native_consent_banner' => '1', 'load_after_consent' => '1']));

		$this->assertTrue($config->waitsForConsent());
	}

	/**
	 * A banner inside the GTM container would never show if the container waited for it.
	 *
	 * @since 26.51.00
	 */
	public function testNeverWaitsWhenTheNativeBannerIsOff(): void
	{
		$config = new ConsentBannerConfig(new Registry(['load_after_consent' => '1']));

		$this->assertFalse($config->waitsForConsent());
	}

	/**
	 * @since 26.52.00
	 */
	public function testHasNoPrivacyMenuItemByDefault(): void
	{
		$config = new ConsentBannerConfig(new Registry());

		$this->assertSame(0, $config->getPrivacyMenuItemId());
	}

	/**
	 * @since 26.52.00
	 */
	public function testReadsPrivacyMenuItemAsInteger(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_privacy_menuitem' => '134']));

		$this->assertSame(134, $config->getPrivacyMenuItemId());
	}

	/**
	 * @since 26.52.00
	 */
	public function testIgnoresNegativePrivacyMenuItem(): void
	{
		$config = new ConsentBannerConfig(new Registry(['consent_privacy_menuitem' => '-3']));

		$this->assertSame(0, $config->getPrivacyMenuItemId());
	}
}
