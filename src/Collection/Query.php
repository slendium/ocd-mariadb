<?php

namespace Slendium\OcdMariaDb\Collection;

use ArrayAccess;
use Countable;
use Traversable;

use Slendium\Ocd\Query\Predicate;
use Slendium\Ocd\Query\Update;

use Slendium\OcdMariaDb\Common\LiteralSqlizer;
use Slendium\OcdMariaDb\Query\PredicateSqlizer;
use Slendium\OcdMariaDb\Query\UpdateSqlizer;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final readonly class Query {

	/**
	 * @param non-empty-string $table
	 * @param ArrayAccess<non-empty-string,mixed>&Countable&Traversable<non-empty-string,mixed> $document
	 */
	public static function insert(string $table, ArrayAccess&Countable&Traversable $document): self {
		$counter = 0;
		$columnOrder = [ ];
		$argumentOrder = [ ];
		$arguments = [ ];

		foreach ($document as $field => $value) {
			$argName = 'v'.($counter += 1);
			$columnOrder[] = $field;
			$argumentOrder[] = $argName;
			$arguments[$argName] = LiteralSqlizer::normalizePreparedArgument($value);
		}

		$columnListing = $columnOrder
			|> (fn($x) => \array_map(static fn($column) => "`$column`", $x))
			|> (fn($x) => \implode(', ', $x));
		$argumentListing = $argumentOrder
			|> (fn($x) => \array_map(static fn($argName) => ":$argName", $x))
			|> (fn($x) => \implode(', ', $x));

		return new self("INSERT INTO `$table` ($columnListing) VALUES ($argumentListing)", $arguments);
	}

	/**
	 * @param non-empty-string $table
	 * @param non-empty-list<Update> $set
	 */
	public static function update(string $table, array $set, Predicate $where): self {
		[ $setClause, $setArgs ] = (new UpdateSqlizer)->sqlize($set);
		[ $whereClause, $whereArgs ] = new PredicateSqlizer($table)->sqlize($where);

		return new self("UPDATE `$table` SET $setClause WHERE $whereClause", [ ...$setArgs, ...$whereArgs ]);
	}

	/** @param non-empty-string $table */
	public static function delete(string $table, Predicate $where): self {
		[ $whereClause, $whereArgs ] = new PredicateSqlizer($table)->sqlize($where);

		return new self("DELETE FROM `$table` WHERE $whereClause", $whereArgs);
	}

	private function __construct(

		/** @var non-empty-string */
		public string $sql,

		/** @var array<non-empty-string,mixed> */
		public array $arguments,

	) { }

}
