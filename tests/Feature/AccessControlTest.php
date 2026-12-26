<?php

namespace Tests\Feature;

use App\Livewire\Answers;
use App\Livewire\Chat\Index;
use App\Livewire\Questionnaires;
use App\Livewire\Telegram\Advertisement;
use App\Livewire\Telegram\AdvertisementLogs;
use App\Models\Advertisement as AdvertisementModel;
use App\Models\Questionnaire\Questionnaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Mechanisms\ComponentRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Romanlazko\Telegram\Models\TelegramChat;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public static function sections(): array
    {
        return [
            'chats' => [Index::class, fn () => '/chat'],
            'advertisements' => [Advertisement::class, fn () => '/advertisement'],
            'advertisement logs' => [AdvertisementLogs::class, fn () => '/advertisement/'.AdvertisementModel::forceCreate(['title' => 'Test'])->id],
            'questionnaires' => [Questionnaires::class, fn () => '/questionnaire'],
            'answers' => [Answers::class, fn () => '/questionnaire/'.Questionnaire::forceCreate(['name' => 'Test'])->id],
        ];
    }

    #[DataProvider('sections')]
    public function test_guests_are_redirected_to_login(string $component, \Closure $url): void
    {
        $this->get($url())->assertRedirect(route('login'));
    }

    #[DataProvider('sections')]
    public function test_users_without_the_role_are_forbidden(string $component, \Closure $url): void
    {
        $this->actingAs(User::factory()->create())->get($url())->assertForbidden();
    }

    #[DataProvider('sections')]
    public function test_admins_can_open_and_update_sections(string $component, \Closure $url): void
    {
        $this->actingAs($this->admin());

        $this->livewireUpdate($this->snapshot($component, $url()))->assertOk();
    }

    #[DataProvider('sections')]
    public function test_livewire_updates_are_forbidden_without_the_role(string $component, \Closure $url): void
    {
        $this->actingAs($this->admin());
        $snapshot = $this->snapshot($component, $url());

        $this->actingAs(User::factory()->create());

        $this->livewireUpdate($snapshot)->assertForbidden();
    }

    public function test_messages_can_not_be_read_or_sent_without_the_role(): void
    {
        $chat = TelegramChat::forceCreate(['chat_id' => 1, 'type' => 'private']);

        $this->actingAs(User::factory()->create());

        $this->get('/chat/'.$chat->id)->assertForbidden();
        $this->post('/chat/send_message/'.$chat->id, ['message' => 'Test'])->assertForbidden();
    }

    public function test_profile_stays_available_without_the_role(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk();
    }

    private function admin(): User
    {
        return User::factory()->create()->assignRole(Role::findOrCreate('super-duper-admin'));
    }

    private function snapshot(string $component, string $url): string
    {
        $name = app(ComponentRegistry::class)->getName($component);

        preg_match_all('/wire:snapshot="([^"]+)"/', $this->get($url)->assertOk()->getContent(), $matches);

        foreach ($matches[1] as $match) {
            $snapshot = htmlspecialchars_decode($match, ENT_QUOTES);

            if (json_decode($snapshot, true)['memo']['name'] === $name) {
                return $snapshot;
            }
        }

        $this->fail("Component [$name] was not found on [$url].");
    }

    private function livewireUpdate(string $snapshot)
    {
        return $this->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['path' => '', 'method' => 'loadTable', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true']);
    }
}
