<?php

namespace Slendium\OcdMariaDb\Common;

/**
 * Semantic container for any MariaDB expression that needs to survive unchanged.
 *
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class Expression {

	public function __construct(

		/** @var non-empty-string */
		private string $expr,

	) { }

	/** @return non-empty-string */
	public function __toString(): string {
		return $this->expr;
	}

}
