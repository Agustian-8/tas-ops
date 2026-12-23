<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

class CatatTerakhirLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        // Pakai query update langsung agar tidak memicu event/mutator berlebih
        User::query()
            ->whereKey($event->user->getKey())
            ->update([
                'terakhir_login_pada' => now(),
            ]);
    }
}
