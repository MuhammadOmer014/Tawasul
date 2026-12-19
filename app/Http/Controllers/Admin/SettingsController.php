<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings that apply to the whole platform.
 */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'defaultLocale' => Locales::siteDefault(),
            'locales' => Locales::options(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_locale' => ['required', 'string', Rule::in(array_keys(Locales::SUPPORTED))],
        ]);

        AppSetting::put(Locales::SETTING, $data['default_locale']);

        return back()->with('status', __('Settings saved.'));
    }
}
