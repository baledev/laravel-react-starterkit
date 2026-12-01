<?php

namespace App\Console\Crud;

use Illuminate\Support\Str;

/**
 * A field of a generated resource, and the code each layer needs for it.
 */
class CrudField
{
    public function __construct(
        public readonly string $name,
        public readonly CrudFieldType $type,
        public readonly bool $nullable = false,
    ) {}

    /**
     * Get the field name as the people using the application read it.
     */
    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->name));
    }

    public function isSearchable(): bool
    {
        return in_array($this->type, [CrudFieldType::String, CrudFieldType::Text], true);
    }

    public function isFilterable(): bool
    {
        return $this->type === CrudFieldType::Boolean;
    }

    /**
     * Get the variable that holds the selected values of the field's filter.
     */
    public function filterVariable(): string
    {
        return '$selected'.Str::studly($this->name);
    }

    public function migrationColumn(): string
    {
        $column = match ($this->type) {
            CrudFieldType::String => "string('{$this->name}')",
            CrudFieldType::Text => "text('{$this->name}')",
            CrudFieldType::Integer => "integer('{$this->name}')",
            CrudFieldType::Decimal => "decimal('{$this->name}', 10, 2)",
            CrudFieldType::Boolean => "boolean('{$this->name}')->default(false)",
            CrudFieldType::Date => "date('{$this->name}')",
        };

        return '$table->'.$column.($this->nullable ? '->nullable()' : '').';';
    }

    /**
     * Get the type of the model attribute.
     */
    public function phpType(): string
    {
        $type = match ($this->type) {
            CrudFieldType::String, CrudFieldType::Text, CrudFieldType::Decimal => 'string',
            CrudFieldType::Integer => 'int',
            CrudFieldType::Boolean => 'bool',
            CrudFieldType::Date => 'CarbonImmutable',
        };

        return $this->nullable ? "{$type}|null" : $type;
    }

    public function cast(): ?string
    {
        return match ($this->type) {
            CrudFieldType::Integer => 'integer',
            CrudFieldType::Decimal => 'decimal:2',
            CrudFieldType::Boolean => 'boolean',
            CrudFieldType::Date => 'date',
            default => null,
        };
    }

    public function fakeValue(): string
    {
        return match ($this->type) {
            CrudFieldType::String => 'fake()->words(3, true)',
            CrudFieldType::Text => 'fake()->paragraph()',
            CrudFieldType::Integer => 'fake()->numberBetween(0, 1000)',
            CrudFieldType::Decimal => 'fake()->randomFloat(2, 0, 1000)',
            CrudFieldType::Boolean => 'fake()->boolean()',
            CrudFieldType::Date => 'fake()->date()',
        };
    }

    /**
     * Get the validation rules, as PHP code.
     */
    public function rules(): string
    {
        $presence = $this->nullable ? 'nullable' : 'required';

        $rules = match ($this->type) {
            CrudFieldType::String => ['string', 'max:255'],
            CrudFieldType::Text => ['string', 'max:10000'],
            CrudFieldType::Integer => ['integer', 'between:-2147483648,2147483647'],
            CrudFieldType::Decimal => ['numeric', 'decimal:0,2', 'between:-99999999.99,99999999.99'],
            CrudFieldType::Boolean => ['boolean'],
            CrudFieldType::Date => ['date_format:Y-m-d'],
        };

        return '['.implode(', ', array_map(fn (string $rule): string => "'{$rule}'", [$presence, ...$rules])).']';
    }

    /**
     * Get the value sent to the page, read from the given model variable.
     */
    public function pageValue(string $variable): string
    {
        $value = "{$variable}->{$this->name}";

        return $this->type === CrudFieldType::Date
            ? $value.($this->nullable ? '?->' : '->').'toDateString()'
            : $value;
    }

    public function typeScriptType(): string
    {
        $type = match ($this->type) {
            CrudFieldType::Integer => 'number',
            CrudFieldType::Boolean => 'boolean',
            default => 'string',
        };

        return $this->nullable ? "{$type} | null" : $type;
    }

    /**
     * Get a value that is valid for the field, as PHP code. The two variants
     * differ, and the first one sorts before the second.
     */
    public function sampleValue(int $variant): string
    {
        $values = match ($this->type) {
            CrudFieldType::String, CrudFieldType::Text => ["'Alpha'", "'Bravo'"],
            CrudFieldType::Integer => ['1', '2'],
            CrudFieldType::Decimal => ["'1.50'", "'2.50'"],
            CrudFieldType::Boolean => ['false', 'true'],
            CrudFieldType::Date => ["'2026-01-15'", "'2026-02-15'"],
        };

        return $values[$variant];
    }

    /**
     * Get a value that fails validation, as PHP code.
     */
    public function invalidValue(): string
    {
        return $this->isSearchable() ? "['not text']" : "'invalid'";
    }
}
