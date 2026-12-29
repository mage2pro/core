<?php
# 2026-12-29 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Framework\Test\Log;
use DateTimeImmutable as DTI;
use Df\Core\TestCase as _P;
use Df\Framework\Log\Record as S;
use Monolog\Level as L;
use Monolog\LogRecord as MR;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException as RE;
/**
 * 2026-12-29
 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
 * https://github.com/mage2pro/core/issues/500
 */
final class Record extends _P {
	/**
	 * 2026-12-29
	 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
	 * https://github.com/mage2pro/core/issues/500
	 * @test
	 */
	#[Test]
	function t01():void {
		$ex = new RE('Boom'); /** @var RE $ex */
		$mr = new MR(new DTI(), 'main', L::Error, 'Monolog 3 error', ['exception' => $ex], ['k' => 'v']); /** @var MR $mr */
		$r = new S($mr); /** @var S $r */
		self::assertSame($mr, $r->source());
		self::assertSame('Monolog 3 error', $r->msg());
		self::assertSame(400, $r->level());
		self::assertSame(['k' => 'v'], $r->extra());
		self::assertSame($ex, $r->e());
		self::assertSame('Monolog 3 error', $r->a()['message']);
	}

	/**
	 * 2026-12-29
	 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
	 * https://github.com/mage2pro/core/issues/500
	 * @test
	 */
	#[Test]
	function t02():void {
		$ex = new RE('Boom 2'); /** @var RE $ex */
		$a = [
			'context' => ['exception' => $ex]
			,'extra' => ['k' => 'v']
			,'level' => 400
			,'message' => 'Monolog 2 error'
		]; /** @var array(string => mixed) $a */
		$r = new S($a); /** @var S $r */
		self::assertSame($a, $r->source());
		self::assertSame($a, $r->a());
		self::assertSame('Monolog 2 error', $r->msg());
		self::assertTrue($r->msg('Monolog 2'));
		self::assertSame(400, $r->level());
		self::assertSame(['k' => 'v'], $r->extra());
		self::assertSame($ex, $r->e());
	}

	/**
	 * 2026-12-29
	 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
	 * https://github.com/mage2pro/core/issues/500
	 * @test
	 */
	#[Test]
	function t03():void {
		$ex = new RE('Typed'); /** @var RE $ex */
		$mr = new MR(new DTI(), 'main', L::Warning, 'Warn', ['exception' => $ex]); /** @var MR $mr */
		$r1 = new S($mr); /** @var S $r1 */
		self::assertTrue($r1->e(RE::class));
		$r2 = new S(['context' => ['exception' => 'stringified'], 'level' => 500, 'message' => 'Crit']); /** @var S $r2 */
		self::assertNull($r2->e());
	}

	/**
	 * 2026-12-29
	 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
	 * https://github.com/mage2pro/core/issues/500
	 * @override
	 * @see \Df\Core\TestCase::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}

	/**
	 * 2026-12-29
	 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
	 * https://github.com/mage2pro/core/issues/500
	 * 2026-12-29
	 * "Place non-static methods before static methods across all mage2pro/core classes":
	 * https://github.com/mage2pro/core/issues/505
	 * @override
	 * @see \PHPUnit\Framework\TestCase::setUpBeforeClass()
	 * @used-by \PHPUnit\Framework\TestSuite::run()
	 */
	static function setUpBeforeClass():void {
		if (!self::$_loaded) {
			self::$_loaded = true;
			$base = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR; /** @var string $base */
			spl_autoload_register(function(string $c) use($base):void {
				if (0 === strpos($c, 'Df\\')) {
					$f = $base . str_replace('\\', DIRECTORY_SEPARATOR, substr($c, 3)) . '.php'; /** @var string $f */
					if (is_file($f)) {
						require_once $f;
					}
				}
			}, true, true);
		}
	}

	/**
	 * 2026-12-29
	 * "Use native instanceof in Df\Framework\Log\Record::__construct() without ObjectManager lookup":
	 * https://github.com/mage2pro/core/issues/500
	 * @used-by self::setUpBeforeClass()
	 * @var bool
	 */
	private static $_loaded = false;
}