<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Romanlazko\Telegram\Models\TelegramBot;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('telegram:webhook', function () {
    $secret = (string) config('services.telegram.webhook_secret');

    if (! preg_match('/^[A-Za-z0-9_-]{1,256}$/', $secret)) {
        $this->error('TELEGRAM_WEBHOOK_SECRET is missing or contains unsupported characters.');

        return 1;
    }

    $failed = false;

    foreach (TelegramBot::all() as $telegram_bot) {
        $response = Http::post("https://api.telegram.org/bot{$telegram_bot->token}/setWebhook", [
            'url' => config('app.url').'/api/telegram/'.$telegram_bot->id,
            'secret_token' => $secret,
        ]);

        $failed = $failed || ! $response->json('ok');

        $this->line($telegram_bot->username.': '.$response->json('description'));
    }

    return $failed ? 1 : 0;
})->purpose('Register the bot webhooks with the secret token');
