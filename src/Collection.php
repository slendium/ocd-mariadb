<?php

namespace Slendium\OcdMariaDb;

use Override;
use PDO;
use Traversable;

use Slendium\Ocd\Collection as ICollection;
use Slendium\Ocd\Collection\WriteCommand;
use Slendium\Ocd\Cursor\Countable as CursorCountable;
use Slendium\Ocd\Cursor\Filterable;
use Slendium\Ocd\Cursor\Scrollable;
use Slendium\Ocd\Cursor\Sortable;
use Slendium\Ocd\Query\Predicate;
use Slendium\Ocd\Query\Update;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final readonly class Collection implements ICollection {

	public function __construct(

		private PDO $pdo,

		/** @var non-empty-string */
		private string $name,

	) { }

	#[Override]
	public function openCursor(): Filterable&Scrollable&Traversable&Sortable&CursorCountable {
		return new Collection\Cursor($this->pdo, $this->name); // @phpstan-ignore return.type (generics shenanigans)
	}

	#[Override]
	public function startInsert(array $documents): WriteCommand {
		return new Collection\InsertCommand($this->pdo, $this->name, $documents);
	}

	#[Override]
	public function startUpdate(Predicate $filter, array $updates): WriteCommand {
		return new Collection\UpdateCommand($this->pdo, $this->name, $filter, $updates);
	}

	#[Override]
	public function startDelete(Predicate $filter): WriteCommand {
		return new Collection\DeleteCommand($this->pdo, $this->name, $filter);
	}

}
