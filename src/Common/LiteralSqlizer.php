<?php

namespace Slendium\OcdMariaDb\Common;

use stdClass;
use BackedEnum;
use DateTimeInterface;
use LogicException;
use SortDirection;
use Stringable;

use Slendium\OcdMariaDb\Common\Expression;

/**
 * Utilities for converting literal values to SQL.
 *
 * > **DANGER:**
 * > Do not use these methods in data queries to defend against SQL injection.
 * > These methods are used in situations where the input is controlled by the developer and strings
 * > still need to be escaped, but where prepared statements are not allowed (such as `ALTER TABLE` statements).
 * > Use [prepared statements](https://www.php.net/manual/en/pdo.prepare.php) whenever you need to
 * > use an untrusted string in a query.
 *
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class LiteralSqlizer {

	const TRUE = '1';

	const FALSE = '0';

	const NULL = 'NULL';

	const ASCENDING = 'ASC';

	const DESCENDING = 'DESC';

	const DATETIME_FORMAT = 'Y-m-d H:i:s';

	/** @return non-empty-string */
	public static function formatValue(mixed $value): string {
		return match(true) {
			\is_array($value) => self::formatString(\json_encode($value)), // @phpstan-ignore argument.type (json_encode wont be false)
			\is_string($value) => self::formatString($value),
			(\is_int($value) || \is_float($value)) && \is_finite($value) => (string)$value,
			\is_bool($value) => self::formatBool($value),
			$value instanceof Expression => $value->__toString(),
			$value instanceof DateTimeInterface => self::formatDateTime($value),
			$value instanceof BackedEnum => \is_string($value->value)
				? self::formatString($value->value)
				: self::formatString((string)$value->value),
			$value === null => self::NULL,
			default => throw new LogicException('Expected a supported literal value type, not '.\get_debug_type($value))
		};
	}

	/** Converts a native value into a value suitable for a prepared parameter. */
	public static function normalizePreparedArgument(mixed $value): mixed {
		self::throwIfPreparedArgumentInvalid($value);

		if (\is_bool($value)) {
			return self::formatBool($value);
		} else if (\is_array($value) || $value instanceof stdClass) {
			return \json_encode($value);
		} else if ($value instanceof DateTimeInterface) {
			return self::formatDateTime($value);
		} else if ($value instanceof Stringable) {
			return $value->__toString();
		} else if ($value instanceof BackedEnum) {
			return $value->value;
		// Object to JSON conversion needs to happen AFTER the instanceof checks
		} else if (\is_object($value)) {
			return \json_encode($value);
		}
		return $value;
	}

	/** @return non-empty-string */
	public static function formatDateTime(DateTimeInterface $value): string {
		return $value->format(self::DATETIME_FORMAT);
	}

	/** @return self::TRUE|self::FALSE */
	public static function formatBool(bool $value): string {
		return $value
			? self::TRUE
			: self::FALSE;
	}

	/** @return non-empty-string */
	public static function formatString(string $value): string {
		$out = '';
		foreach (\mb_str_split($value) as $char) {
			$out .= match($char) {
				"\0" => '\\0',
				"\b" => '\\b',
				"\r" => '\\r',
				"\t" => '\\t',
				"\n" => '\\n',
				chr(26) => '\\Z',
				'\\' => '\\\\',
				"'" => "\\'",
				default => $char
			};
		}
		return "'$out'";
	}

	/** @return self::ASCENDING|self::DESCENDING */
	public static function formatSortDirection(SortDirection $direction): string {
		return match($direction) {
			SortDirection::Ascending => self::ASCENDING,
			default => self::DESCENDING
		};
	}

	private static function throwIfPreparedArgumentInvalid(mixed $value): void {
		if (\is_float($value) && !\is_finite($value)) {
			if (\is_nan($value)) {
				$value = 'NAN';
			}
			throw new LogicException("Expected float value to be finite, not $value");
		}
	}

}
