<?php

namespace Slendium\OcdMariaDb\Query;

use Override;

use Slendium\Ocd\Query\Update;
use Slendium\Ocd\Query\UpdateVisitor;
use Slendium\Ocd\Query\ValuePath;

/**
 * @internal
 * @implements UpdateVisitor<string>
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class UpdateSqlizer extends Sqlizer implements UpdateVisitor {

	const ARGUMENT_PREFIX = 'u';

	public function __construct() {
		parent::__construct(self::ARGUMENT_PREFIX);
	}

	#[Override]
	public function visitAdd(Update\Add $stmt): string {
		self::throwIfMultiTable($stmt->path);

		$valueExpr = $this->newValueExpr($stmt->path);
		$argName = $this->addArgument($stmt->amount);
		$newValueExpr = "$valueExpr + :$argName";

		return $this->newAssignExpr($stmt->path, $newValueExpr);
	}

	#[Override]
	public function visitAppend(Update\Append $stmt): string {
		self::throwIfMultiTable($stmt->path);

		$argName = $this->addArgument($stmt->value);
		$arrayInsertExpr = JsonPath::fromValuePath($stmt->path)
			->toArrayInsertExpr($stmt->path->fieldPath[0], ":$argName");

		return "`{$stmt->path->fieldPath[0]}` = $arrayInsertExpr";
	}

	#[Override]
	public function visitMultiply(Update\Multiply $stmt): string {
		self::throwIfMultiTable($stmt->path);

		$valueExpr = $this->newValueExpr($stmt->path);
		$argName = $this->addArgument($stmt->amount);
		$newValueExpr = "$valueExpr * :$argName";

		return $this->newAssignExpr($stmt->path, $newValueExpr);
	}

	#[Override]
	public function visitSet(Update\Set $stmt): string {
		self::throwIfMultiTable($stmt->path);

		return $this->newAssignExpr($stmt->path, ':'.$this->addArgument($stmt->value));
	}

	#[Override]
	public function visitReset(Update\Reset $stmt): string {
		self::throwIfMultiTable($stmt->path);

		return $this->newAssignExpr($stmt->path, 'DEFAULT');
	}

	/**
	 * Returns a tuple containing the SQL string and the argument map.
	 * @param non-empty-list<Update> $stmts
	 * @return array{ 0: string, 1: array<non-empty-string,mixed> }
	 */
	public function sqlize(array $stmts): array {
		$this->clearArguments();

		$sql = $stmts
			|> (fn($x) => \array_map(fn($stmt) => $stmt->accept($this), $x))
			|> (fn($x) => \implode(', ', $x));
		return [ $sql, $this->getArguments() ];
	}

	/**
	 * @param non-empty-string $newValueExpr
	 * @return non-empty-string
	 */
	private function newAssignExpr(ValuePath $path, string $newValueExpr): string {
		if (\count($path->innerPath) > 0) {
			$newValueExpr = JsonPath::fromValuePath($path)
				->toSetExpr($path->fieldPath[0], $newValueExpr);
		}

		return "`{$path->fieldPath[0]}` = $newValueExpr";
	}

	private static function throwIfMultiTable(ValuePath $path): void {
		if (\count($path->fieldPath) > 1) {
			throw new \Exception('Multi-table updates are not yet implemented');
		}
	}

}
