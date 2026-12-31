<?php
# 2026-12-31 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Sentry\Test;
use Closure as Cl;
use Df\Core\TestCase as _P;
use Df\Sentry\Client as S;
use Magento\Framework\App\ObjectManager as OM;
use Magento\Framework\App\RequestInterface as IReq;
use Magento\Framework\Module\Dir\Reader;
use Magento\Framework\ObjectManagerInterface as IOM;
use Magento\Framework\UrlInterface as IUrl;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
/**
 * 2026-12-31
 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
 * https://github.com/mage2pro/core/issues/524
 */
final class Client extends _P {
	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @test
	 */
	#[Test]
	function t01():void {
		$req = self::createStub(IReq::class); /** @var IReq&Stub $req */
		$url = self::createStub(IUrl::class); /** @var IUrl&Stub $url */
		$url->method('getCurrentUrl')->willReturn('https://example.com/test');
		$om = self::createStub(IOM::class); /** @var IOM&Stub $om */
		$om->method('get')->willReturnMap([[IReq::class, $req], [IUrl::class, $url]]);
		OM::setInstance($om);
		$prev = [
			'CONTENT_TYPE' => dfa($_SERVER, 'CONTENT_TYPE')
			,'REQUEST_METHOD' => dfa($_SERVER, 'REQUEST_METHOD')
		]; /** @var array(string => mixed) $prev */
		$_SERVER['CONTENT_TYPE'] = 'application/json';
		$_SERVER['REQUEST_METHOD'] = 'GET';
		try {
			$c = new S(1, 'pub', 'priv'); /** @var S $c */
			$data = Cl::bind(function(S $s):array {return $s->get_http_data();}, null, S::class)($c); /** @var array(string => mixed) $data */
			self::assertSame('https://example.com/test', $data['request']['url']);
			self::assertSame('application/json', $data['request']['headers']['Content-Type']);
		}
		finally {
			foreach ($prev as $k => $v) {
				if (null === $v) {unset($_SERVER[$k]);}
				else {$_SERVER[$k] = $v;}
			}
		}
	}

	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @test
	 */
	#[Test]
	function t02():void {
		$reader = self::createStub(Reader::class); /** @var Reader&Stub $reader */
		$reader->method('getModuleDir')->willReturn(dirname(__DIR__, 2));
		$om = self::createStub(IOM::class); /** @var IOM&Stub $om */
		$om->method('get')->willReturnMap([[Reader::class, $reader]]);
		OM::setInstance($om);
		$c = new S(1, 'pub', 'priv'); /** @var S $c */
		$opts = Cl::bind(function(S $s):array {return $s->get_curl_options();}, null, S::class)($c); /** @var array(int => mixed) $opts */
		self::assertSame(2000, $opts[CURLOPT_TIMEOUT_MS]);
		$user = Cl::bind(function(S $s):array {return $s->get_user_data();}, null, S::class)($c); /** @var array(string => mixed) $user */
		self::assertSame([], $user);
	}

	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @override
	 * @see _P::setUp()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function setUp():void {
		$this->_prevOm = self::readOm();
		df_ram()->reset();
	}

	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @override
	 * @see \PHPUnit\Framework\TestCase::tearDown()
	 * @used-by \PHPUnit\Framework\TestCase::runBare()
	 */
	protected function tearDown():void {
		df_ram()->reset();
		if (null !== $this->_prevOm) {
			OM::setInstance($this->_prevOm);
		}
		else {
			self::clearOm();
		}
	}

	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @used-by self::tearDown()
	 */
	private static function clearOm():void {Cl::bind(function($v):void {$p = '_instance'; OM::$$p = $v;}, null, OM::class)(null);}

	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @used-by self::setUp()
	 * @return IOM|null
	 */
	private static function readOm() {return Cl::bind(function() {$p = '_instance'; return OM::$$p;}, null, OM::class)();}

	/**
	 * 2026-12-31
	 * "Fix non-Yoda comparisons and @var placement in Sentry Client":
	 * https://github.com/mage2pro/core/issues/524
	 * @used-by self::setUp()
	 * @used-by self::tearDown()
	 * @var IOM|null
	 */
	private $_prevOm;
}