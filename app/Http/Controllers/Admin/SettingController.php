<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $defaultMargin = (float) Setting::get('default_margin_percent', 0);

        return view('admin.settings.edit', compact('defaultMargin'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        Setting::set('default_margin_percent', $validated['default_margin_percent']);

        return back()->with('status', 'Settings saved successfully.');
    }
}
