<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MediaFolder;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSeriesAndMediaPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Content Admin';
        $admin->username = 'content_admin_' . Str::lower(Str::random(5));
        $admin->email = 'content_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makeSeries(string $title = 'Wolf Story'): Series
    {
        return Series::create([
            'title' => $title,
            'slug' => Str::slug($title),
            'synopsis' => 'A test synopsis.',
            'status' => 'active',
            'content_rating' => 'all',
            'free_episodes' => 3,
            'views' => 1234,
            'likes' => 99,
            'is_premium' => true,
            'is_featured' => true,
            'languages' => ['en', 'id'],
            'plot_tags' => ['Revenge'],
            'meta_title' => $title . ' - Watch Drama Online | DrameReel',
        ]);
    }

    public function test_series_list_renders_target_columns_badges_and_actions(): void
    {
        $series = $this->makeSeries('Alpha Reborn');
        $series->categories()->attach(Category::create(['name' => 'Drama', 'slug' => 'drama'])->id);

        $this->actingAs($this->makeAdmin())
            ->get('/series')
            ->assertOk()
            ->assertSee('Short Drama Series')
            ->assertSee('Add New Series')
            ->assertSee('Search drama title, synopsis, slug...')
            ->assertSee('All Featured Status')
            ->assertSee('Filter Series')
            ->assertSee('Series Poster & Title', false)
            ->assertSee('Badges / Settings')
            ->assertSee('Alpha Reborn')
            ->assertSee('1,234')
            ->assertSee('Premium')
            ->assertSee('Featured')
            ->assertSee('confirmDeleteSeries', false);
    }

    public function test_series_list_filters_by_new_query_names(): void
    {
        $this->makeSeries('Wolf Story');
        $draft = $this->makeSeries('Draft Story');
        $draft->update(['status' => 'draft']);

        $this->actingAs($this->makeAdmin())
            ->get('/series?search=wolf')
            ->assertOk()
            ->assertSee('Wolf Story')
            ->assertDontSee('Draft Story');

        $this->actingAs($this->makeAdmin())
            ->get('/series?status=draft')
            ->assertOk()
            ->assertSee('Draft Story')
            ->assertDontSee('Wolf Story');
    }

    public function test_series_create_and_edit_pages_render_the_form(): void
    {
        $series = $this->makeSeries('Editable Drama');
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/series/create')
            ->assertOk()
            ->assertSee('Create Short Drama Series')
            ->assertSee('TMDB Auto-Fill Integration')
            ->assertSee('AI Series Generator')
            ->assertSee('Custom Slug (Auto-generated if empty)')
            ->assertSee('Save &amp; Publish Short Drama Series', false)
            ->assertSee('function seriesForm()', false);

        $this->actingAs($admin)
            ->get('/series/' . $series->id . '/edit?redirect_to=%2Fseries')
            ->assertOk()
            ->assertSee('Edit Short Drama Series')
            ->assertSee('Edit: Editable Drama')
            ->assertSee('AI Series Generator &amp; Enhancer', false)
            ->assertSee('Update Series')
            ->assertSee('name="redirect_to" value="/series"', false)
            ->assertSee('Editable Drama - Watch Drama Online | DrameReel');
    }

    public function test_media_manager_renders_folders_and_modals(): void
    {
        $admin = $this->makeAdmin();
        MediaFolder::create(['name' => 'Drama Test']);

        $this->actingAs($admin)
            ->get('/media')
            ->assertOk()
            ->assertSee('Media &amp; File Storage', false)
            ->assertSee('Upload images, episode clips, banners, and digital assets.')
            ->assertSee('New Folder')
            ->assertSee('Bulk Upload Assistant')
            ->assertSee('Upload File')
            ->assertSee('Drama Test')
            ->assertSee('Selection Options')
            ->assertSee('No files in this folder')
            ->assertSee('Create New Folder')
            ->assertSee('Upload Media File')
            ->assertSee('Bulk Upload & Naming Assistant', false)
            ->assertSee('function bulkUploadAssistant()', false)
            ->assertSee('function createFolderForm(seriesList)', false);
    }
}
