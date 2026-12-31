<?php
# 2026-12-31 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Core\Test\lib;
use Df\Core\TestCase as _P;
use PHPUnit\Framework\Attributes\Test;
use stdClass as SC;
/**
 * 2026-12-31
 * "Add compact and stdClass modes to df_json_encode and df_json_decode":
 * https://github.com/mage2pro/core/issues/518
 */
final class json extends _P {
	/**
	 * 2026-12-31
	 * "Add compact and stdClass modes to df_json_encode and df_json_decode":
	 * https://github.com/mage2pro/core/issues/518
	 * @test
	 */
	#[Test]
	function t01():void {
		$compact = df_json_encode(['a' => 1, 'b' => 'x/y'], 0, false); /** @var string $compact */
		self::assertSame('{"a":1,"b":"x/y"}', $compact);
		self::assertFalse(df_contains($compact, "\n"));
		$pretty = df_json_encode(['a' => 1]); /** @var string $pretty */
		self::assertTrue(df_contains($pretty, "\n"));
	}

	/**
	 * 2026-12-31
	 * "Add compact and stdClass modes to df_json_encode and df_json_decode":
	 * https://github.com/mage2pro/core/issues/518
	 * @test
	 */
	#[Test]
	function t02():void {
		$flags = JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG; /** @var int $flags */
		self::assertSame('{"v":"\u003Ca\u003E\u0026\u0027\u0022"}', df_json_encode(['v' => '<a>&\'"'], $flags, false));
	}

	/**
	 * 2026-12-31
	 * "Add compact and stdClass modes to df_json_encode and df_json_decode":
	 * https://github.com/mage2pro/core/issues/518
	 * @test
	 */
	#[Test]
	function t03():void {
		$obj = df_json_decode('{"a":1,"b":{"c":2}}', true, false);
		self::assertInstanceOf(SC::class, $obj);
		self::assertSame(1, $obj->a);
		self::assertInstanceOf(SC::class, $obj->b);
		self::assertSame(2, $obj->b->c);
		self::assertSame(['a' => 1], df_json_decode('{"a":1}'));
	}

	/**
	 * 2026-12-31
	 * "Add compact and stdClass modes to df_json_encode and df_json_decode":
	 * https://github.com/mage2pro/core/issues/518
	 * @test
	 */
	#[Test]
	function t04():void {
		self::assertNull(df_json_decode('{broken', false, false));
		self::assertSame([1, 2], df_json_decode('[1,2]', false, false));
	}

	/**
	 * 2026-12-31
	 * "Add compact and stdClass modes to df_json_encode and df_json_decode":
	 * https://github.com/mage2pro/core/issues/518
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}
}