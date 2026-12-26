<?php
# 2026-12-26 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\Qa\Test\Trace;
use Df\Qa\Trace as T;
use Df\Qa\Trace\Formatter as F;
use Magento\Framework\App\ObjectManager as OM;
use Magento\Framework\Module\Manager as MM;
use Magento\Framework\ObjectManagerInterface as OMI;
use PHPUnit\Framework\TestCase as _P;
use ReflectionMethod as Rm;
# 2026-12-26 "Fix PHP 8.3 return type in Formatter and release 11.6.2": https://github.com/mage2pro/core/issues/485
final class FormatterTest extends _P {
	# 2026-12-26 "Fix PHP 8.3 return type in Formatter and release 11.6.2": https://github.com/mage2pro/core/issues/485
	function testCatchClosureReturnsString():void {
		$m = new Rm(F::class, 'p');
		$lines = array_slice(file($m->getFileName()), $m->getStartLine() - 1, $m->getEndLine() - $m->getStartLine() + 1);
		$src = implode('', $lines);
		$this->assertStringContainsString('function(\Throwable $th):string', $src);
		$this->assertStringContainsString('return $r;', $src);
		if (!defined('BP')) {define('BP', dirname(__DIR__, 6));}
		$mm = $this->createMock(MM::class);
		$mm->method('isEnabled')->willReturn(false);
		$om = $this->createMock(OMI::class);
		$om->method('get')->willReturnCallback(function(string $c) use($mm) {return MM::class === $c ? $mm : $this->createMock($c);});
		OM::setInstance($om);
		$badTrace = new T([['file' => '', 'function' => 'trace boom', 'line' => 1]]);
		$out = F::p($badTrace);
		$this->assertStringContainsString('trace boom', $out);
	}
}