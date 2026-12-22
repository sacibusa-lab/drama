<?php

namespace Tests\Feature;

use App\Models\StaticPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Pages Admin';
        $admin->username = 'pages_admin';
        $admin->email = 'pages_admin@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-PAGES01';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-PAGES01';
        $admin->save();

        return $admin;
    }

    private function makePage(string $title, string $slug, bool $active = true, bool $footer = true): StaticPage
    {
        return StaticPage::create([
            'title' => $title,
            'slug' => $slug,
            'content' => '<p>' . $title . '</p>',
            'is_active' => $active,
            'show_in_footer' => $footer,
        ]);
    }

    public function test_index_renders_pages_table_sorted_by_title(): void
    {
        $admin = $this->makeAdmin();
        $this->makePage('Privacy Policy', 'privacy-policy');
        $this->makePage('Terms of Service', 'terms-of-service');
        $this->makePage('Account Deletion Request', 'account-deletion-request');

        $html = $this->actingAs($admin)->get('/pages')->assertOk()->getContent();

        $this->assertStringContainsString('Manage Pages', $html);
        $this->assertStringContainsString('Create and manage custom static pages.', $html);
        $this->assertStringContainsString('All Pages (3)', $html);
        $this->assertStringContainsString('href="' . url('/pages/create') . '"', $html);
        $this->assertStringContainsString('<span>Add Page</span>', $html);
        $this->assertStringContainsString('/p/account-deletion-request', $html);
        $this->assertStringContainsString('bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50', $html);
        $this->assertStringContainsString('bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50', $html);
        $this->assertStringContainsString('onsubmit="return confirm(\'Are you sure you want to delete this page?\')"', $html);
        $this->assertStringContainsString('<!-- Pagination Links -->', $html);

        $this->assertLessThan(strpos($html, 'Privacy Policy</span>'), strpos($html, 'Account Deletion Request</span>'));
        $this->assertLessThan(strpos($html, 'Terms of Service</span>'), strpos($html, 'Privacy Policy</span>'));
    }

    public function test_inactive_and_non_footer_pages_show_no_badges(): void
    {
        $admin = $this->makeAdmin();
        $this->makePage('Hidden Page', 'hidden-page', false, false);

        $html = $this->actingAs($admin)->get('/pages')->assertOk()->getContent();

        $this->assertStringContainsString(">\nNo\n</span>", $html);
        $this->assertStringContainsString(">\nInactive\n</span>", $html);
    }

    public function test_create_form_renders_demo_markup(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/pages/create')
            ->assertOk()
            ->assertSee('Add Page')
            ->assertSee('Create a new custom static page.')
            ->assertSee('name="title" required value="" placeholder="e.g. Terms of Service"', false)
            ->assertSee('name="slug" value="" placeholder="e.g. terms-of-service (leave empty to auto-generate)"', false)
            ->assertSee('name="content" rows="12" required placeholder="Write the page content here (HTML tags are supported)..."', false)
            ->assertSee('name="in_footer" id="in_footer" value="1" checked', false)
            ->assertSee('Publish Immediately')
            ->assertSee('Display in Footer')
            ->assertSee('<span>Save Page</span>', false)
            ->assertDontSee('name="_method"', false);
    }

    public function test_edit_form_shows_page_values_and_save_changes_label(): void
    {
        $admin = $this->makeAdmin();
        $page = $this->makePage('Privacy Policy', 'privacy-policy');

        $this->actingAs($admin)
            ->get('/pages/' . $page->id . '/edit')
            ->assertOk()
            ->assertSee('Edit Page')
            ->assertSee('Modify custom static page parameters.')
            ->assertSee('name="title" required value="Privacy Policy"', false)
            ->assertSee('name="slug" required value="privacy-policy" placeholder="e.g. terms-of-service"', false)
            ->assertSee('&lt;p&gt;Privacy Policy&lt;/p&gt;</textarea>', false)
            ->assertSee('action="' . url('/pages/' . $page->id) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('<span>Save Changes</span>', false);
    }

    public function test_store_creates_a_page_with_auto_slug_and_footer_flag(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/pages', [
                'title' => 'Refund Policy',
                'slug' => '',
                'content' => '<p>Refunds</p>',
                'is_active' => '1',
                'in_footer' => '1',
            ])
            ->assertRedirect('/pages')
            ->assertSessionHas('success');

        $page = StaticPage::where('slug', 'refund-policy')->firstOrFail();
        $this->assertSame('Refund Policy', $page->title);
        $this->assertTrue($page->is_active);
        $this->assertTrue($page->show_in_footer);
        $this->assertDatabaseHas('activity_logs', ['event' => 'create', 'description' => 'Created page Refund Policy.']);
    }

    public function test_store_requires_title_and_content(): void
    {
        $this->actingAs($this->makeAdmin())
            ->from('/pages/create')
            ->post('/pages', ['title' => '', 'content' => ''])
            ->assertRedirect('/pages/create')
            ->assertSessionHasErrors(['title', 'content']);

        $this->assertSame(0, StaticPage::count());
    }

    public function test_update_saves_changes_and_can_uncheck_footer(): void
    {
        $admin = $this->makeAdmin();
        $page = $this->makePage('Privacy Policy', 'privacy-policy');

        $this->actingAs($admin)
            ->put('/pages/' . $page->id, [
                'title' => 'Privacy Notice',
                'slug' => 'privacy-notice',
                'content' => '<p>New content</p>',
                'is_active' => '1',
            ])
            ->assertRedirect('/pages');

        $page->refresh();
        $this->assertSame('Privacy Notice', $page->title);
        $this->assertSame('privacy-notice', $page->slug);
        $this->assertSame('<p>New content</p>', $page->content);
        $this->assertFalse($page->show_in_footer);
        $this->assertDatabaseHas('activity_logs', ['event' => 'update', 'description' => 'Updated page Privacy Notice.']);
    }

    public function test_destroy_deletes_the_page(): void
    {
        $admin = $this->makeAdmin();
        $page = $this->makePage('Privacy Policy', 'privacy-policy');

        $this->actingAs($admin)
            ->from('/pages')
            ->delete('/pages/' . $page->id)
            ->assertRedirect('/pages')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('static_pages', ['id' => $page->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'delete', 'description' => 'Deleted page Privacy Policy.']);
    }
}
