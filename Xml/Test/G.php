<?php
# 2026-12-31 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Xml\Test;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Xml\G as S;
use PHPUnit\Framework\Attributes\Test;
use SimpleXMLElement as X;
/**
 * 2026-12-31
 * "Fix PHPDoc annotations and nested addChildX argument in Xml G":
 * https://github.com/mage2pro/core/issues/525
 */
final class G extends _P {
	/**
	 * 2026-12-31
	 * "Fix PHPDoc annotations and nested addChildX argument in Xml G":
	 * https://github.com/mage2pro/core/issues/525
	 * @test
	 */
	#[Test]
	function t01():void {
		$g = df_xml_go('Root', [], [
			'Item' => df_xml_go('Child', ['id' => '1'], ['val' => 'ok'])
			,'Node' => [S::ATTR => ['k' => '1'], S::CONTENT => 'body']
		]); /** @var S $g */
		$read = Cl::bind(function(S $o):X {return $o->_x;}, null, S::class); /** @var Cl $read */
		$x = $read($g); /** @var X $x */
		$xml = (string)$x->asXML(); /** @var string $xml */
		self::assertTrue(df_contains($xml, '<Child xmlns="" id="1"><val xmlns="">ok</val></Child>'));
		self::assertTrue(df_contains($xml, '<Node xmlns="" k="1">body</Node>'));
	}

	/**
	 * 2026-12-31
	 * "Fix PHPDoc annotations and nested addChildX argument in Xml G":
	 * https://github.com/mage2pro/core/issues/525
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {}
}