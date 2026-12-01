<?php

namespace App\Console\Crud;

use App\Console\Commands\GeneratePermissionTypes;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Work out every file of a resource from the stubs in `stubs/crud`, without
 * writing any of them, so that nothing is left half done when something is in
 * the way.
 *
 * In a stub, `{{ key }}` is replaced with a value, and the lines between
 * `#if flag` and `#endif` are kept only when the flag is set. Blocks cannot be
 * nested.
 */
class CrudGenerator
{
    private const PERMISSION_ENUM = 'app/Enums/Permission.php';

    private const WEB_ROUTES = 'routes/web.php';

    private const NAV_ITEMS = 'resources/js/lib/resource-nav-items.ts';

    private const TYPES_INDEX = 'resources/js/types/index.ts';

    private const PERMISSION_TYPES = 'resources/js/types/permissions.ts';

    public function __construct(private readonly CrudResource $resource) {}

    /**
     * Get the new files of the resource.
     *
     * @return array<string, string> Contents by path, relative to the project.
     *
     * @throws RuntimeException
     */
    public function newFiles(): array
    {
        $resource = $this->resource;
        $model = $resource->model;
        $slug = $resource->slug();
        $component = $resource->componentSlug();
        $tests = "tests/Feature/{$resource->pluralModel()}";

        $stubs = [
            "app/Models/{$model}.php" => 'model',
            "database/factories/{$model}Factory.php" => 'factory',
            'database/migrations/'.now()->format('Y_m_d_His')."_create_{$resource->table()}_table.php" => 'migration',
            "app/Http/Requests/{$model}IndexRequest.php" => 'index-request',
            "app/Http/Requests/Store{$model}Request.php" => 'store-request',
            "app/Http/Requests/Update{$model}Request.php" => 'update-request',
            "app/Http/Controllers/{$model}Controller.php" => 'controller',
            "routes/{$slug}.php" => 'routes',
            "{$tests}/{$model}IndexTest.php" => 'index-test',
            "{$tests}/{$model}ManagementTest.php" => 'management-test',
            "resources/js/types/{$component}.ts" => 'types',
            "resources/js/pages/{$slug}/index.tsx" => 'index-page',
            "resources/js/components/{$component}-fields.tsx" => 'fields',
            "resources/js/components/delete-{$component}-dialog.tsx" => 'delete-dialog',
        ];

        $stubs += $resource->usesSheet() ? [
            "resources/js/components/create-{$component}-sheet.tsx" => 'create-sheet',
            "resources/js/components/edit-{$component}-sheet.tsx" => 'edit-sheet',
        ] : [
            "resources/js/components/{$component}-form.tsx" => 'form',
            "resources/js/pages/{$slug}/create.tsx" => 'create-page',
            "resources/js/pages/{$slug}/edit.tsx" => 'edit-page',
        ];

        $this->ensureNothingIsInTheWay(array_keys($stubs));

        return array_map($this->render(...), $stubs);
    }

    /**
     * Get the existing files that have to change to register the resource.
     *
     * @return array<string, string> New contents by path, relative to the project.
     *
     * @throws RuntimeException
     */
    public function changedFiles(): array
    {
        $enum = $this->permissionEnum();

        // Read from the new source, since the enum loaded in this process cannot know about the new case.
        preg_match_all('/^    case (\w+) = /m', $enum, $cases);

        return [
            self::PERMISSION_ENUM => $enum,
            self::PERMISSION_TYPES => GeneratePermissionTypes::contents(array_map(lcfirst(...), $cases[1])),
            self::WEB_ROUTES => rtrim($this->read(self::WEB_ROUTES))."\nrequire __DIR__.'/{$this->resource->slug()}.php';\n",
            self::TYPES_INDEX => rtrim($this->read(self::TYPES_INDEX))."\nexport type * from './{$this->resource->componentSlug()}';\n",
            self::NAV_ITEMS => $this->navItems(),
        ];
    }

    /**
     * @param  list<string>  $paths
     *
     * @throws RuntimeException
     */
    private function ensureNothingIsInTheWay(array $paths): void
    {
        $resource = $this->resource;

        foreach ($paths as $path) {
            if (File::exists(base_path($path))) {
                throw new RuntimeException("{$path} already exists.");
            }
        }

        foreach (File::glob(base_path('database/migrations/*.php')) as $migration) {
            if (str_contains(File::get($migration), "Schema::create('{$resource->table()}'")) {
                throw new RuntimeException("A migration already creates the {$resource->table()} table.");
            }
        }

        foreach (File::glob(base_path('resources/js/types/*.ts')) as $types) {
            if (preg_match("/\\b(type|interface) {$resource->model}\\b/", File::get($types))) {
                throw new RuntimeException("A TypeScript type named {$resource->model} already exists.");
            }
        }
    }

    /**
     * Add the permission of the resource as the last case of the enum.
     *
     * @throws RuntimeException
     */
    private function permissionEnum(): string
    {
        $case = $this->resource->permissionCase();
        $permission = $this->resource->permission();
        $name = $this->resource->pluralName();
        $contents = $this->read(self::PERMISSION_ENUM);

        if (preg_match("/\\bcase {$case}\\b|'{$permission}'/", $contents)) {
            throw new RuntimeException("The permission {$permission} already exists.");
        }

        $contents = $this->insert(
            $contents,
            '/\A.*^    case \w+ = \'[^\']*\';\R/ms',
            "    case {$case} = '{$permission}';\n",
        );

        $arms = [
            'label' => "            self::{$case} => __('Manage {$name}'),\n",
            'description' => "            self::{$case} => __('View, create, edit and delete {$name}.'),\n",
        ];

        foreach ($arms as $method => $arm) {
            $contents = $this->insert(
                $contents,
                "/\\A.*?function {$method}\\(\\): string\\s*\\{\\s*return match \\(\\\$this\\) \\{.*?\\R(?=        \\};)/s",
                $arm,
            );
        }

        return $contents;
    }

    /**
     * Add the sidebar link of the resource.
     *
     * @throws RuntimeException
     */
    private function navItems(): string
    {
        $resource = $this->resource;
        $function = "{$resource->pluralVariable()}Index";
        $contents = $this->read(self::NAV_ITEMS);

        if (! preg_match('/\A(.*export const resourceNavItems\b[^=]*=\s*\[)(.*?)\s*\];/s', $contents, $matches)) {
            throw new RuntimeException('Could not find the resourceNavItems array in '.self::NAV_ITEMS.'.');
        }

        $items = rtrim($matches[2], " \n\r\t,");
        $items = $items === '' ? '' : "{$items},";
        $item = "    {\n"
            ."        title: '".ucfirst($resource->pluralName())."',\n"
            ."        href: {$function}(),\n"
            ."        icon: IconFolder,\n"
            ."        can: '{$resource->permissionKey()}',\n"
            .'    },';

        $contents = "{$matches[1]}{$items}\n{$item}\n];".substr($contents, strlen($matches[0]));
        $imports = "import { index as {$function} } from '@/routes/{$resource->slug()}';\n";

        if (! str_contains($contents, 'import { IconFolder }')) {
            $imports = "import { IconFolder } from '@tabler/icons-react';\n{$imports}";
        }

        return $imports.$contents;
    }

    /**
     * Insert text right after the first match of the pattern.
     *
     * @param  non-empty-string  $pattern
     *
     * @throws RuntimeException
     */
    private function insert(string $contents, string $pattern, string $text): string
    {
        if (! preg_match($pattern, $contents, $matches)) {
            throw new RuntimeException('Could not add the permission to '.self::PERMISSION_ENUM.'. Its layout is not the expected one.');
        }

        return substr_replace($contents, $text, strlen($matches[0]), 0);
    }

    /**
     * @throws RuntimeException
     */
    private function read(string $path): string
    {
        if (! File::exists(base_path($path))) {
            throw new RuntimeException("{$path} is missing.");
        }

        return str_replace("\r\n", "\n", File::get(base_path($path)));
    }

    private function render(string $stub): string
    {
        $contents = str_replace("\r\n", "\n", File::get(base_path("stubs/crud/{$stub}.stub")));
        $flags = $this->flags();

        $contents = (string) preg_replace_callback(
            '/^[ \t]*#if (\w+)\n(.*?)^[ \t]*#endif\n/ms',
            fn (array $matches): string => $flags[$matches[1]] ? $matches[2] : '',
            $contents,
        );

        $values = $this->values();

        // A placeholder on its own line holds a block, which takes the line's indentation.
        $contents = (string) preg_replace_callback(
            '/^([ \t]*)\{\{ (\w+) \}\}\n/m',
            fn (array $matches): string => $this->indent($values[$matches[2]], $matches[1]),
            $contents,
        );

        return (string) preg_replace_callback(
            '/\{\{ (\w+) \}\}/',
            fn (array $matches): string => $values[$matches[1]],
            $contents,
        );
    }

    private function indent(string $block, string $indentation): string
    {
        if ($block === '') {
            return '';
        }

        return (string) preg_replace('/^(?=.)/m', $indentation, rtrim($block, "\n"))."\n";
    }

    /**
     * @return array<string, bool>
     */
    private function flags(): array
    {
        $types = array_map(fn (CrudField $field): CrudFieldType => $field->type, $this->resource->fields);

        return [
            'sheet' => $this->resource->usesSheet(),
            'page' => ! $this->resource->usesSheet(),
            'searchable' => $this->searchableFields() !== [],
            'booleans' => in_array(CrudFieldType::Boolean, $types, true),
            'plain' => ! in_array(CrudFieldType::Boolean, $types, true),
            'dates' => in_array(CrudFieldType::Date, $types, true),
            'casts' => array_filter($this->resource->fields, fn (CrudField $field): bool => $field->cast() !== null) !== [],
            'text' => in_array(CrudFieldType::Text, $types, true),
            'input' => array_filter($types, fn (CrudFieldType $type): bool => ! in_array($type, [CrudFieldType::Text, CrudFieldType::Boolean], true)) !== [],
        ];
    }

    /**
     * @return list<CrudField>
     */
    private function searchableFields(): array
    {
        return array_values(array_filter($this->resource->fields, fn (CrudField $field): bool => $field->isSearchable()));
    }

    /**
     * @return list<CrudField>
     */
    private function booleanFields(): array
    {
        return array_values(array_filter($this->resource->fields, fn (CrudField $field): bool => $field->isFilterable()));
    }

    /**
     * Build one block per field.
     *
     * @param  callable(CrudField): string  $block
     * @param  list<CrudField>|null  $fields
     */
    private function each(callable $block, ?array $fields = null, string $separator = "\n"): string
    {
        return implode($separator, array_map($block, $fields ?? $this->resource->fields));
    }

    /**
     * @return array<string, string>
     */
    private function values(): array
    {
        $resource = $this->resource;
        $first = $resource->fields[0];
        // A required text value names a record. Otherwise its number has to do.
        $named = $first->type === CrudFieldType::String && ! $first->nullable;
        $singular = $resource->singularName();
        $searchable = $this->searchableFields();
        $booleans = $this->booleanFields();

        return [
            'model' => $resource->model,
            'pluralModel' => $resource->pluralModel(),
            'variable' => $resource->variable(),
            'pluralVariable' => $resource->pluralVariable(),
            'slug' => $resource->slug(),
            'componentSlug' => $resource->componentSlug(),
            'table' => $resource->table(),
            'permission' => $resource->permission(),
            'permissionKey' => $resource->permissionKey(),
            'singular' => $singular,
            'plural' => $resource->pluralName(),
            'singularTitle' => ucfirst($singular),
            'pluralTitle' => ucfirst($resource->pluralName()),
            'firstField' => $first->name,
            'firstSample' => $first->sampleValue(0),
            'secondSample' => $first->sampleValue(1),

            // Model, migration and factory
            'properties' => $this->each(fn (CrudField $field): string => " * @property {$field->phpType()} \${$field->name}"),
            'fillable' => $this->each(fn (CrudField $field): string => "'{$field->name}'", separator: ', '),
            'casts' => $this->each(
                fn (CrudField $field): string => "'{$field->name}' => '{$field->cast()}',",
                array_values(array_filter($resource->fields, fn (CrudField $field): bool => $field->cast() !== null)),
            ),
            'columns' => $this->each(fn (CrudField $field): string => $field->migrationColumn()),
            'definition' => $this->each(fn (CrudField $field): string => "'{$field->name}' => {$field->fakeValue()},"),

            // Requests and controller
            'rules' => $this->each(fn (CrudField $field): string => "'{$field->name}' => {$field->rules()},"),
            'booleanNames' => $this->each(fn (CrudField $field): string => "'{$field->name}'", $booleans, ', '),
            'sortableColumns' => $this->each(fn (CrudField $field): string => "'{$field->name}'", separator: ', '),
            'filterOptions' => $booleans === [] ? '' : "\nprotected function filterOptions(): array\n{\n    return [\n"
                .$this->each(fn (CrudField $field): string => "        '{$field->name}' => ['yes', 'no'],", $booleans)
                ."\n    ];\n}",
            'searchColumns' => $this->each(fn (CrudField $field): string => "'{$field->name}'", $searchable, ', '),
            'filterVariables' => $this->each(fn (CrudField $field): string => "{$field->filterVariable()} = \$request->selected('{$field->name}');", $booleans),
            // Choosing both values of a yes or no filter is the same as choosing neither.
            'filterConditions' => $this->each(fn (CrudField $field): string => "->when(count({$field->filterVariable()}) === 1, fn (Builder \$query) => \$query->where('{$field->name}', {$field->filterVariable()} === ['yes']))", $booleans),
            'attributes' => $this->each(fn (CrudField $field): string => "'{$field->name}' => {$field->pageValue('$'.$resource->variable())},"),

            // Tests
            'payload' => $this->each(fn (CrudField $field): string => "'{$field->name}' => {$field->sampleValue(1)},"),
            'original' => $this->each(fn (CrudField $field): string => "'{$field->name}' => {$field->sampleValue(0)},"),
            'invalidPayload' => $this->each(fn (CrudField $field): string => "'{$field->name}' => {$field->invalidValue()},"),
            'fieldNames' => $this->each(fn (CrudField $field): string => "'{$field->name}'", separator: ', '),
            'defaultFilters' => $this->each(fn (CrudField $field): string => "'{$field->name}' => []", $booleans, ', '),
            'searchTests' => $searchable === [] ? '' : $this->searchTest($searchable),
            'filterTests' => $this->each($this->filterTest(...), $booleans),

            // Frontend
            'typeProperties' => $this->each(fn (CrudField $field): string => "{$field->name}: {$field->typeScriptType()};"),
            'tableColumns' => $this->each(fn (CrudField $field): string => $this->tableColumn($field, $field === $first)),
            'formFields' => $this->each($this->formField(...), separator: "\n\n"),
            'searchPlaceholder' => 'Search '.$this->each(fn (CrudField $field): string => lcfirst($field->label()), $searchable, ' or ').'...',
            'tableFilters' => $this->each($this->tableFilter(...), $booleans),
            'rowLabel' => $named ? "row.original.{$first->name}" : "`{$singular} #\${row.original.id}`",
            'dialogLabel' => $named ? "{$resource->variable()}.{$first->name}" : "`{$singular} #\${{$resource->variable()}.id}`",
        ];
    }

    /**
     * @param  non-empty-list<CrudField>  $fields
     */
    private function searchTest(array $fields): string
    {
        $model = $this->resource->model;
        $values = fn (int $variant): string => $this->each(
            fn (CrudField $field): string => "'{$field->name}' => {$field->sampleValue($variant)}",
            $fields,
            ', ',
        );

        return <<<PHP

        it('searches regardless of case', function () {
            {$model}::factory()->create([{$values(0)}]);
            {$model}::factory()->create([{$values(1)}]);

            \$this->get(route('{$this->resource->slug()}.index', ['search' => 'ALPH']))
                ->assertInertia(fn (Assert \$page) => \$page
                    ->has('{$this->resource->pluralVariable()}.data', 1)
                    ->where('{$this->resource->pluralVariable()}.data.0.{$fields[0]->name}', 'Alpha'));
        });
        PHP;
    }

    private function filterTest(CrudField $field): string
    {
        $model = $this->resource->model;

        return <<<PHP

        it('filters by {$field->name}', function (string \$value, bool \$expected) {
            {$model}::factory()->create(['{$field->name}' => true]);
            {$model}::factory()->create(['{$field->name}' => false]);

            \$this->get(route('{$this->resource->slug()}.index', ['filters' => ['{$field->name}' => [\$value]]]))
                ->assertInertia(fn (Assert \$page) => \$page
                    ->has('{$this->resource->pluralVariable()}.data', 1)
                    ->where('{$this->resource->pluralVariable()}.data.0.{$field->name}', \$expected));
        })->with([
            'yes' => ['yes', true],
            'no' => ['no', false],
        ]);
        PHP;
    }

    private function tableColumn(CrudField $field, bool $isFirst): string
    {
        $value = "row.original.{$field->name}";
        $lines = [
            "column.accessor('{$field->name}', {",
            '    header: ({ column }) => (',
            "        <DataTableColumnHeader column={column} title=\"{$field->label()}\" />",
            '    ),',
        ];

        if ($field->type === CrudFieldType::Boolean) {
            array_push(
                $lines,
                '    cell: ({ row }) => (',
                "        <Badge variant={{$value} ? 'default' : 'secondary'}>",
                "            {{$value} ? i18n.t('Yes') : i18n.t('No')}",
                '        </Badge>',
                '    ),',
            );
        } elseif ($field->type === CrudFieldType::Text) {
            array_push(
                $lines,
                '    cell: ({ row }) => (',
                '        <span className="block max-w-xs truncate">',
                '            {'.$value.($field->nullable ? " ?? '-'" : '').'}',
                '        </span>',
                '    ),',
            );
        } elseif ($field->nullable) {
            $lines[] = "    cell: ({ row }) => {$value} ?? '-',";
        }

        $lines[] = '    enableSorting: true,';
        $lines[] = $isFirst ? '    enableHiding: false,' : "    meta: { title: '{$field->label()}' },";
        $lines[] = '}),';

        return implode("\n", $lines);
    }

    private function tableFilter(CrudField $field): string
    {
        return implode("\n", [
            '{',
            "    key: '{$field->name}',",
            "    title: '{$field->label()}',",
            '    options: [',
            "        { value: 'yes', label: 'Yes' },",
            "        { value: 'no', label: 'No' },",
            '    ],',
            '},',
        ]);
    }

    private function formField(CrudField $field): string
    {
        $name = $field->name;
        $value = "{$this->resource->variable()}?.{$name}";

        if ($field->type === CrudFieldType::Boolean) {
            return implode("\n", [
                '<div className="grid gap-2">',
                '    <div className="flex items-center gap-3">',
                '        <Checkbox',
                "            id=\"{$name}\"",
                "            name=\"{$name}\"",
                '            value="1"',
                "            defaultChecked={{$value}}",
                '        />',
                "        <Label htmlFor=\"{$name}\">{t('{$field->label()}')}</Label>",
                '    </div>',
                "    <InputError message={errors.{$name}} />",
                '</div>',
            ]);
        }

        $attributes = [
            "id=\"{$name}\"",
            ...match ($field->type) {
                CrudFieldType::String => ['maxLength={255}', 'autoComplete="off"'],
                CrudFieldType::Text => ['maxLength={10000}'],
                CrudFieldType::Integer => ['type="number"', 'step="1"'],
                CrudFieldType::Decimal => ['type="number"', 'step="0.01"'],
                CrudFieldType::Date => ['type="date"'],
            },
            "name=\"{$name}\"",
            ...($field->nullable ? [] : ['required']),
            'defaultValue={'.$value.($field->nullable ? ' ?? undefined' : '').'}',
        ];

        return implode("\n", [
            '<div className="grid gap-2">',
            "    <Label htmlFor=\"{$name}\">{t('{$field->label()}')}</Label>",
            '    <'.($field->type === CrudFieldType::Text ? 'Textarea' : 'Input'),
            ...array_map(fn (string $attribute): string => "        {$attribute}", $attributes),
            '    />',
            "    <InputError message={errors.{$name}} />",
            '</div>',
        ]);
    }
}
