<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Cms\Core\Database\Seeders\CmsRolesSeeder;
use Cms\Core\Enums\ContentStatus;
use Cms\Core\Enums\RoleName;
use Cms\Core\Models\Page;
use Cms\Core\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class CmsRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CmsRolesSeeder::class);
    }

    public function test_author_can_edit_only_own_draft_and_cannot_publish(): void
    {
        $authorA = User::factory()->create(['is_active' => true]);
        $authorA->assignRole(RoleName::Author->value);

        $authorB = User::factory()->create(['is_active' => true]);
        $authorB->assignRole(RoleName::Author->value);

        $ownDraft = Page::create([
            'slug' => 'szkic-autora-a',
            'title' => 'Szkic A',
            'status' => ContentStatus::Draft,
            'author_id' => $authorA->id,
        ]);

        $otherDraft = Page::create([
            'slug' => 'szkic-autora-b',
            'title' => 'Szkic B',
            'status' => ContentStatus::Draft,
            'author_id' => $authorB->id,
        ]);

        $publishedOwn = Page::create([
            'slug' => 'opublikowana-a',
            'title' => 'Opublikowana A',
            'status' => ContentStatus::Published,
            'author_id' => $authorA->id,
        ]);

        $this->assertTrue($authorA->can('update', $ownDraft));
        $this->assertFalse($authorA->can('update', $otherDraft));
        $this->assertFalse($authorA->can('update', $publishedOwn));
        $this->assertFalse($authorA->canPublishContent());
    }

    public function test_editor_can_publish_and_update_any_content_but_cannot_manage_users(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole(RoleName::Editor->value);

        $other = User::factory()->create(['is_active' => true]);
        $other->assignRole(RoleName::Author->value);

        $page = Page::create([
            'slug' => 'strona-test',
            'title' => 'Test',
            'status' => ContentStatus::InReview,
            'author_id' => $other->id,
        ]);

        $this->assertTrue($editor->canPublishContent());
        $this->assertTrue($editor->can('update', $page));
        $this->assertFalse($editor->can('viewAny', User::class));
    }

    public function test_client_admin_cannot_manage_super_admin_and_audit_log_is_read_only(): void
    {
        $siteA = Site::create(['name' => 'Gmina A', 'slug' => 'gmina-a']);
        $siteB = Site::create(['name' => 'Gmina B', 'slug' => 'gmina-b']);

        $superAdmin = User::factory()->create(['is_active' => true, 'site_id' => null]);
        $superAdmin->assignRole(RoleName::SuperAdmin->value);

        $clientAdmin = User::factory()->create(['is_active' => true, 'site_id' => $siteA->id]);
        $clientAdmin->assignRole(RoleName::ClientAdmin->value);

        $editorSameSite = User::factory()->create(['is_active' => true, 'site_id' => $siteA->id]);
        $editorSameSite->assignRole(RoleName::Editor->value);

        $editorOtherSite = User::factory()->create(['is_active' => true, 'site_id' => $siteB->id]);
        $editorOtherSite->assignRole(RoleName::Editor->value);

        $this->assertTrue($clientAdmin->can('update', $editorSameSite));
        $this->assertFalse($clientAdmin->can('update', $editorOtherSite));
        $this->assertFalse($clientAdmin->can('update', $superAdmin));
        $this->assertFalse($clientAdmin->can('delete', $superAdmin));

        // Audit Log jest wyłącznie do odczytu dla każdego
        $this->assertTrue($superAdmin->can('viewAny', Activity::class));
        $this->assertFalse($superAdmin->can('delete', new Activity));
        $this->assertFalse($clientAdmin->can('update', new Activity));
    }
}
