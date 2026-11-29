<?php

use App\Models\AuthSession;
use App\Models\RefreshToken;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    RefreshToken::where('expires_at', '<', now()->subDay())->delete();
    AuthSession::where('refresh_expires_at', '<', now()->subDay())->delete();
    AuthSession::whereNotNull('revoked_at')
        ->where('revoked_at', '<', now()->subWeek())
        ->delete();
})->name('prune-auth-sessions')->daily();
