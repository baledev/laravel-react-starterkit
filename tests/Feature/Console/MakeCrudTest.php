<?php

use App\Console\Commands\GeneratePermissionTypes;
use App\Enums\Permission;
use Illuminate\Process\Factory;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * The command writes project files, so it runs against a temporary project
 * directory. The files it changes are minimal copies, so that these tests keep
 * passing in a project that has already generated resources.
 */
beforeEach(function () {
    Process::fake();

    $this->originalBasePath = base_path();
    $this->projectPath = sys_get_temp_dir().'/crud-'.bin2hex(random_bytes(6));

    File::copyDirectory(base_path('stubs/crud'), "{$this->projectPath}/stubs/crud");
    File::ensureDirectoryExists("{$this->projectPath}/app/Enums");
    File::copy(app_path('Enums/Permission.php'), "{$this->projectPath}/app/Enums/Permission.php");

    $files = [
        'routes/web.php' => "<?php\n\nrequire __DIR__.'/admin.php';\n",
        'resources/js/types/index.ts' => "export type * from './auth';\n",
        'resources/js/types/auth.ts' => "export type Passport = { id: number };\n",
        'resources/js/lib/resource-nav-items.ts' => "import type { Can, NavItem } from '@/types';\n\nexport const resourceNavItems: (NavItem & { can: keyof Can })[] = [];\n",
        'database/migrations/0001_01_01_000000_create_shipments_table.php' => "<?php\n\nSchema::create('shipments', fn () => null);\n",
    ];

    foreach ($files as $path => $contents) {
        File::ensureDirectoryExists(dirname("{$this->projectPath}/{$path}"));
        File::put("{$this->projectPath}/{$path}", $contents);
    }

    app()->setBasePath($this->projectPath);
});

afterEach(function () {
    app()->setBasePath($this->originalBasePath);
    File::deleteDirectory($this->projectPath);
});

/**
 * Get every file of the temporary project with its contents.
 *
 * @return array<string, string>
 */
function projectFiles(): array
{
    return collect(File::allFiles(base_path()))
        ->mapWithKeys(fn (SplFileInfo $file): array => [
            str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()) + 1)) => File::get($file->getPathname()),
        ])
        ->sortKeys()
        ->all();
}

/**
 * Get the files the command created, leaving out the stubs and the files that were already there.
 *
 * @param  array<string, string>  $before
 * @return array<string, string>
 */
function createdSince(array $before): array
{
    return array_diff_key(projectFiles(), $before);
}

it('creates a resource edited in a sheet', function () {
    $before = projectFiles();

    $this->artisan('make:crud', ['name' => 'PurchaseOrder', '--fields' => 'number,total:decimal?', '--form' => 'sheet', '--no-interaction' => true])
        ->assertSuccessful();

    $created = array_keys(createdSince($before));
    $migrations = preg_grep('#^database/migrations/\d{4}_\d{2}_\d{2}_\d{6}_create_purchase_orders_table\.php$#', $created);

    expect($migrations)->toHaveCount(1)
        ->and(array_values(array_diff($created, $migrations)))->toBe([
            'app/Http/Controllers/PurchaseOrderController.php',
            'app/Http/Requests/PurchaseOrderIndexRequest.php',
            'app/Http/Requests/StorePurchaseOrderRequest.php',
            'app/Http/Requests/UpdatePurchaseOrderRequest.php',
            'app/Models/PurchaseOrder.php',
            'database/factories/PurchaseOrderFactory.php',
            'resources/js/components/create-purchase-order-sheet.tsx',
            'resources/js/components/delete-purchase-order-dialog.tsx',
            'resources/js/components/edit-purchase-order-sheet.tsx',
            'resources/js/components/purchase-order-fields.tsx',
            'resources/js/pages/purchase-orders/index.tsx',
            'resources/js/types/permissions.ts',
            'resources/js/types/purchase-order.ts',
            'routes/purchase-orders.php',
            'tests/Feature/PurchaseOrders/PurchaseOrderIndexTest.php',
            'tests/Feature/PurchaseOrders/PurchaseOrderManagementTest.php',
        ])
        ->and(File::get(base_path(head($migrations))))
        ->toContain("\$table->string('number');", "\$table->decimal('total', 10, 2)->nullable();")
        ->and(File::get(base_path('routes/purchase-orders.php')))
        ->toContain("'can:manage-purchase-orders'")
        ->not->toContain('purchase-orders.create');
});

it('creates a resource with dedicated pages', function () {
    $this->artisan('make:crud', ['name' => 'purchase-order', '--form' => 'page', '--no-interaction' => true])
        ->assertSuccessful();

    expect(base_path('resources/js/pages/purchase-orders/create.tsx'))->toBeFile()
        ->and(base_path('resources/js/pages/purchase-orders/edit.tsx'))->toBeFile()
        ->and(base_path('resources/js/components/purchase-order-form.tsx'))->toBeFile()
        ->and(base_path('resources/js/components/create-purchase-order-sheet.tsx'))->not->toBeFile()
        ->and(File::get(base_path('routes/purchase-orders.php')))->toContain('purchase-orders.create', 'purchase-orders.edit');
});

it('fills in every part of the stubs with valid PHP', function (string $fields, string $form) {
    $before = projectFiles();

    $this->artisan('make:crud', ['name' => 'Product', '--fields' => $fields, '--form' => $form, '--no-interaction' => true])
        ->assertSuccessful();

    foreach (createdSince($before) as $path => $contents) {
        expect($contents)->not->toMatch('/\{\{ \w+ \}\}|^\s*#(if|endif)\b/m', $path);

        if (str_ends_with($path, '.php')) {
            // Throws a ParseError when the code is not valid.
            expect(token_get_all($contents, TOKEN_PARSE))->not->toBeEmpty();
        }
    }
})->with([
    'every type' => 'name:string,notes:text?,quantity:integer,price:decimal?,is_active:boolean,released_on:date?',
    'nothing to search or filter' => 'quantity:integer',
    'only a checkbox' => 'is_active:boolean',
])->with(['sheet', 'page']);

it('registers the permission and the links of each resource', function () {
    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])->assertSuccessful();
    $this->artisan('make:crud', ['name' => 'Category', '--no-interaction' => true])->assertSuccessful();

    $enum = File::get(base_path('app/Enums/Permission.php'));

    expect(token_get_all($enum, TOKEN_PARSE))->not->toBeEmpty()
        ->and($enum)->toContain(
            "case ManageProducts = 'manage-products';\n    case ManageCategories = 'manage-categories';\n",
            "self::ManageCategories => __('Manage categories'),",
            "self::ManageCategories => __('View, create, edit and delete categories.'),",
        )
        ->and(File::get(base_path('resources/js/types/permissions.ts')))->toContain('manageProducts: boolean;', 'manageCategories: boolean;')
        ->and(File::get(base_path('routes/web.php')))->toEndWith("require __DIR__.'/products.php';\nrequire __DIR__.'/categories.php';\n")
        ->and(File::get(base_path('resources/js/types/index.ts')))->toContain("export type * from './product';", "export type * from './category';")
        ->and(File::get(base_path('resources/js/lib/resource-nav-items.ts')))
        ->toContain("from '@/routes/products';", "from '@/routes/categories';", "can: 'manageProducts',\n    },\n    {\n        title: 'Categories',")
        ->and(substr_count(File::get(base_path('resources/js/lib/resource-nav-items.ts')), 'import { IconFolder }'))->toBe(1);
});

it('writes permission types that match what permissions:types generates', function () {
    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])->assertSuccessful();

    $keys = array_map(fn (Permission $permission): string => $permission->key(), Permission::cases());

    expect(File::get(base_path('resources/js/types/permissions.ts')))
        ->toBe(GeneratePermissionTypes::contents([...$keys, 'manageProducts']));
});

it('formats the files and generates the route functions', function () {
    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])->assertSuccessful();

    Process::assertRan(fn (PendingProcess $process): bool => str_contains($process->command, 'vendor/bin/pint') && str_contains($process->command, 'app/Models/Product.php'));
    Process::assertRan(fn (PendingProcess $process): bool => str_contains($process->command, 'artisan wayfinder:generate --with-form'));
    Process::assertRan(fn (PendingProcess $process): bool => str_starts_with($process->command, 'pnpm exec vp check --fix')
        && str_contains($process->command, 'resources/js/pages/products/index.tsx')
        && ! str_contains($process->command, 'permissions.ts'));
});

it('says which command to run when formatting fails', function () {
    // The handlers of the earlier fake would answer first.
    Process::swap(new Factory);
    Process::fake(['pnpm *' => Process::result(exitCode: 1), '*' => Process::result()]);

    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])
        ->expectsOutputToContain('run it yourself')
        ->assertSuccessful();
});

it('asks for the fields and the kind of form', function () {
    $this->artisan('make:crud', ['name' => 'Product'])
        ->expectsQuestion('Fields, such as "name:string,price:decimal,notes:text?"', 'title,price:decimal')
        ->expectsChoice('Create and edit in a sheet, or on dedicated pages?', 'page', ['sheet', 'page'])
        ->assertSuccessful();

    expect(base_path('resources/js/pages/products/create.tsx'))->toBeFile()
        ->and(File::get(base_path('app/Models/Product.php')))->toContain("#[Fillable(['title', 'price'])]");
});

it('chooses the kind of form by the number of fields', function (string $fields, bool $hasPages) {
    $this->artisan('make:crud', ['name' => 'Product', '--fields' => $fields, '--no-interaction' => true])
        ->assertSuccessful();

    expect(File::exists(base_path('resources/js/pages/products/create.tsx')))->toBe($hasPages);
})->with([
    'a few' => ['a,b,c,d,e', false],
    'many' => ['a,b,c,d,e,f', true],
]);

it('writes nothing when the input is unusable', function (array $arguments, string $message) {
    $before = projectFiles();

    $this->artisan('make:crud', [...['name' => 'Product', '--no-interaction' => true], ...$arguments])
        ->expectsOutputToContain($message)
        ->assertFailed();

    expect(projectFiles())->toBe($before);
    Process::assertNothingRan();
})->with([
    'a path as the name' => [['name' => 'Admin/Product'], 'singular model name'],
    'a model of the starter kit' => [['name' => 'User'], 'reserved'],
    'a keyword as the name' => [['name' => 'Class'], 'reserved'],
    'an existing type' => [['name' => 'Passport'], 'type named Passport already exists'],
    'an existing table' => [['name' => 'Shipment'], 'already creates the shipments table'],
    'a field name in camel case' => [['--fields' => 'unitPrice'], 'snake_case'],
    'a reserved field' => [['--fields' => 'id:integer'], 'is reserved'],
    'a field listed twice' => [['--fields' => 'name,name:text'], 'listed twice'],
    'an unknown type' => [['--fields' => 'price:money'], 'unknown type'],
    'an optional checkbox' => [['--fields' => 'is_active:boolean?'], 'cannot be optional'],
    'no fields' => [['--fields' => ' , '], 'at least one field'],
    'an unknown form' => [['--form' => 'modal'], 'must be "sheet" or "page"'],
]);

it('does not overwrite a resource that already exists', function () {
    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])->assertSuccessful();
    $before = projectFiles();

    $this->artisan('make:crud', ['name' => 'Product', '--form' => 'page', '--no-interaction' => true])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    expect(projectFiles())->toBe($before);
});

it('writes nothing when a file to change is not laid out as expected', function () {
    File::put(base_path('resources/js/lib/resource-nav-items.ts'), "export const links = [];\n");
    $before = projectFiles();

    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])
        ->expectsOutputToContain('Could not find the resourceNavItems array')
        ->assertFailed();

    expect(projectFiles())->toBe($before);
});

it('refuses to run in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->artisan('make:crud', ['name' => 'Product', '--no-interaction' => true])->assertFailed();

    expect(base_path('app/Models/Product.php'))->not->toBeFile();
});
