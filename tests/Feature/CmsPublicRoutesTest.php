<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cms\Core\Models\ContactSubmission;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CmsPublicRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_core_public_pages_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('Gmina Zagnańsk');
        $this->get('/aktualnosci')->assertOk()->assertSee('Kalejdoskop możliwości');
        $this->get('/aktualnosci/umowa-na-projekt-kalejdoskop-mozliwosci')->assertOk();
        $this->get('/wydarzenia')->assertOk()->assertSee('Sesja Rady Gminy Zagnańsk');
        $this->get('/wydarzenia/sesja-rady-gminy-zagnansk-grudzien-2026/kalendarz.ics')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->get('/galerie')->assertOk();
        $this->get('/kontakt')->assertOk();
        $this->get('/'.config('cms.admin_path', 'panel').'/login')->assertOk();
    }

    public function test_contact_form_validates_rodo_and_stores_encrypted_submission(): void
    {
        config()->set('honeypot.enabled', false);

        // Brak zgody RODO -> błąd walidacji
        $this->post('/kontakt/wyslij', [
            'sender_name' => 'Jan Kowalski',
            'sender_email' => 'jan@example.pl',
            'subject' => 'Pytanie o harmonogram',
            'message' => 'Dzień dobry, proszę o informację w sprawie terminu spotkania.',
        ])->assertSessionHasErrors('rodo_accepted');

        // Poprawne zgłoszenie ze zgodą RODO
        $this->post('/kontakt/wyslij', [
            'form_key' => 'contact',
            'sender_name' => 'Jan Kowalski',
            'sender_email' => 'jan@example.pl',
            'subject' => 'Pytanie o harmonogram',
            'message' => 'Dzień dobry, proszę o informację w sprawie terminu spotkania.',
            'rodo_accepted' => '1',
        ])->assertSessionHas('cms_contact_success');

        $submission = ContactSubmission::query()->firstOrFail();
        $this->assertSame('Jan Kowalski', $submission->sender_name);
        $this->assertSame('jan@example.pl', $submission->sender_email);
        $this->assertNotNull($submission->retain_until);

        // Weryfikacja, że w surowej bazie dane są zaszyfrowane (nie plaintext!)
        $rawEmail = DB::table('cms_contact_submissions')
            ->where('id', $submission->id)
            ->value('sender_email');
        $this->assertNotSame('jan@example.pl', $rawEmail);
    }
}
