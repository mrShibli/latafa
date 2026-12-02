<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExport
{
    /**
     * Streams a query as CSV in chunks, with a UTF-8 BOM so Excel shows Bangla correctly.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $headers
     * @param  callable(TModel): list<scalar|null>  $row
     */
    public static function fromQuery(string $filename, Builder $query, array $headers, callable $row): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $headers, $row): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, escape: '');

            foreach ($query->lazy(500) as $record) {
                fputcsv($handle, array_map(self::safeCell(...), $row($record)), escape: '');
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stops spreadsheet formula injection from customer-entered text.
     */
    public static function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value;
    }
}
