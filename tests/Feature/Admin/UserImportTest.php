<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->actingAs(User::factory()->create(['email' => 'admin@office.test'])->assignRole('admin'));
});

/**
 * @param  list<list<string>>  $rows
 */
function csvUpload(array $rows, string $name = 'users.csv'): UploadedFile
{
    $content = implode("\n", array_map(fn (array $row): string => implode(',', $row), $rows));

    return UploadedFile::fake()->createWithContent($name, $content);
}

it('creates a pending account for every row of a CSV file', function () {
    $this->from(route('admin.users.index'))
        ->post(route('admin.users.import.store'), ['file' => csvUpload([
            ['name', 'email', 'role'],
            ['Budi', 'Budi@Farm.test', 'staff'],
            ['Citra', 'citra@farm.test', 'Admin'],
        ])])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $budi = User::query()->where('email', 'budi@farm.test')->firstOrFail();

    expect($budi->activationStatus())->toBe('pending')
        ->and($budi->getRoleNames()->all())->toBe(['staff'])
        ->and(User::query()->where('email', 'citra@farm.test')->firstOrFail()->hasRole('admin'))->toBeTrue();
});

it('reads an Excel file', function () {
    $path = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['Name', 'Email', 'Role']));
    $writer->addRow(Row::fromValues(['Budi', 'budi@farm.test', 'staff']));
    $writer->close();

    $this->post(route('admin.users.import.store'), ['file' => new UploadedFile($path, 'users.xlsx', test: true)])
        ->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'budi@farm.test')->exists())->toBeTrue();

    unlink($path);
});

it('imports nothing and reports every problem row when a row is invalid', function () {
    $this->post(route('admin.users.import.store'), ['file' => csvUpload([
        ['name', 'email', 'role'],
        ['Budi', 'budi@farm.test', 'staff'],
        ['', 'not-an-email', 'janitor'],
        ['Dewi', 'admin@office.test', 'staff'],
        ['Budi Again', 'budi@farm.test', 'staff'],
    ])])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('importErrors.total', 3)
        ->assertInertiaFlash('importErrors.rows.0.row', 3)
        ->assertInertiaFlash('importErrors.rows.1.row', 4)
        ->assertInertiaFlash('importErrors.rows.2.row', 5);

    expect(User::query()->count())->toBe(1);
});

it('refuses a file without rows', function () {
    $this->post(route('admin.users.import.store'), ['file' => csvUpload([['name', 'email', 'role']])])
        ->assertInertiaFlash('importErrors.total', 1);

    expect(User::query()->count())->toBe(1);
});

it('refuses a file that is not a spreadsheet', function () {
    $this->post(route('admin.users.import.store'), ['file' => UploadedFile::fake()->create('users.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('file');

    $this->post(route('admin.users.import.store'))->assertSessionHasErrors('file');
});

it('offers a template with the columns the import reads', function () {
    $this->get(route('admin.users.import.template'))
        ->assertOk()
        ->assertDownload('users-import-template.xlsx');
});

it('is limited to users who may manage users', function () {
    $this->actingAs(User::factory()->create()->assignRole('staff'));

    $this->post(route('admin.users.import.store'), ['file' => csvUpload([['name', 'email', 'role'], ['A', 'a@farm.test', 'staff']])])
        ->assertForbidden();
    $this->get(route('admin.users.import.template'))->assertForbidden();
});
