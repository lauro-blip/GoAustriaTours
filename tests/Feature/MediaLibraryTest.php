<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Media;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Admin > Media: grid / list views, search, inline alt text, "In use" badges and bulk actions (download as ZIP, delete). */
class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
        $this->admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'a-long-test-password']);
    }

    private function upload(string $alt): Media
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/media', ['image' => UploadedFile::fake()->image('p.jpg', 1200, 800), 'alt' => $alt])->assertRedirect();

        return Media::where('alt', $alt)->latest('id')->firstOrFail();
    }

    public function test_library_shows_grid_and_list_views_search_and_in_use_badges(): void
    {
        $used = $this->upload('Hallstatt in winter');
        $this->upload('Vienna palace');
        $page = Page::slug('about');
        $page->update(['blocks' => [['type' => 'image_text', 'data' => ['image' => ['ref' => 'media:'.$used->id, 'alt' => 'x']]]]]);

        $this->actingAs($this->admin, 'admin')->get('/admin/media')->assertOk()
            ->assertSee('aria-label="Display mode"', false)
            ->assertSee('Download as ZIP')
            ->assertSee('Delete permanently')
            ->assertSee('Select all on this page')
            ->assertSee('In use')
            ->assertSee(route('admin.pages.edit', $page), false)
            ->assertSee('Vienna palace');

        $this->actingAs($this->admin, 'admin')->get('/admin/media?q=hallstatt')->assertOk()
            ->assertSee('Hallstatt in winter')->assertDontSee('Vienna palace');
    }

    public function test_alt_text_can_be_edited_and_is_required(): void
    {
        $m = $this->upload('Old alt');
        $this->actingAs($this->admin, 'admin')->patch("/admin/media/{$m->id}", ['alt' => 'New alt'])->assertRedirect();
        $this->assertSame('New alt', $m->fresh()->alt);
        $this->actingAs($this->admin, 'admin')->patch("/admin/media/{$m->id}", ['alt' => ''])->assertSessionHasErrors('alt');
    }

    public function test_bulk_delete_removes_the_rows_and_every_file(): void
    {
        $a = $this->upload('One');
        $b = $this->upload('Two');
        $keep = $this->upload('Three');
        $files = array_merge(array_values($a->variants), array_values($b->variants));
        foreach ($files as $f) {
            Storage::disk('public')->assertExists($f);
        }

        $this->actingAs($this->admin, 'admin')->post('/admin/media/bulk', ['action' => 'delete', 'ids' => [$a->id, $b->id]])
            ->assertRedirect()->assertSessionHas('status', '2 images deleted.');

        $this->assertSame([$keep->id], Media::pluck('id')->all());
        foreach ($files as $f) {
            Storage::disk('public')->assertMissing($f);
        }
    }

    public function test_bulk_download_returns_a_zip_and_bad_requests_are_refused(): void
    {
        $a = $this->upload('Salzburg old town');
        $b = $this->upload('Salzburg old town');   // same alt: still two files in the ZIP
        $res = $this->actingAs($this->admin, 'admin')->post('/admin/media/bulk', ['action' => 'download', 'ids' => [$a->id, $b->id]]);
        $res->assertOk()->assertHeader('content-type', 'application/zip');
        $zip = new \ZipArchive();
        $zip->open($res->baseResponse->getFile()->getPathname());
        $this->assertSame(2, $zip->numFiles);
        $zip->close();

        $this->actingAs($this->admin, 'admin')->post('/admin/media/bulk', ['action' => 'delete', 'ids' => []])->assertSessionHasErrors('ids');
        $this->actingAs($this->admin, 'admin')->post('/admin/media/bulk', ['action' => 'rename', 'ids' => [$a->id]])->assertSessionHasErrors('action');
        $this->assertSame(2, Media::count());
    }

    public function test_editors_can_use_the_library_but_sales_cannot(): void
    {
        $m = $this->upload('Keep me');
        $sales = AdminUser::create(['name' => 'S', 'email' => 's@example.com', 'password' => 'a-long-test-password', 'role' => 'sales']);
        $editor = AdminUser::create(['name' => 'E', 'email' => 'e@example.com', 'password' => 'a-long-test-password', 'role' => 'editor']);

        $this->actingAs($sales, 'admin')->get('/admin/media')->assertRedirect();   // screens outside a role redirect with a message
        $this->actingAs($sales, 'admin')->get('/admin/enquiries')->assertOk();
        $this->actingAs($sales, 'admin')->post('/admin/media/bulk', ['action' => 'delete', 'ids' => [$m->id]])->assertForbidden();
        $this->assertSame(1, Media::count());

        $this->actingAs($editor, 'admin')->get('/admin/media')->assertOk();
        $this->actingAs($editor, 'admin')->patch("/admin/media/{$m->id}", ['alt' => 'Edited'])->assertRedirect();
        $this->assertSame('Edited', $m->fresh()->alt);
    }
}
