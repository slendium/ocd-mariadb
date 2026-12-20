<?php

namespace Slendium\OcdMariaDb\Query;

use BackedEnum;
use DateTimeInterface;

use Slendium\Ocd\Query\ValuePath;

use Slendium\OcdMariaDb\Common\LiteralSqlizer;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
abstract class Sqlizer {

	/** @var array<non-empty-string,mixed> */
	private array $arguments = [ ];

	protected static function inJsonContext(mixed ...$maybeFields): bool {
		foreach ($maybeFields as $maybeField) {
			if ($maybeField instanceof ValuePath && \count($maybeField->innerPath) > 0) {
				return true;
			}
		}
		return false;
	}

	public function __construct(

		/** @var non-empty-string */
		private string $argumentPrefix = 'a',

	) { }

	/**
	 * Creates the value expression associated with the given path.
	 *
	 * If an inner path is selected, a `JSON_VALUE(..)` expression is generated.
	 * Otherwise a simple column name or alias is returned.
	 *
	 * @return non-empty-string
	 */
	protected final function newValueExpr(ValuePath $path): string {
		if (\count($path->fieldPath) > 1) {
			throw new \Exception('Subqueries are not yet implemented');
		}

		return \count($path->innerPath) > 0
			? JsonPath::fromValuePath($path)->toValueExpr($path->fieldPath[0])
			: "`{$path->fieldPath[0]}`";
	}

	/** @param non-empty-list<ValuePath|DateTimeInterface|BackedEnum|string|float|int|bool|null> $values */
	protected final function newListExpr(array $values, bool $inJson): string {
		$out = '';
		foreach ($values as $i => $value) {
			if ($i !== 0) {
				$out .= ', ';
			}
			$out .= $this->newExpr($value, $inJson);
		}
		return $out;
	}

	/** @param bool $inJson Indicates if the value is used in a JSON context, ie. `JSON_VALUE(..) = ..` */
	protected final function newExpr(ValuePath|DateTimeInterface|BackedEnum|string|float|int|bool|null $literal, bool $inJson): string {
		if (\is_string($literal) || \is_float($literal) || \is_int($literal)) {
			return ':'.$this->addArgument($literal);
		} else if (\is_bool($literal)) {
			return $literal
				? LiteralSqlizer::TRUE
				: LiteralSqlizer::FALSE;
		} else if ($literal instanceof ValuePath) {
			return $this->newValueExpr($literal);
		} else if ($literal instanceof BackedEnum) {
			return ':'.$this->addArgument((string)$literal->value);
		} else if ($literal instanceof DateTimeInterface) {
			return $inJson
				? ':'.$this->addArgument($literal->getTimestamp())
				: ':'.$this->addArgument($literal->format(LiteralSqlizer::DATETIME_FORMAT));
		}
		return LiteralSqlizer::NULL;
	}

	/**
	 * @param mixed $value The argument value
	 * @return non-empty-string The argument name
	 */
	protected final function addArgument(mixed $value): string {
		$name = $this->argumentPrefix.\count($this->arguments);
		$this->arguments[$name] = LiteralSqlizer::normalizePreparedArgument($value);
		return $name;
	}

	/** @return array<non-empty-string,mixed> */
	protected final function getArguments(): array {
		return $this->arguments;
	}

	protected final function clearArguments(): void {
		$this->arguments = [ ];
	}

}
