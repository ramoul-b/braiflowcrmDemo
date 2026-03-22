<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('teams.{teamId}', function (User $user, string $teamId) {
    return (string) $user->team_id === (string) $teamId;
});

