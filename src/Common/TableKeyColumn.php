<?php

namespace Slendium\OcdMariaDb\Common;

use SortDirection;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final readonly class TableKeyColumn {

	public function __construct(

		public string $name,

		public ?SortDirection $direction = null,

	) { }

	public function equals(self $other): bool {
		return $this->name === $other->name
			&& $this->direction === $other->direction;
	}

	/** @return non-empty-string */
	public function __toString(): string {
		return match($this->direction) {
			SortDirection::Ascending => "`{$this->name}` ASC",
			SortDirection::Descending => "`{$this->name}` DESC",
			default => "`{$this->name}`"
		};
	}

}
