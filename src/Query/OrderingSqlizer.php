<?php

namespace Slendium\OcdMariaDb\Query;

use Slendium\Ocd\Query\Ordering;

use Slendium\OcdMariaDb\Common\LiteralSqlizer;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class OrderingSqlizer extends Sqlizer {

	public function __construct() {
		// set an argument prefix for completeness, but arguments are not used
		parent::__construct('o');
	}

	// sqlize could be a static method now, but it will need state once subqueries get implemented

	/** @param non-empty-list<Ordering> $order */
	public function sqlize(array $order): string {
		$orderExprs = [ ];
		foreach ($order as $ordering) {
			$valueExpr = $this->newValueExpr($ordering->path);
			$direction = LiteralSqlizer::formatSortDirection($ordering->direction);

			$orderExprs[] = "$valueExpr $direction";
		}

		return \implode(', ', $orderExprs);
	}

}
