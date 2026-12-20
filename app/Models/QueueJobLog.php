<?php

namespace App\Models;

use App\Enums\QueueJobStatus;
use Database\Factories\QueueJobLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string|null $job_uuid
 * @property string $name
 * @property string $connection
 * @property string $queue
 * @property int $attempt
 * @property QueueJobStatus $status
 * @property string|null $exception
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property int|null $duration_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['job_uuid', 'name', 'connection', 'queue', 'attempt', 'status', 'exception', 'started_at', 'finished_at', 'duration_ms'])]
class QueueJobLog extends Model
{
    /** @use HasFactory<QueueJobLogFactory> */
    use HasFactory, Prunable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => QueueJobStatus::class,
            'attempt' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * Entries older than 30 days are removed by the daily model:prune run.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(30));
    }

    /**
     * The job's class name without its namespace, e.g. MemberLoginDetails.
     */
    public function shortName(): string
    {
        return class_basename($this->name);
    }

    /**
     * Whether the job is still kept in failed_jobs, so it can be retried.
     */
    public function canBeRetried(): bool
    {
        return $this->status === QueueJobStatus::Failed
            && $this->job_uuid !== null
            && DB::table('failed_jobs')->where('uuid', $this->job_uuid)->exists();
    }
}
