<?php

namespace Slendium\OcdMariaDb\InfoSchema;

use PDO;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final readonly class Table {

	/** @param non-empty-string $name */
	public static function exists(PDO $pdo, string $name): bool {
		$stmt = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES '
			.'WHERE TABLE_SCHEMA = SCHEMA() '
			.'AND TABLE_NAME = :table'
		);
		$stmt->execute([ 'table' => $name ]);
		return $stmt->fetchColumn(0) !== false;
	}

	private function __construct() { }

}
