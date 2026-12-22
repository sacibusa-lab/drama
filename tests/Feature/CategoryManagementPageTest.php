<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryManagementPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Category Admin';
        $admin->username = 'cat_admin_' . Str::lower(Str::random(5));
        $admin->email = 'cat_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makeCategory(array $attributes = []): Category
    {
        return Category::create(array_merge([
            'name' => 'Hadith',
            'slug' => 'hadith',
            'icon' => 'clapperboard',
            'description' => null,
            'sort_order' => 0,
            'is_active' => true,
        ], $attributes));
    }

    public function test_page_renders_the_demo_category_table_and_modals(): void
    {
        $category = $this->makeCategory();
        $this->makeCategory(['name' => 'Sports', 'slug' => 'sports', 'icon' => 'trophy', 'description' => 'Sports dramas', 'is_active' => false, 'sort_order' => 4]);

        $html = $this->actingAs($this->makeAdmin())->get('/categories')->assertOk()->getContent();

        $this->assertStringContainsString('Category Management', $html);
        $this->assertStringContainsString('Organize mobile drama categories, icons, and display ordering.', $html);
        foreach (['Category', 'Slug', 'Icon', 'Order', 'Status', 'Actions'] as $heading) {
            $this->assertStringContainsString('<th class="px-4 py-3.5', $html);
        }
        $this->assertStringContainsString('<th class="px-4 py-3.5 text-right">Actions</th>', $html);
        $this->assertStringContainsString('<i data-lucide="folder-plus" class="w-4 h-4"></i>        <span>Create Category</span>', $html);
        $this->assertStringContainsString('x-data="{ createModal: false, editModal: false, activeCat: null }"', $html);
        $this->assertStringContainsString('class="inline" onsubmit="return confirm(\'Delete category?\')"', $html);
        $this->assertStringContainsString('action="' . url('/categories/' . $category->id) . '"', $html);
        $this->assertStringContainsString('@click="activeCat = {&quot;id&quot;:' . $category->id . ',', $html);
        $this->assertStringContainsString('&quot;parent&quot;:null,&quot;children&quot;:[]}; editModal = true"', $html);
        $this->assertStringContainsString('action="' . url('/categories') . '" enctype="multipart/form-data"', $html);
        $this->assertStringContainsString('placeholder="e.g. Drama & Romance"', $html);
        $this->assertStringContainsString('placeholder="e.g. heart, film, tv"', $html);
        $this->assertStringContainsString(':action="\'/categories/\' + activeCat.id"', $html);
        $this->assertStringContainsString('<span>Save Changes</span>', $html);
        $this->assertStringContainsString('bg-emerald-50 text-emerald-700', $html);
        $this->assertStringContainsString('bg-rose-50 text-rose-700', $html);
        $this->assertStringContainsString("    Active\n</span>", $html);
        $this->assertStringContainsString("    Inactive\n</span>", $html);
        $this->assertStringContainsString('Sports dramas', $html);
        $this->assertStringContainsString('No description', $html);
    }

    public function test_category_can_be_created_with_generated_slug(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/categories', [
                'name' => 'Drama & Romance',
                'icon' => 'heart',
                'description' => 'Love stories',
                'sort_order' => 3,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $created = Category::where('slug', 'drama-romance')->firstOrFail();
        $this->assertSame('Drama & Romance', $created->name);
        $this->assertSame('heart', $created->icon);
        $this->assertSame(3, $created->sort_order);
        $this->assertTrue($created->is_active);

        $this->actingAs($admin)->post('/categories', ['name' => 'Drama & Romance'])->assertRedirect();
        $duplicate = Category::where('slug', 'drama-romance-2')->firstOrFail();
        $this->assertSame('clapperboard', $duplicate->icon);
        $this->assertFalse($duplicate->is_active);
    }

    public function test_category_can_be_updated_without_losing_its_icon(): void
    {
        $category = $this->makeCategory(['name' => 'a wealthy family', 'slug' => 'a-wealthy-family', 'icon' => 'users']);

        $this->actingAs($this->makeAdmin())
            ->put('/categories/' . $category->id, [
                'name' => 'Wealthy Family',
                'slug' => 'Wealthy Family',
                'description' => 'Family drama',
                'sort_order' => 7,
            ])
            ->assertRedirect();

        $category->refresh();
        $this->assertSame('Wealthy Family', $category->name);
        $this->assertSame('wealthy-family', $category->slug);
        $this->assertSame('users', $category->icon);
        $this->assertSame('Family drama', $category->description);
        $this->assertSame(7, $category->sort_order);
        $this->assertFalse($category->is_active);
    }

    public function test_deleting_a_category_soft_deletes_it_and_hides_it_from_the_table(): void
    {
        $category = $this->makeCategory(['name' => 'Temporary', 'slug' => 'temporary']);

        $this->actingAs($this->makeAdmin())
            ->delete('/categories/' . $category->id)
            ->assertRedirect();

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
        $this->actingAs($this->makeAdmin())->get('/categories')->assertOk()->assertDontSee('Temporary');
    }
}
