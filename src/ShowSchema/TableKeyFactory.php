<?php

namespace Slendium\OcdMariaDb\ShowSchema;

use Slendium\OcdMariaDb\Common\TableKey;
use Slendium\OcdMariaDb\Common\TableKeyColumn;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class TableKeyFactory {

	/** @param non-empty-list<Index> $indexes */
	public static function createFromIndexes(array $indexes): TableKey {
		\usort($indexes, fn($a, $b) => $a->Seq_in_index <=> $b->Seq_in_index);
		return new TableKey(\array_map(self::convertIndexToColumn(?), $indexes));
	}

	private static function convertIndexToColumn(Index $idx): TableKeyColumn {
		return new TableKeyColumn($idx->Column_name, $idx->direction);
	}

	private function __construct() { }

}
