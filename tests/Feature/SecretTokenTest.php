<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Romanlazko\Telegram\Models\TelegramBot;
use Tests\TestCase;

class SecretTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_requires_the_token(): void
    {
        $this->get('/cron')->assertForbidden();
        $this->get('/cron?token=wrong')->assertForbidden();
        $this->get('/cron?token[]=cron-testing')->assertForbidden();
        $this->get('/cron?token=cron-testing')->assertOk();
    }

    public function test_cron_is_closed_when_the_secret_is_not_set(): void
    {
        config(['services.cron.secret' => null]);

        $this->get('/cron')->assertForbidden();
        $this->get('/cron?token=')->assertForbidden();
    }

    public function test_webhook_requires_the_secret_header(): void
    {
        $url = '/api/telegram/'.$this->bot()->id;

        $this->postJson($url)->assertForbidden();
        $this->postJson($url, [], ['X-Telegram-Bot-Api-Secret-Token' => 'wrong'])->assertForbidden();
        $this->postJson($url, [], ['X-Telegram-Bot-Api-Secret-Token' => 'webhook-testing'])->assertOk();
    }

    public function test_webhook_is_closed_when_the_secret_is_not_set(): void
    {
        config(['services.telegram.webhook_secret' => null]);

        $this->postJson('/api/telegram/'.$this->bot()->id)->assertForbidden();
    }

    public function test_webhook_command_sends_the_secret(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'description' => 'Webhook was set'])]);
        $bot = $this->bot();

        $this->assertSame(0, Artisan::call('telegram:webhook'));

        Http::assertSent(fn ($request) => $request['secret_token'] === 'webhook-testing'
            && $request['url'] === config('app.url').'/api/telegram/'.$bot->id);
    }

    private function bot(): TelegramBot
    {
        return TelegramBot::forceCreate([
            'id' => 777,
            'owner_id' => 1,
            'token' => '777:test',
            'username' => 'test_bot',
            'first_name' => 'Test',
        ]);
    }
}
