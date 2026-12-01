<?php

namespace App\Console\Crud;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * What `make:crud` generates: a model with its fields, and whether it is edited
 * in a sheet or on its own pages.
 */
class CrudResource
{
    /**
     * Words that cannot be variables in PHP or TypeScript, or that the generated code uses itself.
     */
    private const RESERVED_VARIABLES = [
        'abstract', 'action', 'and', 'arguments', 'array', 'as', 'async', 'await', 'break', 'callable', 'case',
        'catch', 'children', 'class', 'clone', 'column', 'columns', 'const', 'continue', 'create', 'debugger',
        'declare', 'default', 'delete', 'deleting', 'do', 'echo', 'edit', 'editing', 'else', 'elseif', 'empty',
        'enddeclare', 'endfor', 'endforeach', 'endif', 'endswitch', 'endwhile', 'enum', 'errors', 'eval', 'exit',
        'export', 'extends', 'false', 'filters', 'final', 'finally', 'fn', 'for', 'foreach', 'function', 'global',
        'goto', 'if', 'implements', 'import', 'in', 'include', 'index', 'instanceof', 'insteadof', 'interface',
        'isset', 'key', 'let', 'list', 'match', 'namespace', 'new', 'null', 'open', 'or', 'package', 'page',
        'print', 'private', 'processing', 'protected', 'public', 'queries', 'query', 'readonly', 'ref', 'request',
        'require', 'return', 'row', 'search', 'static', 'super', 'switch', 'this', 'throw', 'trait', 'true', 'try',
        'typeof', 'unset', 'use', 'var', 'void', 'while', 'with', 'xor', 'yield',
    ];

    /**
     * Model names that would clash with a class, type or component the generated code imports,
     * or with a part of the starter kit.
     */
    private const RESERVED_MODELS = [
        'Admin', 'App', 'Arr', 'Array', 'Assert', 'Auth', 'Badge', 'Blueprint', 'Boolean', 'Builder', 'Button',
        'Carbon', 'CarbonImmutable', 'Checkbox', 'ComponentProps', 'Controller', 'Dashboard', 'DataTable', 'Date',
        'Dialog', 'Error', 'Factory', 'Fillable', 'Form', 'FormRequest', 'Function', 'HasFactory', 'Head',
        'Heading', 'Inertia', 'Input', 'InputError', 'Label', 'Link', 'Map', 'Migration', 'Model', 'Number',
        'Object', 'Omit', 'Paginated', 'Parent', 'Partial', 'Pencil', 'Permission', 'Pick', 'Plus', 'Promise',
        'Props', 'Record', 'Request', 'Response', 'Role', 'Route', 'Schema', 'Self', 'Set', 'Setting', 'Sheet',
        'Spinner', 'String', 'Symbol', 'Textarea', 'User',
    ];

    /**
     * Field names the model, the migration or the table already use.
     */
    private const RESERVED_FIELDS = [
        'actions', 'created_at', 'deleted_at', 'exists', 'id', 'incrementing', 'select', 'timestamps', 'updated_at',
    ];

    /**
     * @param  non-empty-list<CrudField>  $fields
     * @param  'sheet'|'page'  $form
     */
    private function __construct(
        public readonly string $model,
        public readonly array $fields,
        public readonly string $form,
    ) {}

    /**
     * @param  'sheet'|'page'  $form
     *
     * @throws InvalidArgumentException
     */
    public static function make(string $name, string $fields, string $form): self
    {
        return new self(self::modelName($name), self::parseFields($fields), $form);
    }

    /**
     * Get the model name from what was typed, such as "purchase-order".
     *
     * @throws InvalidArgumentException
     */
    public static function modelName(string $name): string
    {
        $name = trim($name);

        if (! preg_match('/^[A-Za-z][A-Za-z0-9 _-]{0,39}\z/', $name)) {
            throw new InvalidArgumentException('The name must be a singular model name of up to 40 letters and numbers, such as "PurchaseOrder".');
        }

        $model = Str::studly($name);
        $variables = [Str::camel($model), Str::camel(Str::pluralStudly($model))];

        if (in_array($model, self::RESERVED_MODELS, true) || array_intersect(array_map(strtolower(...), $variables), self::RESERVED_VARIABLES) !== []) {
            throw new InvalidArgumentException("The name \"{$model}\" is reserved. Choose another one.");
        }

        return $model;
    }

    /**
     * Read fields written as "name:type", separated by commas. The type is
     * "string" when left out, and a trailing "?" makes the field optional.
     *
     * @return non-empty-list<CrudField>
     *
     * @throws InvalidArgumentException
     */
    public static function parseFields(string $definition): array
    {
        $fields = [];

        foreach (array_filter(array_map(trim(...), explode(',', $definition))) as $part) {
            $nullable = str_ends_with($part, '?');
            [$name, $typeName] = array_pad(explode(':', rtrim($part, '?'), 2), 2, 'string');
            $type = CrudFieldType::tryFrom($typeName);

            if (! preg_match('/^[a-z][a-z0-9]*(_[a-z0-9]+)*\z/', $name) || strlen($name) > 60) {
                throw new InvalidArgumentException("The field name \"{$name}\" must be in snake_case.");
            }

            if (in_array($name, self::RESERVED_FIELDS, true)) {
                throw new InvalidArgumentException("The field name \"{$name}\" is reserved.");
            }

            if (isset($fields[$name])) {
                throw new InvalidArgumentException("The field \"{$name}\" is listed twice.");
            }

            if ($type === null) {
                $types = implode(', ', array_column(CrudFieldType::cases(), 'value'));

                throw new InvalidArgumentException("The field \"{$name}\" has an unknown type. Use one of: {$types}.");
            }

            if ($nullable && $type === CrudFieldType::Boolean) {
                throw new InvalidArgumentException("The boolean field \"{$name}\" cannot be optional, since an unticked checkbox means no.");
            }

            $fields[$name] = new CrudField($name, $type, $nullable);
        }

        if ($fields === []) {
            throw new InvalidArgumentException('Give at least one field, such as "name:string".');
        }

        return array_values($fields);
    }

    public function usesSheet(): bool
    {
        return $this->form === 'sheet';
    }

    public function pluralModel(): string
    {
        return Str::pluralStudly($this->model);
    }

    public function variable(): string
    {
        return Str::camel($this->model);
    }

    public function pluralVariable(): string
    {
        return Str::camel($this->pluralModel());
    }

    /**
     * The URL, route name prefix, page directory and routes file of the resource.
     */
    public function slug(): string
    {
        return Str::kebab($this->pluralModel());
    }

    /**
     * The name of the resource's components and type file.
     */
    public function componentSlug(): string
    {
        return Str::kebab($this->model);
    }

    public function table(): string
    {
        return Str::snake($this->pluralModel());
    }

    public function permission(): string
    {
        return "manage-{$this->slug()}";
    }

    public function permissionCase(): string
    {
        return "Manage{$this->pluralModel()}";
    }

    public function permissionKey(): string
    {
        return lcfirst($this->permissionCase());
    }

    /**
     * Get the resource name as written in a sentence.
     */
    public function singularName(): string
    {
        return str_replace('-', ' ', $this->componentSlug());
    }

    public function pluralName(): string
    {
        return str_replace('-', ' ', $this->slug());
    }
}
