<?php

namespace Database\Factories;

use App\Enums\QueueJobStatus;
use App\Models\QueueJobLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<QueueJobLog>
 */
class QueueJobLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = now()->subMinutes(fake()->numberBetween(1, 600));

        return [
            'job_uuid' => (string) Str::uuid(),
            'name' => 'App\\Notifications\\MemberLoginDetails',
            'connection' => 'database',
            'queue' => 'default',
            'attempt' => 1,
            'status' => QueueJobStatus::Processed,
            'started_at' => $startedAt,
            'finished_at' => $startedAt->addSeconds(1),
            'duration_ms' => 1000,
        ];
    }

    public function failed(string $exception = 'RuntimeException: The SMS gateway did not answer.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => QueueJobStatus::Failed,
            'exception' => $exception,
        ]);
    }
}
