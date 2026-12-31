<?php
# 2026-12-30 Dmitrii Fediuk https://github.com/dmitrii-fediuk
namespace Df\GraphQL;
use Magento\Framework\App\DeploymentConfig as Cfg;
use Magento\Framework\App\Request\Http as HttpReq;
use stdClass as SC;
/**
 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
 * https://github.com/mage2pro/core/issues/512
 * @used-by \Df\GraphQL\Plugin\Framework\App\FrontControllerInterface::__construct()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t01()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t02()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t03()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t04()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t05()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t06()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t07()
 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t08()
 */
final class EnvelopeValidator {
	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by \Df\GraphQL\Plugin\Framework\App\FrontControllerInterface::__construct()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t01()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t02()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t03()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t04()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t05()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t06()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t07()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t08()
	 * @param string[] $passThroughContentTypes [optional]
	 */
	function __construct(?Cfg $cfg = null, array $passThroughContentTypes = ['multipart/form-data'], bool $allowBatch = false) {
		$this->_cfg = $cfg;
		$this->_passThrough = array_values(df_clean(df_map($passThroughContentTypes, function($v):string {return
			is_string($v) ? self::mediaType($v) : ''
		;})));
		$this->_allowBatch = $allowBatch;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by \Df\GraphQL\Plugin\Framework\App\FrontControllerInterface::aroundDispatch()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t01()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t02()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t03()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t04()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t05()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t06()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t07()
	 * @used-by \Df\GraphQL\Test\EnvelopeValidator::t08()
	 * @return array(int|string)
	 */
	function validate(HttpReq $req):array {
		if ($req->isPost()) {
			$r = $this->validatePost($req); /** @var array(int|string) $r */
		}
		elseif ($req->isGet()) {
			$r = $this->validateGet($req);
		}
		else {
			$r = [];
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validatePost()
	 */
	private function isPassThrough(string $media):bool {return
		'' !== $media && in_array($media, $this->_passThrough, true)
	;}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateGetMap()
	 * @used-by self::validatePost()
	 */
	private function maxBodyBytes():int {
		$v = null === $this->_cfg ? null : df_try(function() {return $this->_cfg->get(self::CFG_MAX_BODY);}, null);
		if (is_int($v) && 0 <= $v) {
			$r = $v; /** @var int $r */
		}
		elseif (is_string($v) && ctype_digit($t = trim($v))) {/** @var string $t */
			$r = (int)$t;
		}
		else {
			$r = self::DEFAULT_MAX_BODY;
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validate()
	 * @return array(int|string)
	 */
	private function validateGet(HttpReq $req):array {
		$p = $req->getParams(); /** @var array(string => mixed) $p */
		$r = []; /** @var array(int|string) $r */
		if (null !== ($q = dfa($p, 'query')) && !is_string($q)) {
			$r = [400, self::ERR_QUERY];
		}
		elseif (null !== ($op = dfa($p, 'operationName')) && !is_string($op)) {
			$r = [400, self::ERR_OP];
		}
		else {
			if (null !== ($vars = dfa($p, 'variables'))) {
				$r = $this->validateGetMap($vars, self::ERR_VARS);
			}
			if (!$r && null !== ($ext = dfa($p, 'extensions'))) {
				$r = $this->validateGetMap($ext, self::ERR_EXT);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateGet()
	 * @param mixed $raw
	 * @return array(int|string)
	 */
	private function validateGetMap($raw, string $errMsg):array {
		$r = []; /** @var array(int|string) $r */
		if (null !== $raw && '' !== $raw) {
			$limit = $this->maxBodyBytes(); /** @var int $limit */
			if (!is_string($raw)) {
				$r = [400, $errMsg];
			}
			elseif (0 < $limit && $limit < strlen($raw)) {
				$r = [413, self::ERR_SIZE];
			}
			else {
				$r = self::validateJsonMap($raw, $errMsg);
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validate()
	 * @return array(int|string)
	 */
	private function validatePost(HttpReq $req):array {
		$r = []; /** @var array(int|string) $r */
		$media = self::mediaType((string)$req->getHeader('Content-Type')); /** @var string $media */
		if (!$this->isPassThrough($media)) {
			if ('application/json' !== $media) {
				$r = [415, self::ERR_CT];
			}
			else {
				$body = (string)$req->getContent(); /** @var string $body */
				$limit = $this->maxBodyBytes(); /** @var int $limit */
				$r = 0 < $limit && $limit < strlen($body)
					? [413, self::ERR_SIZE]
					: $this->validatePostJson(df_trim_left($body, " \t\r\n"))
				;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validatePost()
	 * @return array(int|string)
	 */
	private function validatePostJson(string $trim):array {
		$r = [400, self::ERR_JSON]; /** @var array(int|string) $r */
		if ('' !== $trim) {
			$c = $trim[0]; /** @var string $c */
			if ('{' === $c) {
				# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
				# https://github.com/mage2pro/core/issues/519
				$data = df_json_decode($trim, false, false);
				if (JSON_ERROR_NONE === json_last_error() && $data instanceof SC) {
					$r = self::validateFields($data);
				}
			}
			elseif ($this->_allowBatch && '[' === $c) {
				# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
				# https://github.com/mage2pro/core/issues/519
				$data = df_json_decode($trim, false, false);
				if (JSON_ERROR_NONE === json_last_error() && is_array($data) && $data) {
					$r = self::validateBatch($data);
				}
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateFields()
	 * @used-by self::validateJsonMap()
	 * @param mixed $v
	 */
	private static function isValidMap($v):bool {return null === $v || $v instanceof SC || [] === $v;}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::validatePost()
	 */
	private static function mediaType(string $ct):string {return strtolower(trim((string)df_first(explode(';', $ct, 2))));}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validatePostJson()
	 * @param mixed[] $items
	 * @return array(int|string)
	 */
	private static function validateBatch(array $items):array {
		$r = []; /** @var array(int|string) $r */
		foreach ($items as $item) {
			if (!$item instanceof SC) {
				$r = [400, self::ERR_JSON];
				break;
			}
			$r = self::validateFields($item);
			if ($r) {
				break;
			}
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateBatch()
	 * @used-by self::validatePostJson()
	 * @return array(int|string)
	 */
	private static function validateFields(SC $d):array {
		$r = []; /** @var array(int|string) $r */
		if (property_exists($d, 'query') && null !== $d->query && !is_string($d->query)) {
			$r = [400, self::ERR_QUERY];
		}
		elseif (property_exists($d, 'variables') && !self::isValidMap($d->variables)) {
			$r = [400, self::ERR_VARS];
		}
		elseif (property_exists($d, 'operationName') && null !== $d->operationName && !is_string($d->operationName)) {
			$r = [400, self::ERR_OP];
		}
		elseif (property_exists($d, 'extensions') && !self::isValidMap($d->extensions)) {
			$r = [400, self::ERR_EXT];
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateGetMap()
	 * @return array(int|string)
	 */
	private static function validateJsonMap(string $raw, string $errMsg):array {
		$trim = df_trim_left($raw, " \t\r\n"); /** @var string $trim */
		if ('' === $trim) {
			$r = [400, self::ERR_JSON]; /** @var array(int|string) $r */
		}
		else {
			# 2026-12-31 "Refactor Df_GraphQL classes and tests to mage2pro conventions":
			# https://github.com/mage2pro/core/issues/519
			$v = df_json_decode($trim, false, false);
			$r = JSON_ERROR_NONE !== json_last_error()
				? [400, self::ERR_JSON]
				: (self::isValidMap($v) ? [] : [400, $errMsg])
			;
		}
		return $r;
	}

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::validatePostJson()
	 * @var bool
	 */
	private $_allowBatch;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::maxBodyBytes()
	 * @var Cfg|null
	 */
	private $_cfg;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::__construct()
	 * @used-by self::isPassThrough()
	 * @var string[]
	 */
	private $_passThrough;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::maxBodyBytes()
	 */
	private const CFG_MAX_BODY = 'graphql/max_request_body_size';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::maxBodyBytes()
	 */
	private const DEFAULT_MAX_BODY = 1048576;

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validatePost()
	 */
	private const ERR_CT = 'Request content type must be application/json';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateFields()
	 * @used-by self::validateGet()
	 */
	private const ERR_EXT = 'GraphQL "extensions" must be a JSON object.';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateBatch()
	 * @used-by self::validateJsonMap()
	 * @used-by self::validatePostJson()
	 */
	private const ERR_JSON = 'Invalid JSON in GraphQL request.';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateFields()
	 * @used-by self::validateGet()
	 */
	private const ERR_OP = 'GraphQL "operationName" must be a string.';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateFields()
	 * @used-by self::validateGet()
	 */
	private const ERR_QUERY = 'GraphQL "query" must be a string.';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateGetMap()
	 * @used-by self::validatePost()
	 */
	private const ERR_SIZE = 'Request body is too large.';

	/**
	 * 2026-12-30 "Move GraphQL components into mirrored Df_GraphQL module":
	 * https://github.com/mage2pro/core/issues/512
	 * @used-by self::validateFields()
	 * @used-by self::validateGet()
	 */
	private const ERR_VARS = 'GraphQL "variables" must be a JSON object.';
}