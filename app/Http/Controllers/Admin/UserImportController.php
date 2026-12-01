<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Exports\StreamSpreadsheet;
use App\Actions\Imports\ImportUsers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportUsersRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportController extends Controller
{
    /** The most errors sent back, so that a badly broken file does not produce a huge page. */
    private const MAX_REPORTED_ERRORS = 100;

    /**
     * Download an example file with the columns the import expects. The headings
     * stay in English, since the import reads them by those names.
     */
    public function template(StreamSpreadsheet $streamSpreadsheet): StreamedResponse
    {
        return $streamSpreadsheet->handle(
            'users-import-template.xlsx',
            ImportUsers::COLUMNS,
            [['Budi Santoso', 'budi@example.com', 'staff']],
        );
    }

    /**
     * Create the accounts of an uploaded file. When a row is invalid nothing is
     * created and the problems are sent back as a report.
     */
    public function store(ImportUsersRequest $request, ImportUsers $importUsers): RedirectResponse
    {
        $result = $importUsers->handle($request->file('file'));

        if ($result['errors'] !== []) {
            Inertia::flash('importErrors', [
                'total' => count($result['errors']),
                'rows' => array_slice($result['errors'], 0, self::MAX_REPORTED_ERRORS),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Users imported.'),
        ]);

        return back();
    }
}
