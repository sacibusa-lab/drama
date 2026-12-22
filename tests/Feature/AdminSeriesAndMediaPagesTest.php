<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MediaFile;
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

    public function test_media_folder_view_renders_demo_file_cards_breadcrumbs_and_sync_modal(): void
    {
        $admin = $this->makeAdmin();
        $folder = MediaFolder::create(['name' => 'Drama Test']);
        $file = MediaFile::create([
            'media_folder_id' => $folder->id,
            'name' => 'episode_19.mp4',
            'path' => 'media/' . $folder->id . '/episode_19.mp4',
            'mime_type' => 'video/mp4',
            'size' => 4571791,
        ]);
        $this->makeSeries('Beneath the Hypnosis');

        $response = $this->actingAs($admin)->get('/media?folder_id=' . $folder->id);

        $response->assertOk()
            ->assertSee('chevron-right" class="w-3.5 h-3.5"', false)
            ->assertSee('last:font-bold last:text-slate-800 dark:last:text-zinc-200"> Drama Test </a>', false)
            ->assertSee('@click="$dispatch(\'open-sync-series\')"', false)
            ->assertSee('<span>Sync to Series</span>', false)
            ->assertSee('> Drama Test </h1>', false)
            ->assertSee('Managing items inside Drama Test')
            ->assertSee('grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4', false)
            ->assertSee('<!-- File Selection Checkbox -->', false)
            ->assertSee(':checked="selectedFiles.includes(' . $file->id . ')"', false)
            ->assertSee('aspect-square rounded-lg bg-slate-50 dark:bg-zinc-950 overflow-hidden', false)
            ->assertSee('data-lucide="video" class="w-6 h-6"', false)
            ->assertSee('title="video/mp4">video/mp4</span>', false)
            ->assertSee('episode_19.mp4')
            ->assertSee('4.36 MB')
            ->assertSee("navigator.clipboard.writeText('" . url('/video-stream') . '?expires=', false)
            ->assertSee("alert('URL copied to clipboard!');", false)
            ->assertSee('title="Play Video"', false)
            ->assertSee('text-indigo-650 hover:text-indigo-500', false)
            ->assertSee("renameFileName = 'episode_19'", false)
            ->assertSee("confirmDelete('" . url('/media/' . $file->id) . "', 'file', 'episode_19.mp4')", false)
            // sync-to-series modal
            ->assertSee('Sync Folder to Series Episodes')
            ->assertSee('Target Short Drama Series')
            ->assertSee('Scan Folder')
            ->assertSee('Sync Selected Episodes')
            ->assertSee('Scan Diagnostics Report')
            ->assertSee('No video files found in this folder')
            ->assertSee("const currentFolderName = 'Drama Test';", false)
            ->assertSee("const folderId = '" . $folder->id . "';", false)
            ->assertSee('@open-sync-series.window="open = true"', false);
    }

    public function test_media_sync_modal_is_only_rendered_inside_a_folder_and_search_has_clear_link(): void
    {
        $admin = $this->makeAdmin();
        MediaFolder::create(['name' => 'Drama Test']);

        $this->actingAs($admin)->get('/media')
            ->assertOk()
            ->assertSee('<!-- SYNC FOLDER TO SERIES MODAL -->', false)
            ->assertDontSee('Sync Folder to Series Episodes')
            ->assertDontSee('$dispatch(\'open-sync-series\')', false)
            ->assertSee('Media &amp; File Storage', false);

        $this->actingAs($admin)->get('/media?search=zz')
            ->assertOk()
            ->assertSee('value="zz"', false)
            ->assertSee('href="' . url('/media?folder_id=') . '"', false)
            ->assertSee('data-lucide="x" class="w-3.5 h-3.5"', false);
    }

    public function test_media_stream_url_is_signed_and_rejects_tampering(): void
    {
        $url = media_stream_url('media/5/episode_1.mp4', 1);
        $query = [];
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('media/5/episode_1.mp4', $query['path']);
        $this->assertSame('1', (string) $query['uid']);
        $this->assertSame(
            hash_hmac('sha256', $query['path'] . '|' . $query['expires'] . '|' . $query['uid'], config('app.key')),
            $query['signature']
        );

        $this->get('/video-stream?expires=' . $query['expires'] . '&path=' . urlencode($query['path']) . '&uid=1&signature=bad')
            ->assertForbidden();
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

    public function test_media_upload_rename_and_delete_use_the_physical_storage_directory(): void
    {
        $admin = $this->makeAdmin();
        $folder = MediaFolder::create(['name' => 'Upload Folder']);
        $dir = media_storage_path('media/' . $folder->id);

        try {
            $this->actingAs($admin)
                ->post('/media', [
                    'media_folder_id' => $folder->id,
                    'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('clip.mp4', str_repeat('x', 2048)),
                ])
                ->assertRedirect('/media?folder_id=' . $folder->id);

            $file = MediaFile::where('media_folder_id', $folder->id)->firstOrFail();
            $this->assertFileExists($dir . '/clip.mp4');
            $this->assertSame(2048, (int) $file->size);
            $this->assertSame(filesize($dir . '/clip.mp4'), (int) $file->size);

            $this->actingAs($admin)
                ->put('/media/' . $file->id, ['name' => 'renamed_clip'])
                ->assertRedirect();
            $this->assertFileExists($dir . '/renamed_clip.mp4');
            $this->assertFileDoesNotExist($dir . '/clip.mp4');
            $this->assertSame('renamed_clip.mp4', $file->fresh()->name);

            $this->actingAs($admin)
                ->delete('/media/' . $file->id)
                ->assertRedirect();
            $this->assertFileDoesNotExist($dir . '/renamed_clip.mp4');
            $this->assertDatabaseMissing('media_files', ['id' => $file->id]);
        } finally {
            foreach (glob($dir . '/*') ?: [] as $path) {
                @unlink($path);
            }
            @rmdir($dir);
        }
    }
}
