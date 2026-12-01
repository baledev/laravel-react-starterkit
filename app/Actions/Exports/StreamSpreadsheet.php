<?php

namespace App\Actions\Exports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamSpreadsheet
{
    /**
     * Stream rows as an Excel download. Rows are written as they are produced,
     * so a large table does not have to fit in memory.
     *
     * @param  list<string>  $headings
     * @param  iterable<list<scalar|null>>  $rows
     */
    public function handle(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headings));

            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
