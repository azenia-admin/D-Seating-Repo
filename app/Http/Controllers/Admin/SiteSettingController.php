<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function editFooter(): View
    {
        return view('admin.settings.footer', [
            'twitter' => SiteSetting::value('social_twitter_url', ''),
            'linkedin' => SiteSetting::value('social_linkedin_url', ''),
            'facebook' => SiteSetting::value('social_facebook_url', ''),
        ]);
    }

    public function updateFooter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'social_twitter_url' => ['nullable', 'url', 'max:1000'],
            'social_linkedin_url' => ['nullable', 'url', 'max:1000'],
            'social_facebook_url' => ['nullable', 'url', 'max:1000'],
        ]);

        SiteSetting::setValue('social_twitter_url', $validated['social_twitter_url'] ?? null);
        SiteSetting::setValue('social_linkedin_url', $validated['social_linkedin_url'] ?? null);
        SiteSetting::setValue('social_facebook_url', $validated['social_facebook_url'] ?? null);

        return redirect()
            ->route('admin.settings.footer.edit')
            ->with('toast_success', 'Footer social links updated.');
    }
}
