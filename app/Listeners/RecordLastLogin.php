<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

class RecordLastLogin
{
    public function handle(Login $event): void
    {
        User::query()
            ->whereKey($event->user->getAuthIdentifier())
            ->update(['last_login_at' => now()]);
    }
}
