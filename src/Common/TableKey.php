<?php

namespace Slendium\OcdMariaDb\Common;

use Slendium\Ocd\Schema\Constraint;
use Slendium\Ocd\Schema\Index as SchemaIndex;

/**
 * An ordered list of columns which create a key together.
 *
 * The order of columns is important.
 *
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final readonly class TableKey {

	/** @param non-empty-list<string> $names */
	public static function fromStringList(array $names): self {
		return new self(\array_map(fn($name) => new TableKeyColumn($name), $names));
	}

	public static function fromSchemaIndex(SchemaIndex $index): self {
		return new self(\array_map(fn($part) => new TableKeyColumn($part->field, $part->direction), $index->parts));
	}

	public static function fromUniqueConstraint(Constraint\Unique $unique): self {
		return self::fromStringList($unique->fields);
	}

	public function __construct(

		/** @var non-empty-list<TableKeyColumn> */
		public array $columns,

	) { }

	public function equals(self $other): bool {
		foreach ($this->columns as $i => $column) {
			if (!isset($other->columns[$i]) || !$other->columns[$i]->equals($column)) {
				return false;
			}
		}
		return true;
	}

	/** @return non-empty-string */
	public function __toString(): string {
		return \implode(', ', $this->columns);
	}

}
