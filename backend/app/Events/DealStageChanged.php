<?php

namespace App\Events;

use App\Models\Deal;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DealStageChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Deal $deal, public string $oldStageId, public string $newStageId)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('teams.'.$this->deal->team_id)];
    }

    public function broadcastAs(): string
    {
        return 'deal.stage_changed';
    }
}

