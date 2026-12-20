<?php

namespace Slendium\OcdMariaDb\Database;

use Override;

use Slendium\Ocd\Entity;
use Slendium\Ocd\Schema;
use Slendium\Ocd\Schema\Field;
use Slendium\Ocd\Schema\Type;
use Slendium\Ocd\Schema\TypeInfo;

use Slendium\OcdMariaDb\Common\Diff;
use Slendium\OcdMariaDb\Common\LiteralSqlizer;
use Slendium\OcdMariaDb\InfoSchema;

/**
 * @internal
 * @author C. Fahner
 * @copyright Slendium 2026
 */
final class ColumnDefinition implements Diff\Identifiable {

	#[Override]
	public string $identity {
		get => $this->name;
	}

	private string $sqlType {
		get => $this->isJson
			? 'JSON'
			: $this->type->toSql();
	}

	public static function fromInfoSchema(InfoSchema\Column $column, bool $isJson): self {
		return new self(
			name: $column->COLUMN_NAME,
			type: DataTypeFactory::createFromInfoSchema($column),
			isNullable: $column->isNullable,
			defaultValue: $column->COLUMN_DEFAULT,
			isAutoIncrement: $column->isAutoIncrement,
			isJson: $isJson,
		);
	}

	/** @return list<self> */
	public static function createListFromSchema(Schema $schema): array {
		return \array_values(\array_map(self::fromField(...), $schema->fields));
	}

	public static function fromField(Field $field): self {
		$storageClass = $field->type->storageClass;

		return new self(
			name: $field->name,
			type: DataTypeFactory::createFromSchemaType($field->type),
			isNullable: $field->isNullable,
			defaultValue: $field->defaultValue,
			isAutoIncrement: $storageClass === Entity\SequentialValue::class,
			isJson: $storageClass === Type\StorageClass::List || $storageClass === Type\StorageClass::Dictionary,
		);
	}

	public function __construct(

		/** @var non-empty-string */
		public readonly string $name,

		public readonly DataType $type,

		public readonly bool $isNullable = false,

		public readonly mixed $defaultValue = null,

		public readonly bool $isAutoIncrement = false,

		public readonly bool $isJson = false,

	) { }

	/** @return non-empty-string */
	public function toModifySql(): string {
		return 'MODIFY '.$this->toCreateSql();
	}

	/** @return non-empty-string */
	public function toCreateSql(): string {
		$out = "`{$this->name}` {$this->sqlType}";

		$out .= $this->isNullable
			? ' NULL'
			: ' NOT NULL';

		if (\is_scalar($this->defaultValue)) {
			$out .= ' DEFAULT '.LiteralSqlizer::formatValue($this->defaultValue);
		} else if ($this->type instanceof DataType\Uuid) {
			$out .= ' DEFAULT UUID()';
		}

		if ($this->isAutoIncrement) {
			$out .= ' AUTO_INCREMENT';
		}

		if ($this->isJson) {
			$out .= " CHECK (JSON_VALID(`{$this->name}`))";
		}

		return $out;
	}

}
