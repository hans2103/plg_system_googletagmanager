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

use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\ConsentGate;
use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\ConsentScript;
use PHPUnit\Framework\TestCase;

/**
 * Tests for ConsentGate.
 *
 * The generated JavaScript is run in node after the Consent Mode script, with a
 * loader that only counts how often it runs.
 *
 * @since 26.51.00
 */
class ConsentGateTest extends TestCase
{
	private const GRANT_ANALYTICS = "gtag('consent', 'update', {analytics_storage: 'granted', ad_storage: 'denied'});";
	private const REFUSE          = "gtag('consent', 'update', {analytics_storage: 'denied', functionality_storage: 'granted'});";

	/**
	 * @since 26.51.00
	 */
	protected function setUp(): void
	{
		if (trim((string) shell_exec('command -v node')) === '')
		{
			$this->markTestSkipped('node is needed to run the generated script');
		}
	}

	/**
	 * @since 26.51.00
	 */
	public function testDoesNotLoadWithoutAStoredChoice(): void
	{
		$this->assertSame(0, $this->runGate(null, '')['loads']);
	}

	/**
	 * Functionality and security storage are always granted; they are no consent.
	 *
	 * @since 26.51.00
	 */
	public function testDoesNotLoadAfterARefusal(): void
	{
		$this->assertSame(0, $this->runGate(null, self::REFUSE)['loads']);
	}

	/**
	 * @since 26.51.00
	 */
	public function testLoadsAtOnceWithAStoredGrant(): void
	{
		$this->assertSame(1, $this->runGate(['analytics_storage' => 'granted'], '')['loads']);
	}

	/**
	 * @since 26.51.00
	 */
	public function testLoadsOnceWhenTheVisitorGrantsConsent(): void
	{
		$this->assertSame(1, $this->runGate(null, self::GRANT_ANALYTICS)['loads']);
		$this->assertSame(1, $this->runGate(null, self::GRANT_ANALYTICS . self::REFUSE . self::GRANT_ANALYTICS)['loads']);
		$this->assertSame(1, $this->runGate(null, self::REFUSE . self::GRANT_ANALYTICS)['loads']);
	}

	/**
	 * A stored ad grant does not count when the Marketing category is off.
	 *
	 * @since 26.51.00
	 */
	public function testIgnoresAStoredAdGrantWithoutTheMarketingCategory(): void
	{
		$this->assertSame(0, $this->runGate(['ad_storage' => 'granted'], '', false)['loads']);
		$this->assertSame(1, $this->runGate(['ad_storage' => 'granted'], '', true)['loads']);
	}

	/**
	 * GTM reads the queue in order, so the grant must be in it before the loader runs.
	 *
	 * @since 26.51.00
	 */
	public function testKeepsTheDataLayerQueueIntact(): void
	{
		$result = $this->runGate(null, "dataLayer.push({event: 'before'});" . self::GRANT_ANALYTICS . "dataLayer.push({event: 'after'});");

		$this->assertSame(['consent:default', 'gtm_consent_update', 'before', 'consent:update', 'loader', 'after'], $result['queue']);
	}

	/**
	 * Runs the Consent Mode script, the gate and a visitor's action in node.
	 *
	 * @param   array<string, string>|null  $stored            The stored consent choice, if any.
	 * @param   string                      $action            JavaScript to run after the gate.
	 * @param   bool                        $marketingOffered  Whether the banner offers the Marketing category.
	 *
	 * @return  array{loads: int, queue: list<string>}
	 *
	 * @since 26.51.00
	 */
	private function runGate(?array $stored, string $action, bool $marketingOffered = true): array
	{
		$storage = json_encode($stored === null ? null : json_encode(['consentMode' => $stored]));
		$consent = ConsentScript::build($marketingOffered);
		$gate    = ConsentGate::wrap("loads++; dataLayer.push({event: 'loader'});");
		$harness = <<<JS
globalThis.window = globalThis;
globalThis.localStorage = { getItem: function () { return {$storage}; } };
var loads = 0;
{$consent}
{$gate}
{$action}
var queue = dataLayer.map(function (item) { return item.event || item[0] + ':' + item[1]; });
process.stdout.write(JSON.stringify({loads: loads, queue: queue}));
JS;

		$file = tempnam(sys_get_temp_dir(), 'gate') . '.js';
		file_put_contents($file, $harness);
		$output = (string) shell_exec('node ' . escapeshellarg($file) . ' 2>&1');
		unlink($file);

		$result = json_decode($output, true);
		$this->assertIsArray($result, $output);

		return $result;
	}
}
