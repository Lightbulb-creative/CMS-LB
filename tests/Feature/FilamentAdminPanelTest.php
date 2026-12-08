<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Models\Event;
use Cms\Core\Models\Post;
use Cms\Core\Models\Site;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_can_access_sites_users_posts_and_events(): void
    {
        $superAdmin = User::query()->where('email', 'admin@cms.local')->firstOrFail();
        $site = Site::query()->where('slug', 'gmina-zagnansk')->firstOrFail();
        $prefix = '/'.trim((string) config('cms.admin_path', 'panel'), '/');

        // Ekran logowania ma neutralną nazwę „Panel CMS” (bez Gmina Zagnańsk)
        $this->get($prefix.'/login')
            ->assertOk()
            ->assertSee('Panel CMS')
            ->assertDontSee('Gmina Zagnańsk');

        $this->actingAs($superAdmin);

        // Na poziomie ogólnym SuperAdmin widzi „Panel Admina” bez globalnych Aktualności/Wydarzeń w menu
        $this->get($prefix)
            ->assertOk()
            ->assertSee('Panel Admina')
            ->assertSee('Strony (Klienci)')
            ->assertDontSee('Gmina Zagnańsk');

        $this->get($prefix.'/sites')
            ->assertOk()
            ->assertSee('Panel Admina')
            ->assertSee('Gmina Zagnańsk');

        // Dopiero po wejściu w konkretną stronę (domyślny widok ViewSite bez formularza edycji)
        // w nagłówku pojawia się „Gmina Zagnańsk” + zakładki relacji oraz ukryte „Ustawienia techniczne”
        $this->get($prefix.'/sites/'.$site->id)
            ->assertOk()
            ->assertSee('Gmina Zagnańsk')
            ->assertSee('Użytkownicy przypisani do tej strony')
            ->assertSee('Aktualności tej strony')
            ->assertSee('Wydarzenia tej strony')
            ->assertSee('Ustawienia techniczne');

        $this->get($prefix.'/users')->assertOk()->assertSee('Panel Admina');

        // Ukryte moduły nie są zarejestrowane
        $this->get($prefix.'/pages')->assertNotFound();
        $this->get($prefix.'/manage-passkeys')->assertNotFound();
    }

    public function test_client_admin_sees_own_users_but_cannot_access_sites_list(): void
    {
        $clientAdmin = User::query()->where('email', 'admin@zagnansk.local')->firstOrFail();
        $prefix = '/'.trim((string) config('cms.admin_path', 'panel'), '/');

        $this->actingAs($clientAdmin);

        $this->get($prefix)->assertOk();
        $this->get($prefix.'/posts')->assertOk();
        $this->get($prefix.'/events')->assertOk();
        $this->get($prefix.'/users')->assertOk()->assertSee('Anna Nowak')->assertDontSee('SuperAdmin (Agencja)');
        $this->get($prefix.'/sites')->assertForbidden();
    }

    public function test_editor_and_author_only_access_posts_and_events(): void
    {
        $prefix = '/'.trim((string) config('cms.admin_path', 'panel'), '/');

        foreach (['redaktor@cms.local', 'autor@cms.local'] as $email) {
            $this->flushSession();
            $user = User::query()->where('email', $email)->firstOrFail();
            $this->actingAs($user);

            $this->get($prefix)->assertOk();
            $this->get($prefix.'/posts')->assertOk();
            $this->get($prefix.'/events')->assertOk();
            $this->get($prefix.'/sites')->assertForbidden();
            $this->get($prefix.'/users')->assertForbidden();
        }
    }

    public function test_preview_routes_and_repeated_loads_work_with_database_cache(): void
    {
        config()->set('cache.default', 'database');

        $user = User::query()->where('email', 'admin@cms.local')->firstOrFail();

        $draftPost = Post::create([
            'title' => 'Szkic testowej aktualności',
            'excerpt' => 'Krótki opis szkicu',
            'content' => '<p>Treść testowego szkicu.</p>',
            'status' => ContentStatus::Draft,
        ]);

        $draftEvent = Event::create([
            'title' => 'Szkic testowego wydarzenia',
            'starts_at' => now()->addDays(5),
            'status' => ContentStatus::Draft,
        ]);

        // Gość nie ma dostępu do podglądu szkicu
        $this->get('/podglad/aktualnosc/'.$draftPost->preview_token)->assertForbidden();
        $this->get('/podglad/wydarzenie/'.$draftEvent->id)->assertForbidden();

        // Zalogowany redaktor otwiera podgląd wielokrotnie (weryfikacja braku błędu deserializacji cache w Laravel 13!)
        $this->actingAs($user);
        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        $this->get('/aktualnosci/umowa-na-projekt-kalejdoskop-mozliwosci')->assertOk();
        $this->get('/aktualnosci/umowa-na-projekt-kalejdoskop-mozliwosci')->assertOk();

        $this->get('/podglad/aktualnosc/'.$draftPost->preview_token)
            ->assertOk()
            ->assertSee('Szkic testowej aktualności')
            ->assertSee('Tryb podglądu szkicu');

        $this->get('/podglad/wydarzenie/'.$draftEvent->id)
            ->assertOk()
            ->assertSee('Szkic testowego wydarzenia')
            ->assertSee('Tryb podglądu szkicu');
    }
}
