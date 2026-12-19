<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response as InertiaResponse;

/**
 * The company itself: the name and logo its people's cards show.
 */
class SettingsController extends Controller
{
    use ResolvesCompany;

    public function edit(Request $request): InertiaResponse
    {
        $company = $this->company($request);

        return inertia('company/settings', [
            'company' => [
                'name' => $company->name,
                'industry' => $company->industry,
                'website' => $company->website,
                'logoUrl' => $company->logoUrl(),
                'cardCount' => $company->profiles()->count(),
            ],
        ]);
    }

    /**
     * Rename the company; every card that carries it follows.
     */
    public function update(Request $request): RedirectResponse
    {
        $company = $this->company($request);

        $website = trim((string) $request->input('website'));

        if ($website !== '' && preg_match('#^[a-z][a-z0-9+.-]*://#i', $website) !== 1) {
            $request->merge(['website' => 'https://'.$website]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'industry' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        $company->update($validated);
        $company->profiles()->update(['company_name' => $company->name]);

        return back()->with('status', __('Company details saved.'));
    }

    /**
     * Replace or remove the logo shown on the team's cards.
     */
    public function updateLogo(Request $request): RedirectResponse
    {
        $company = $this->company($request);

        $request->validate([
            'logo' => ['nullable', 'image', 'max:5120'],
            'remove_logo' => ['boolean'],
        ]);

        $file = $request->file('logo');

        if ($file === null && ! $request->boolean('remove_logo')) {
            return back();
        }

        if ($company->logo_path !== null) {
            Storage::disk('public')->delete($company->logo_path);
        }

        $stored = $file?->store('companies', 'public');

        abort_if($stored === false, 500, __('The picture could not be saved.'));

        $company->forceFill(['logo_path' => $stored])->save();

        return back()->with('status', __('Logo saved.'));
    }
}
