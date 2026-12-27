<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    private const COLUMNS = ['created_at', 'kind', 'name', 'email', 'phone', 'service', 'message', 'source', 'medium', 'campaign', 'country', 'device', 'status', 'value', 'note', 'consent_at'];

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add by hand'),
            Action::make('export')->label('Download CSV')->color('gray')->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => response()->streamDownload(function (): void {
                    $out = fopen('php://output', 'w');
                    fputcsv($out, self::COLUMNS, escape: '');
                    foreach (Lead::query()->orderBy('id')->cursor() as $lead) {
                        fputcsv($out, array_map(fn (string $c): string => self::safeCell((string) $lead->{$c}), self::COLUMNS), escape: '');
                    }
                    fclose($out);
                }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
        ];
    }

    /** A spreadsheet would run a cell that starts like a formula, and these words come from strangers. */
    public static function safeCell(string $value): string
    {
        return preg_match('/\A[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
