<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ThemeController extends Controller
{
    private const UPLOADABLE_FIELDS = [
        'logo' => 'theme/logo',
        'hero_image' => 'theme/hero',
        'hero_video' => 'theme/hero',
    ];

    /**
     * Show the theme manager screen.
     */
    public function edit(): Response
    {
        return Inertia::render('Theme/Edit', [
            'settings' => Setting::theme(),
            'assetUrls' => Setting::assetUrls(),
        ]);
    }

    /**
     * Update theme settings (colors, copy, uploads).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:120'],
            'school_tagline' => ['nullable', 'string', 'max:200'],
            'school_phone' => ['nullable', 'string', 'max:30'],
            'school_email' => ['nullable', 'email', 'max:120'],
            'school_address' => ['nullable', 'string', 'max:255'],
            // ZATCA e-invoicing — the registration number switches the invoice
            // QR on; the rate is the VAT percentage on tuition (0 = exempt).
            'vat_registration_number' => ['nullable', 'string', 'max:30'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'welcome_headline_1' => ['nullable', 'string', 'max:60'],
            'welcome_headline_2' => ['nullable', 'string', 'max:60'],
            'welcome_headline_3' => ['nullable', 'string', 'max:60'],
            'welcome_description' => ['nullable', 'string', 'max:500'],
            'stat_students_value' => ['nullable', 'string', 'max:30'],
            'stat_students_label' => ['nullable', 'string', 'max:60'],
            'stat_years_value' => ['nullable', 'string', 'max:30'],
            'stat_years_label' => ['nullable', 'string', 'max:60'],
            'stat_pass_rate_value' => ['nullable', 'string', 'max:30'],
            'stat_pass_rate_label' => ['nullable', 'string', 'max:60'],
            'cta_text' => ['nullable', 'string', 'max:60'],
            // Language + Arabic twins — the public site resolves copy per
            // language; site_language only becomes explicit once saved here.
            'site_language' => ['nullable', 'in:en,ar'],
            'school_name_ar' => ['nullable', 'string', 'max:120'],
            'school_tagline_ar' => ['nullable', 'string', 'max:200'],
            'welcome_headline_1_ar' => ['nullable', 'string', 'max:60'],
            'welcome_headline_2_ar' => ['nullable', 'string', 'max:60'],
            'welcome_headline_3_ar' => ['nullable', 'string', 'max:60'],
            'welcome_description_ar' => ['nullable', 'string', 'max:500'],
            'stat_students_label_ar' => ['nullable', 'string', 'max:60'],
            'stat_years_label_ar' => ['nullable', 'string', 'max:60'],
            'stat_pass_rate_label_ar' => ['nullable', 'string', 'max:60'],
            'cta_text_ar' => ['nullable', 'string', 'max:60'],
            'meta_description_ar' => ['nullable', 'string', 'max:320'],
            'meta_keywords_ar' => ['nullable', 'string', 'max:500'],
            // No svg — uploaded SVGs are served same-origin from /storage and
            // can carry embedded scripts.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hero_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
            // Keep upload limits inside PHP's default post_max_size (8M) so
            // larger files aren't silently rejected by php.ini before validation.
            'hero_video' => ['nullable', 'file', 'mimes:mp4,webm,ogg,mov', 'max:8192'],
        ]);

        // Persist scalar settings. An empty site_language means "Auto (detect
        // from content)" — skip it so the stored value never locks the site.
        if (empty($validated['site_language'])) {
            unset($validated['site_language']);
        }

        // An empty VAT rate means "leave it as it was" (keeps the default of
        // 15% until the school decides); type 0 explicitly for exempt. Uses
        // array_key_exists because the empty-string→null middleware makes
        // isset() useless here.
        if (array_key_exists('vat_rate', $validated) && ($validated['vat_rate'] === '' || $validated['vat_rate'] === null)) {
            unset($validated['vat_rate']);
        }

        $scalar = array_filter($validated, fn ($v) => ! is_object($v) && ! is_array($v));
        unset($scalar['logo'], $scalar['hero_image'], $scalar['hero_video']);

        Setting::setMany($scalar);

        // Persist uploads.
        foreach (self::UPLOADABLE_FIELDS as $field => $directory) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $file = $request->file($field);
            $path = $file->store($directory, 'public');

            if ($path === false) {
                continue;
            }

            $key = $field.'_path';
            $previous = Setting::get($key);
            Setting::set($key, $path);

            // Free the old file so replacements don't leak storage.
            if (is_string($previous) && $previous !== '' && $previous !== $path) {
                Storage::disk('public')->delete($previous);
            }
        }

        return Redirect::route('theme.edit')->with('success', 'Theme settings updated.');
    }
}
