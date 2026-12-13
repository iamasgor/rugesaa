<?php

namespace App\Services;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads an admin table as CSV or Excel, with the table's current search, filters and sort applied.
 */
class SpreadsheetExport
{
    /**
     * An "Export" menu with a CSV and an Excel download.
     *
     * @param  array<string, Closure>  $columns  heading => closure that takes one of the table's records and returns its cell value
     */
    public static function actions(string $filename, array $columns): ActionGroup
    {
        return ActionGroup::make([
            self::action('csv', 'CSV', $filename, $columns),
            self::action('xlsx', 'Excel (.xlsx)', $filename, $columns),
        ])
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->button()
            ->color('gray');
    }

    /**
     * @param  'csv'|'xlsx'  $format
     * @param  array<string, Closure>  $columns
     */
    private static function action(string $format, string $label, string $filename, array $columns): Action
    {
        return Action::make('export_'.$format)
            ->label($label)
            ->action(fn (HasTable $livewire): StreamedResponse => self::download(
                $format,
                $filename.'-'.now()->format('Y-m-d').'.'.$format,
                $columns,
                $livewire,
            ));
    }

    /**
     * @param  'csv'|'xlsx'  $format
     * @param  array<string, Closure>  $columns
     */
    private static function download(string $format, string $filename, array $columns, HasTable $table): StreamedResponse
    {
        $query = $table->getFilteredSortedTableQuery();

        return response()->streamDownload(function () use ($format, $columns, $query): void {
            $writer = $format === 'csv' ? new CsvWriter : new XlsxWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(array_keys($columns), (new Style)->setFontBold()));

            $query?->lazy(500)->each(function (Model $record) use ($writer, $columns): void {
                $writer->addRow(Row::fromValues(array_map(fn (Closure $value) => $value($record), array_values($columns))));
            });

            $writer->close();
        }, $filename, [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
