<?php

namespace App\Filament\Resources\QueueJobLogs\Pages;

use App\Enums\QueueJobStatus;
use App\Filament\Resources\QueueJobLogs\QueueJobLogResource;
use App\Models\QueueJobLog;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ListQueueJobLogs extends ListRecords
{
    protected static string $resource = QueueJobLogResource::class;

    /**
     * How many jobs are waiting to run and how many failed for good, straight from the queue tables.
     */
    public function getSubheading(): string
    {
        $waiting = DB::table('jobs')->count();
        $failed = DB::table('failed_jobs')->count();

        return $waiting.' '.Str::plural('job', $waiting).' waiting in the queue · '
            .$failed.' failed '.Str::plural('job', $failed).' kept for retry · entries are kept for 30 days';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $countsByStatus = QueueJobLog::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tabs = ['all' => Tab::make('All')->badge($countsByStatus->sum())];

        foreach (QueueJobStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge($countsByStatus->get($status->value, 0))
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs;
    }
}
