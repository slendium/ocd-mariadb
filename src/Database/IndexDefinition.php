<?php

namespace Slendium\OcdMariaDb\Database;

use Override;
use RuntimeException;
use SortDirection;

use Slendium\Ocd\Schema\Constraint\Unique as UniqueConstraint;
use Slendium\Ocd\Schema\Index as SchemaIndex;
use Slendium\Ocd\Schema\IndexPart as SchemaIndexPart;

use Slendium\OcdMariaDb\Common\Diff;
use Slendium\OcdMariaDb\Common\TableKey;
use Slendium\OcdMariaDb\ShowSchema\Index as ShowIndex;
use Slendium\OcdMariaDb\ShowSchema\TableIndexes;
use Slendium\OcdMariaDb\ShowSchema\TableKeyFactory;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class IndexDefinition implements Diff\Identifiable {

	#[Override]
	public string $identity {
		get => $this->get_identity();
	}

	private string $type {
		get => $this->isUnique
			? 'UNIQUE INDEX'
			: 'INDEX';
	}

	/** @return list<self> */
	public static function fromTableIndexes(TableIndexes $table): array {
		$map = [ ];

		foreach ($table->indexes as $index) {
			if ($index->isPrimary) {
				continue;
			}

			if (!isset($map[$index->Key_name])) {
				$map[$index->Key_name] = [
					'indexes' => [ ],
					'isUnique' => $index->isUnique
				];
			}
			$map[$index->Key_name]['indexes'][] = $index;
			if ($index->isUnique !== $map[$index->Key_name]['isUnique']) {
				throw new RuntimeException('Expected all columns of the same key to have the same uniqueness');
			}
		}

		$result = [ ];
		foreach ($map as $name => $specs) {
			$result[] = self::fromIndexes($name, $specs['indexes'], $specs['isUnique']);
		}
		return $result;
	}

	public static function fromSchema(UniqueConstraint|SchemaIndex $index): self {
		if ($index instanceof UniqueConstraint) {
			return new self(
				self::generateUniqueConstraintName($index),
				TableKey::fromUniqueConstraint($index),
				isUnique: true,
			);
		}

		return new self(
			self::generateIndexName($index),
			TableKey::fromSchemaIndex($index),
			isUnique: false,
		);
	}

	/** @param non-empty-list<ShowIndex> $indexes */
	private static function fromIndexes(string $name, array $indexes, bool $isUnique): self {
		return new self($name, TableKeyFactory::createFromIndexes($indexes), $isUnique);
	}

	public function __construct(

		public readonly string $name,

		public readonly TableKey $key,

		public readonly bool $isUnique,

	) { }

	/** @return non-empty-string */
	public function toCreateTableClause(): string {
		return "{$this->type} `{$this->name}` ({$this->key})";
	}

	/** @return non-empty-string */
	public function toAlterTableDropClause(): string {
		return "DROP INDEX IF EXISTS `{$this->name}`";
	}

	/** @return non-empty-string */
	public function toAlterTableAddClause(): string {
		return "ADD {$this->type} IF NOT EXISTS `{$this->name}` ({$this->key})";
	}

	private function get_identity(): string {
		$columns = $this->key->columns;
		\sort($columns);
		return \implode(', ', $columns);
	}

	/** @return non-empty-string */
	private static function generateUniqueConstraintName(UniqueConstraint $unique): string {
		return $unique->fields
			|> \implode('_', ?)
			|> (fn($x) => "uni_idx_$x");
	}

	/** @return non-empty-string */
	private static function generateIndexName(SchemaIndex $index): string {
		return $index->parts
			|> \array_map(self::stringifyIndexPart(?), ?)
			|> \implode('_', ?)
			|> (fn($x) => "idx_$x");
	}

	/** @return non-empty-string */
	private static function stringifyIndexPart(SchemaIndexPart $part): string {
		return (match($part->direction) { // @phpstan-ignore return.type (will be fixed in ocd v0.4)
			SortDirection::Ascending => "{$part->field}_a_",
			SortDirection::Descending => "{$part->field}_d_",
			default => $part->field
		});
	}

}
