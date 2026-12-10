<?php

declare(strict_types=1);

use App\Auth\OneTimeCodes;
use App\Models\BotVisit;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Sarcini programate
|--------------------------------------------------------------------------
|
| Rulează prin cron: * * * * * php /cale/spre/artisan schedule:run
|
*/

// Codurile de autentificare expirate și linkurile vechi de resetare a parolei nu se păstrează.
Schedule::call(fn () => app(OneTimeCodes::class)->prune())->name('auth:prune-login-codes')->daily();
Schedule::command('auth:clear-resets')->daily();

// Vizitele roboților mai vechi decât config('seo.bot_log_days') se șterg.
Schedule::command('model:prune', ['--model' => [BotVisit::class]])->daily();
