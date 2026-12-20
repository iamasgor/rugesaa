<?php

namespace App\Services;

use App\Enums\QueueJobStatus;
use App\Models\QueueJobLog;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Str;
use Throwable;

/**
 * Keeps a row in queue_job_logs for every attempt the queue worker makes at a job, for the admin
 * queue log. An attempt that throws is marked "will retry" until the worker gives up on the job.
 */
class QueueJobRecorder
{
    public function processing(JobProcessing $event): void
    {
        QueueJobLog::query()->create([
            'job_uuid' => $event->job->uuid(),
            'name' => $event->job->resolveName(),
            'connection' => $event->connectionName,
            'queue' => $event->job->getQueue(),
            'attempt' => $event->job->attempts(),
            'status' => QueueJobStatus::Processing,
            'started_at' => now(),
        ]);
    }

    public function processed(JobProcessed $event): void
    {
        $this->finish($event->job, QueueJobStatus::Processed);
    }

    public function exceptionOccurred(JobExceptionOccurred $event): void
    {
        // The worker marks a job that has used its last attempt as failed before this event fires.
        $this->finish($event->job, $event->job->hasFailed() ? QueueJobStatus::Failed : QueueJobStatus::Retrying, $event->exception);
    }

    public function failed(JobFailed $event): void
    {
        $this->finish($event->job, QueueJobStatus::Failed, $event->exception);
    }

    private function finish(Job $job, QueueJobStatus $status, ?Throwable $exception = null): void
    {
        $log = QueueJobLog::query()
            ->where('job_uuid', $job->uuid())
            ->where('attempt', $job->attempts())
            ->latest('id')
            ->first();

        $finishedAt = now();

        if ($log === null) {
            // The worker can give up on a job before running it, e.g. after a timeout; log that too.
            QueueJobLog::query()->create([
                'job_uuid' => $job->uuid(),
                'name' => $job->resolveName(),
                'connection' => $job->getConnectionName(),
                'queue' => $job->getQueue(),
                'attempt' => $job->attempts(),
                'status' => $status,
                'exception' => $exception ? $this->describe($exception) : null,
                'finished_at' => $finishedAt,
            ]);

            return;
        }

        $log->update([
            'status' => $status,
            'exception' => $exception ? $this->describe($exception) : $log->exception,
            'finished_at' => $finishedAt,
            'duration_ms' => $log->started_at ? (int) $log->started_at->diffInMilliseconds($finishedAt, true) : null,
        ]);
    }

    private function describe(Throwable $exception): string
    {
        return Str::limit(class_basename($exception).': '.$exception->getMessage(), 2000);
    }
}
