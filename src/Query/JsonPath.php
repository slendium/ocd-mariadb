<?php

namespace Slendium\OcdMariaDb\Query;

use Slendium\Ocd\Query\ValuePath;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final readonly class JsonPath {

	public static function fromValuePath(ValuePath $valuePath): self {
		return new self($valuePath->innerPath);
	}

	public function __construct(

		/** @var list<string> */
		public array $parts,

	) { }

	/**
	 * @param non-empty-string $field
	 * @return non-empty-string
	 */
	public function toValueExpr(string $field): string {
		return "JSON_VALUE(`$field`, '$this')";
	}

	/**
	 * @param non-empty-string $field
	 * @return non-empty-string
	 */
	public function toExistsExpr(string $field): string {
		return "JSON_EXISTS(`$field`, '$this')";
	}

	/**
	 * @param non-empty-string $field The JSON column to update
	 * @param non-empty-string $valueExpr The expression that produces the new value
	 * @return non-empty-string
	 */
	public function toSetExpr(string $field, string $valueExpr): string {
		return "JSON_SET(`$field`, '$this', $valueExpr)";
	}

	/**
	 * @param non-empty-string $field
	 * @param non-empty-string $valueExpr
	 * @return non-empty-string
	 */
	public function toArrayInsertExpr(string $field, string $valueExpr): string {
		return "JSON_ARRAY_INSERT(`$field`, '$this', $valueExpr)";
	}

	/** @return non-empty-string */
	public function __toString(): string {
		$out = '$';
		foreach ($this->parts as $part) {
			$out .= ".$part";
		}
		return $out;
	}

}
