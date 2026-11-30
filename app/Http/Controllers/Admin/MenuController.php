<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\MegaMenus;
use App\Support\Menus;
use Illuminate\Http\Request;

/** Admin > Menus: header menu + button, the four mega menu panels (App\Support\MegaMenus), footer columns, footer texts and links (App\Support\Menus). */
class MenuController extends Controller
{
    public function edit()
    {
        return view('admin.menus', [
            'header' => json_decode((string) old('header_json', json_encode(Menus::header())), true) ?: Menus::header(),
            'footer' => json_decode((string) old('footer_json', json_encode(Menus::footer())), true) ?: Menus::footer(),
            'megaMenus' => json_decode((string) old('mega_json', json_encode(MegaMenus::get())), true) ?: MegaMenus::get(),
            'megaChoices' => MegaMenus::choices(),
            'megaPanels' => MegaMenus::PANELS,
            'choices' => Menus::linkChoices(),
            'headerLabels' => Menus::HEADER_ITEMS,
            'footerLabels' => Menus::FOOTER_COLUMNS,
            'mega' => Menus::MEGA,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate(['header_json' => ['required', 'string', 'max:50000'], 'footer_json' => ['required', 'string', 'max:50000'], 'mega_json' => ['nullable', 'string', 'max:50000']]);
        $header = Menus::cleanHeader((array) json_decode($request->input('header_json'), true));
        $footer = Menus::cleanFooter((array) json_decode($request->input('footer_json'), true));
        Setting::put('menu_header', json_encode($header));
        Setting::put('menu_footer', json_encode($footer));
        if ($request->filled('mega_json')) {
            Setting::put('menu_mega', json_encode(MegaMenus::clean((array) json_decode($request->input('mega_json'), true))));
        }

        return redirect()->route('admin.menus.edit')->with('status', 'Menus saved.');
    }

    public function reset()
    {
        Setting::put('menu_header', null);
        Setting::put('menu_footer', null);
        Setting::put('menu_mega', null);

        return redirect()->route('admin.menus.edit')->with('status', 'Menus and footer reset to the original.');
    }
}
