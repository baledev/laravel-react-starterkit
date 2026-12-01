<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create(['name' => 'Admin', 'email' => 'admin@office.test'])->assignRole('admin');
});

/**
 * Read the rows of a downloaded spreadsheet, headings included.
 *
 * @return list<list<string>>
 */
function exportedRows(TestResponse $response): array
{
    $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
    file_put_contents($path, $response->streamedContent());

    $reader = new Reader;
    $reader->open($path);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_map(strval(...), $row->toArray());
        }
    }

    $reader->close();
    unlink($path);

    return $rows;
}

it('exports the users of the table as an Excel file', function () {
    User::factory()->create(['name' => 'Budi', 'email' => 'budi@farm.test'])->assignRole('staff');

    $response = $this->actingAs($this->admin)->get(route('admin.users.export'))
        ->assertOk()
        ->assertDownload('users-'.now()->format('Y-m-d').'.xlsx');

    expect(exportedRows($response))->toBe([
        ['Name', 'Email address', 'Role', 'Status'],
        ['Admin', 'admin@office.test', 'admin', 'Active'],
        ['Budi', 'budi@farm.test', 'staff', 'Active'],
    ]);
});

it('exports only what the search, filters and sorting select, whatever the page', function () {
    User::factory()->create(['name' => 'Budi', 'email' => 'budi@farm.test'])->assignRole('staff');
    User::factory()->create(['name' => 'Budiman', 'email' => 'budiman@farm.test'])->assignRole('staff');
    User::factory()->create(['name' => 'Citra', 'email' => 'citra@farm.test'])->assignRole('staff');

    $response = $this->actingAs($this->admin)->get(route('admin.users.export', [
        'search' => 'budi',
        'filters' => ['role' => ['staff']],
        'sort' => 'name',
        'direction' => 'desc',
        'per_page' => 10,
        'page' => 2,
    ]));

    expect(array_column(exportedRows($response), 0))->toBe(['Name', 'Budiman', 'Budi']);
});

it('is limited to users who may manage users', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->actingAs(User::factory()->create()->assignRole('staff'))
        ->get(route('admin.users.export'))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('admin.users.export'))->assertRedirect(route('login'));
});
