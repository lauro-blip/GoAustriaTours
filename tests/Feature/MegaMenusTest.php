<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Setting;
use App\Support\MegaMenus;
use App\Support\Menus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin > Menus > Mega menus: headings, chosen / hidden items and side panels of the four dropdowns (App\Support\MegaMenus). */
class MegaMenusTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'a-long-test-password']);
    }

    private function save(array $mega, ?AdminUser $as = null)
    {
        return $this->actingAs($as ?? $this->admin, 'admin')->put('/admin/menus', [
            'header_json' => json_encode(Menus::header()), 'footer_json' => json_encode(Menus::footer()), 'mega_json' => json_encode($mega),
        ]);
    }

    public function test_with_nothing_saved_the_panels_look_as_before(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Top destinations')->assertSee('Map of all destinations')
            ->assertSee('Choose how you travel')->assertSee('Travel by what you love')
            ->assertSee('Talk to a travel specialist')->assertSee('About GoAustriaTours')
            ->assertSee('Terms &amp; Conditions', false);
        $this->actingAs($this->admin, 'admin')->get('/admin/menus')->assertOk()->assertSee('Mega menus')->assertSee('The 4 photo cards');
    }

    public function test_admin_edits_every_panel_and_the_site_follows(): void
    {
        $m = MegaMenus::get();
        $m['destinations']['heading_top'] = 'Where we go most';
        $m['destinations']['top'] = ['innsbruck', 'hallstatt'];
        $m['destinations']['hidden'] = ['graz'];
        $m['destinations']['side'] = 'promo';
        $m['destinations']['promo']['title'] = 'Plan a winter trip';
        $m['vacations']['heading'] = 'Pick your way';
        $m['vacations']['show_side'] = false;
        $m['styles']['hidden'] = ['wine'];
        $m['styles']['promo']['button'] = 'Ask an expert';
        $m['styles']['promo']['url'] = '/contact';
        $m['about']['links'] = [['label' => 'Our story', 'text' => 'Since day one', 'url' => '/about']];
        $m['about']['show_legal'] = false;
        $this->save($m)->assertRedirect('/admin/menus')->assertSessionHas('status');

        $html = $this->get('/journal')->assertOk()->getContent();
        $this->assertStringContainsString('Where we go most', $html);
        $this->assertStringContainsString('Plan a winter trip', $html);
        $this->assertStringNotContainsString('Featured journey', $html);
        $this->assertStringContainsString('Pick your way', $html);
        $this->assertStringNotContainsString('Not sure which way to travel?', $html);
        $this->assertStringNotContainsString('Wine &amp; Gastronomy</b>', $html);   // hidden in the menus (the footer column still lists every style)
        $this->assertStringContainsString('Ask an expert', $html);
        $this->assertStringContainsString('Our story', $html);
        $this->assertStringNotContainsString('Guest stories</b>', $html);
        $this->assertStringNotContainsString('mega-legal', $html);
        $this->assertStringNotContainsString('<span>Graz</span>', $html);
        // Chosen cards come first, in the chosen order.
        $this->assertLessThan(strpos($html, '<b>Hallstatt</b><small>'), strpos($html, '<b>Innsbruck</b><small>'));
    }

    public function test_input_is_cleaned(): void
    {
        $m = MegaMenus::get();
        $m['destinations']['top'] = ['innsbruck', 'atlantis', 'innsbruck', 'vienna', 'salzburg', 'hallstatt', 'melk'];
        $m['destinations']['side'] = 'hack';
        $m['destinations']['promo']['url'] = 'javascript:alert(1)';
        $m['destinations']['heading_top'] = '<script>x</script>Top';
        $m['styles']['hidden'] = ['nope', 'music'];
        $m['about']['links'][] = ['label' => 'Bad', 'text' => '', 'url' => 'javascript:alert(1)'];
        $m['evil'] = ['x' => 1];
        $this->save($m)->assertRedirect();

        $saved = json_decode(Setting::get('menu_mega'), true);
        $this->assertSame(['innsbruck', 'vienna', 'salzburg', 'hallstatt'], $saved['destinations']['top']);
        $this->assertSame('featured', $saved['destinations']['side']);
        $this->assertSame('', $saved['destinations']['promo']['url']);
        $this->assertSame('xTop', $saved['destinations']['heading_top']);
        $this->assertSame(['music'], $saved['styles']['hidden']);
        $this->assertCount(3, $saved['about']['links']);
        $this->assertArrayNotHasKey('evil', $saved);
    }

    public function test_reset_restores_the_original_panels_and_sales_cannot_edit(): void
    {
        $m = MegaMenus::get();
        $m['vacations']['heading'] = 'Changed';
        $this->save($m);
        $this->get('/')->assertSee('Changed');

        $this->actingAs($this->admin, 'admin')->post('/admin/menus/reset')->assertRedirect();
        $this->get('/')->assertSee('Choose how you travel')->assertDontSee('>Changed<', false);

        $sales = AdminUser::create(['name' => 'S', 'email' => 's@example.com', 'password' => 'a-long-test-password', 'role' => 'sales']);
        $m['vacations']['heading'] = 'Sales edit';
        $this->save($m, $sales)->assertForbidden();
        $this->get('/')->assertDontSee('Sales edit');
    }
}
