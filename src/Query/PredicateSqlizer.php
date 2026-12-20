<?php

namespace Slendium\OcdMariaDb\Query;

use BackedEnum;
use DateTimeInterface;
use Override;

use Slendium\Ocd\Query\Predicate;
use Slendium\Ocd\Query\PredicateVisitor;
use Slendium\Ocd\Query\SymmetricalBinaryOperator;
use Slendium\Ocd\Query\ValuePath;

/**
 * @internal
 * @implements PredicateVisitor<string>
 * @phpstan-type EqualityType ValuePath|DateTimeInterface|BackedEnum|string|float|int|bool|null
 * @phpstan-type CompareType ValuePath|DateTimeInterface|float|int
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class PredicateSqlizer extends Sqlizer implements PredicateVisitor {

	const ARGUMENT_PREFIX = 'p';

	public function __construct(

		/** @var non-empty-string */
		private string $tableName,

	) {
		parent::__construct(self::ARGUMENT_PREFIX);
	}

	#[Override]
	public function visitAnd(Predicate\And_ $expr): string {
		$out = '';
		foreach ($expr->inputs as $i => $input) {
			if ($i !== 0) {
				$out .= ' AND ';
			}
			$out .= $input->accept($this);
		}
		return "($out)";
	}

	#[Override]
	public function visitOr(Predicate\Or_ $expr): string {
		$out = '';
		foreach ($expr->inputs as $i => $input) {
			if ($i !== 0) {
				$out .= ' OR ';
			}
			$out .= $input->accept($this);
		}
		return "($out)";
	}

	#[Override]
	public function visitExists(Predicate\Exists $expr): string {
		if (\count($expr->path->fieldPath) > 1) {
			throw new \Exception('Subqueries are not yet implemented');
		}

		if (\count($expr->path->innerPath) > 0) {
			return JsonPath::fromValuePath($expr->path)->toExistsExpr($expr->path->fieldPath[0]);
		}

		$infoSchemaQuery = $this->selectColumnSql($expr->path->fieldPath[0]);
		return "EXISTS($infoSchemaQuery)";
	}

	#[Override]
	public function visitNotExists(Predicate\NotExists $expr): string {
		if (\count($expr->path->fieldPath) > 1) {
			throw new \Exception('Subqueries are not yet implemented');
		}

		if (\count($expr->path->innerPath) > 0) {
			return '!'.JsonPath::fromValuePath($expr->path)->toExistsExpr($expr->path->fieldPath[0]);
		}

		$infoSchemaQuery = $this->selectColumnSql($expr->path->fieldPath[0]);
		return "NOT EXISTS($infoSchemaQuery)";
	}

	#[Override]
	public function visitEqual(Predicate\Equal $expr): string {
		if ($expr->lhs === null) {
			return $this->newExpr($expr->rhs, self::inJsonContext($expr->rhs)).' IS NULL';
		} else if ($expr->rhs === null) {
			return $this->newExpr($expr->lhs, self::inJsonContext($expr->lhs)).' IS NULL';
		}
		return $this->binaryOperator($expr, '=');
	}

	#[Override]
	public function visitNotEqual(Predicate\NotEqual $expr): string {
		if ($expr->lhs === null) {
			return $this->newExpr($expr->rhs, self::inJsonContext($expr->rhs)).' IS NOT NULL';
		} else if ($expr->rhs === null) {
			return $this->newExpr($expr->lhs, self::inJsonContext($expr->lhs)).' IS NOT NULL';
		}
		return $this->binaryOperator($expr, '!=');
	}

	#[Override]
	public function visitGreaterThan(Predicate\GreaterThan $expr): string {
		return $this->binaryOperator($expr, '>');
	}

	#[Override]
	public function visitGreaterThanOrEqual(Predicate\GreaterThanOrEqual $expr): string {
		return $this->binaryOperator($expr, '>=');
	}

	#[Override]
	public function visitLessThan(Predicate\LessThan $expr): string {
		return $this->binaryOperator($expr, '<');
	}

	#[Override]
	public function visitLessThanOrEqual(Predicate\LessThanOrEqual $expr): string {
		return $this->binaryOperator($expr, '<=');
	}

	#[Override]
	public function visitMatchAll(Predicate\MatchAll $expr): string {
		$valueExpr = $this->newValueExpr($expr->valueAt);

		if (\count($expr->values) > 1) {
			$listExpr = $this->newListExpr($expr->values, self::inJsonContext($expr->valueAt));
			return "JSON_EQUALS(JSON_NORMALIZE($valueExpr), JSON_ARRAY($listExpr))";
		}

		return $expr->values[0] === null
			? "$valueExpr IS NULL"
			: "$valueExpr = ".$this->newExpr($expr->values[0], self::inJsonContext($expr->valueAt));
	}

	#[Override]
	public function visitMatchSome(Predicate\MatchSome $expr): string {
		$valueExpr = $this->newValueExpr($expr->valueAt);
		$listExpr = $this->newListExpr($expr->values, self::inJsonContext($expr->valueAt));

		return "$valueExpr IN $listExpr";
	}

	#[Override]
	public function visitMatchNone(Predicate\MatchNone $expr): string {
		$valueExpr = $this->newValueExpr($expr->valueAt);
		$listExpr = $this->newListExpr($expr->values, self::inJsonContext($expr->valueAt));

		return "$valueExpr NOT IN $listExpr";
	}

	#[Override]
	public function visitMatchRegex(Predicate\MatchRegex $expr): string {
		$valueExpr = $this->newValueExpr($expr->valueAt);
		$argName = $this->addArgument($expr->regex);

		return "$valueExpr REGEXP :$argName";
	}

	/**
	 * Returns a tuple containing the SQL string and the argument map.
	 * @return array{ 0: string, 1: array<non-empty-string,mixed> }
	 */
	public function sqlize(Predicate $expr): array {
		$this->clearArguments();

		$sql = $expr->accept($this);
		return [ $sql, $this->getArguments() ];
	}

	private function selectColumnSql(string $columnName): string {
		return 'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS'
			.' WHERE TABLE_SCHEMA = SCHEMA()'
			.' AND TABLE_NAME = :'.$this->addArgument($this->tableName)
			.' AND COLUMN_NAME = :'.$this->addArgument($columnName);
	}

	/** @param SymmetricalBinaryOperator<EqualityType>|SymmetricalBinaryOperator<CompareType> $expr */
	private function binaryOperator(SymmetricalBinaryOperator $expr, string $operator): string {
		$inJson = self::inJsonContext($expr->lhs, $expr->rhs);
		$lhsExpr = $this->newExpr($expr->lhs, $inJson);
		$rhsExpr = $this->newExpr($expr->rhs, $inJson);

		return "$lhsExpr $operator $rhsExpr";
	}

}
