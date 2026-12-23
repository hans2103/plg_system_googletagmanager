<?php

/**
 * @package    GoogleTagManager
 *
 * @author     HKweb <info@hkweb.nl>
 * @copyright  Copyright (C) 2025 HKweb. All rights reserved.
 * @license    GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

declare(strict_types=1);

namespace HKweb\Plugin\System\GoogleTagManager\Tests\Html;

use HKweb\Plugin\System\GoogleTagManager\Html\InlineScript;
use PHPUnit\Framework\TestCase;

/**
 * Tests for InlineScript.
 *
 * @since 26.52.02
 */
class InlineScriptTest extends TestCase
{
	/**
	 * @since 26.52.02
	 */
	public function testAddsTheEscapedNonce(): void
	{
		$this->assertSame('<script nonce="a&quot;b">run();</script>', InlineScript::tag('run();', 'a"b'));
	}

	/**
	 * @since 26.52.02
	 */
	public function testOmitsAnEmptyNonce(): void
	{
		$this->assertSame('<script>run();</script>', InlineScript::tag('run();', ''));
		$this->assertSame('<script>run();</script>', InlineScript::tag('run();'));
	}
}
