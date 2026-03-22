<?php

namespace App\Jobs;

use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendActivityReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $activityId)
    {
    }

    public function handle(): void
    {
        $activity = Activity::query()->find($this->activityId);
        if (! $activity || $activity->done_at) {
            return;
        }

        Log::info('Activity reminder', [
            'activity_id' => $activity->id,
            'subject' => $activity->subject,
            'due_at' => $activity->due_at?->toDateTimeString(),
        ]);
    }
}

