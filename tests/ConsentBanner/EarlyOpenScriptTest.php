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

use HKweb\Plugin\System\GoogleTagManager\ConsentBanner\EarlyOpenScript;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for EarlyOpenScript and its hand-over to media/js/consent-banner.js.
 *
 * Both scripts run in node against a small stand-in for the <dialog>.
 *
 * @since 26.52.02
 */
class EarlyOpenScriptTest extends TestCase
{
	/**
	 * @since 26.52.02
	 */
	protected function setUp(): void
	{
		if (trim((string) shell_exec('command -v node')) === '')
		{
			$this->markTestSkipped('node is needed to run the generated script');
		}
	}

	/**
	 * What localStorage holds, and whether the visitor still has to choose.
	 *
	 * @return  array<string, array{string, bool}>
	 *
	 * @since 26.52.02
	 */
	public static function storedValues(): array
	{
		return [
			'nothing stored'           => ['null', true],
			'empty string'             => ['""', true],
			'valid choice'             => ['JSON.stringify({consentMode: {ad_storage: "denied"}, expiration: Date.now() + 1000000})', false],
			'expired choice'           => ['JSON.stringify({consentMode: {ad_storage: "denied"}, expiration: Date.now() - 1000})', true],
			'choice without an expiry' => ['JSON.stringify({consentMode: {ad_storage: "denied"}})', false],
			'flat choice'              => ['JSON.stringify({ad_storage: "denied"})', false],
			'malformed JSON'           => ['"{consentMode:"', true],
			'JSON null'                => ['"null"', true],
			'JSON number'              => ['"5"', true],
			'blocked storage'          => ['BLOCKED', true],
		];
	}

	/**
	 * The two scripts each read the stored choice; they must agree on every value.
	 *
	 * @since 26.52.02
	 */
	#[DataProvider('storedValues')]
	public function testOpensExactlyWhenTheBannerScriptWould(string $stored, bool $opens): void
	{
		$this->assertSame($opens, $this->runScenario($stored, 'early(); report(root.open);'), 'early script');
		$this->assertSame($opens, $this->runScenario($stored, 'banner(); report(root.open);'), 'consent-banner.js');
	}

	/**
	 * The visitor's focus must not move again. Reopening later, via the icon, must still work.
	 *
	 * @since 26.52.02
	 */
	public function testTheBannerScriptDoesNotOpenAnOpenDialogAgain(): void
	{
		$this->assertSame([1, 2], $this->runScenario('null', 'early(); banner(); var before = root.shown; root.showModal(); report([before, root.shown]);'));
	}

	/**
	 * @since 26.52.02
	 */
	public function testAClickBeforeTheBannerScriptIsAppliedOnceItRuns(): void
	{
		$result = $this->runScenario('null', <<<'JS'
early();
click('reject-all');
var before = [root.open, written];
banner();
report([before, root.open, JSON.parse(written).consentMode.analytics_storage, updates]);
JS);

		$this->assertSame([[true, null], false, 'denied', 1], $result);
	}

	/**
	 * @since 26.52.02
	 */
	public function testEscapeDoesNotCloseTheDialogBeforeTheBannerScriptRuns(): void
	{
		$this->assertSame([true, true, false], $this->runScenario('null', <<<'JS'
early();
report([fire('keydown', {key: 'Escape'}), fire('cancel', {}), fire('keydown', {key: 'Tab'})]);
JS));
	}

	/**
	 * Ad blockers may block consent-banner.js. An open modal whose buttons do
	 * nothing would then lock the whole page.
	 *
	 * @since 26.52.02
	 */
	public function testClosesTheDialogWhenTheBannerScriptNeverRuns(): void
	{
		$this->assertSame([true, false], $this->runScenario('null', 'early(); var before = root.open; ready(); report([before, root.open]);'));
	}

	/**
	 * @since 26.52.02
	 */
	public function testKeepsTheDialogOpenOnceTheBannerScriptRuns(): void
	{
		$this->assertTrue($this->runScenario('null', 'early(); banner(); ready(); report(root.open);'));
	}

	/**
	 * The banner script finds a stored choice after all, e.g. one made in another tab.
	 *
	 * @since 26.52.02
	 */
	public function testClosesADialogThatIsNoLongerNeeded(): void
	{
		$this->assertFalse($this->runScenario('null', 'early(); stored = JSON.stringify({ad_storage: "denied"}); banner(); ready(); report(root.open);'));
	}

	/**
	 * A site override of the layout may lack the dialog, or not use <dialog>.
	 *
	 * @since 26.52.02
	 */
	public function testDoesNothingWithoutAUsableDialog(): void
	{
		$this->assertSame('ok', $this->runScenario('null', 'var dialog = root; root = null; early(); root = dialog; delete dialogPrototype.showModal; early(); report("ok");'));
	}

	/**
	 * The script is inlined in HTML.
	 *
	 * @since 26.52.02
	 */
	public function testContainsNoMarkupThatEndsTheScriptElement(): void
	{
		$this->assertDoesNotMatchRegularExpression('/<\/script|<!--/i', EarlyOpenScript::build());
	}

	/**
	 * Runs a scenario in node and returns what it passes to report().
	 *
	 * @param   string  $stored    JavaScript expression for the stored value, or BLOCKED.
	 * @param   string  $scenario  JavaScript that calls early(), banner(), click(), fire(), ready() and report().
	 *
	 * @return  mixed
	 *
	 * @since 26.52.02
	 */
	private function runScenario(string $stored, string $scenario): mixed
	{
		$early   = json_encode(EarlyOpenScript::build(), JSON_THROW_ON_ERROR);
		$banner  = json_encode((string) file_get_contents(dirname(__DIR__, 2) . '/media/js/consent-banner.js'), JSON_THROW_ON_ERROR);
		$harness = <<<JS
var BLOCKED = {};
var stored = {$stored};
var written = null, updates = 0, readyListeners = [], timers = [];
var dialogPrototype = {
	showModal: function () { this.open = true; this.shown++; }
};
var root = Object.assign(Object.create(dialogPrototype), {
	open: false,
	shown: 0,
	listeners: [],
	getAttribute: function () { return '1000'; },
	querySelector: function () { return null; },
	classList: {add: function () {}},
	close: function () { this.open = false; },
	addEventListener: function (type, listener) { this.listeners.push([type, listener]); },
	removeEventListener: function (type, listener) {
		this.listeners = this.listeners.filter(function (l) { return l[0] !== type || l[1] !== listener; });
	}
});
globalThis.window = globalThis;
window.location = {hostname: 'localhost'};
window.gtag = function () { updates++; };
window.setTimeout = function (callback) { timers.push(callback); };
Object.defineProperty(globalThis, 'localStorage', {configurable: true, value: {
	getItem: function () { if (stored === BLOCKED) { throw new Error('SecurityError'); } return stored; },
	setItem: function (key, value) { stored = written = value; }
}});
globalThis.document = {
	readyState: 'interactive',
	cookie: '',
	querySelector: function (selector) { return selector === '[data-consent-banner]' ? root : null; },
	addEventListener: function (type, listener) { if (type === 'DOMContentLoaded') { readyListeners.push(listener); } }
};
function early() { (0, eval)({$early}); }
function banner() { (0, eval)({$banner}); }
function fire(type, event) {
	var prevented = false;
	event.type = type;
	event.preventDefault = function () { prevented = true; };
	root.listeners.slice().forEach(function (l) { if (l[0] === type) { l[1](event); } });
	return prevented;
}
function click(action) {
	var button = {
		getAttribute: function () { return action; },
		closest: function () { return button; },
		click: function () { fire('click', {target: button}); }
	};
	button.click();
}
function ready() { readyListeners.forEach(function (l) { l(); }); timers.forEach(function (l) { l(); }); }
function report(value) { process.stdout.write(JSON.stringify(value)); }
{$scenario}
JS;

		$file = tempnam(sys_get_temp_dir(), 'consent') . '.js';
		file_put_contents($file, $harness);
		$output = (string) shell_exec('node ' . escapeshellarg($file) . ' 2>&1');
		unlink($file);

		$this->assertJson($output, $output);

		return json_decode($output, true);
	}
}
