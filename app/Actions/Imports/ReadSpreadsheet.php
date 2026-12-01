<?php

namespace App\Actions\Imports;

use Illuminate\Http\UploadedFile;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class ReadSpreadsheet
{
    /**
     * Read the first sheet of an .xlsx or .csv file. The first row holds the
     * headings, which are lowercased and used as the keys of every other row.
     * Empty rows are skipped.
     *
     * @return list<array{row: int, values: array<string, string>}>
     */
    public function handle(UploadedFile $file): array
    {
        $reader = strtolower($file->getClientOriginalExtension()) === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($file->getRealPath());

        try {
            return $this->rows($reader);
        } finally {
            $reader->close();
        }
    }

    /**
     * @return list<array{row: int, values: array<string, string>}>
     */
    private function rows(CsvReader|XlsxReader $reader): array
    {
        $headings = null;
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $number => $row) {
                $cells = array_map(fn (mixed $cell): string => is_scalar($cell) ? trim((string) $cell) : '', $row->toArray());

                if ($headings === null) {
                    $headings = array_map(strtolower(...), $cells);

                    continue;
                }

                if (array_filter($cells, fn (string $cell): bool => $cell !== '') === []) {
                    continue;
                }

                $values = [];

                foreach ($headings as $index => $heading) {
                    if ($heading !== '') {
                        $values[$heading] = $cells[$index] ?? '';
                    }
                }

                $rows[] = ['row' => $number, 'values' => $values];
            }

            // Only the first sheet is read.
            break;
        }

        return $rows;
    }
}
