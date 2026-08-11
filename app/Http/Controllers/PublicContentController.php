<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PublicSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard control over every text block on the public site.
 *
 * The Theme Manager owns the look (colors, uploads, identity, hero, stats);
 * this screen owns the words — the Welcome explore section, the About
 * features, the Programs / Contact copy, the closing CTA and the footer —
 * plus a visibility toggle for each major section. Both screens write to the
 * same key-value store with disjoint key sets, so they never clobber each
 * other and changes apply instantly (no rebuild).
 */
class PublicContentController extends Controller
{
    /**
     * The copy keys this screen manages (validated as nullable strings).
     */
    private const COPY_KEYS = [
        'explore_eyebrow', 'explore_heading', 'explore_description',
        'explore_card_1_eyebrow', 'explore_card_1_title', 'explore_card_1_body',
        'explore_card_2_eyebrow', 'explore_card_2_title', 'explore_card_2_body',
        'explore_card_3_eyebrow', 'explore_card_3_title', 'explore_card_3_body',
        'about_eyebrow', 'about_heading', 'about_description',
        'about_why_eyebrow', 'about_why_heading', 'about_why_description',
        'about_feature_1_title', 'about_feature_1_body',
        'about_feature_2_title', 'about_feature_2_body',
        'about_feature_3_title', 'about_feature_3_body',
        'programs_eyebrow', 'programs_heading', 'programs_description',
        'program_detail_classes_eyebrow', 'program_detail_classes_heading',
        'program_detail_subjects_eyebrow', 'program_detail_subjects_heading',
        'contact_eyebrow', 'contact_heading', 'contact_description',
        'contact_block_heading', 'contact_block_body',
        'cta_eyebrow', 'cta_heading', 'cta_body',
        'footer_about', 'footer_explore_label', 'footer_contact_label',
        'learn_more', 'back_to_home', 'all_programs', 'view_program', 'scroll_cue',
        'curriculum_coming_soon', 'to_be_assigned',
        'form_name', 'form_email', 'form_phone', 'form_grade', 'form_message',
        'program_detail_intro',
    ];

    /**
     * Section visibility toggles — stored as explicit booleans ('1' / '0')
     * because an unchecked checkbox never reaches the server.
     */
    private const TOGGLE_KEYS = [
        'show_hero_stats', 'show_explore_section', 'show_stats_band', 'show_cta_band',
    ];

    /**
     * Welcome-page section order — a list of known sections, stored as CSV.
     */
    private const ORDER_KEYS = ['welcome_section_order'];

    /**
     * Every copy key plus its Arabic ({key}_ar) twin, so the manager can edit
     * each field in both languages.
     */
    private static function copyKeys(): array
    {
        return [...self::COPY_KEYS, ...array_map(fn (string $key) => $key.'_ar', self::COPY_KEYS)];
    }

    /**
     * Show the public content manager screen.
     */
    public function edit(): Response
    {
        $theme = Setting::theme();
        $managed = [...self::copyKeys(), ...self::TOGGLE_KEYS, ...self::ORDER_KEYS];

        return Inertia::render('PublicContent/Edit', [
            'settings' => array_intersect_key($theme, array_flip($managed)),
        ]);
    }

    /**
     * Update public-site copy and section visibility.
     */
    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (self::copyKeys() as $key) {
            $rules[$key] = ['nullable', 'string', 'max:500'];
        }

        // Only the four known welcome sections can appear in the order list.
        $rules['welcome_section_order'] = ['nullable', 'array'];
        $rules['welcome_section_order.*'] = ['in:hero,explore,stats,cta'];

        $validated = $request->validate($rules);

        Setting::setMany(array_intersect_key($validated, array_flip(self::copyKeys())));

        if (isset($validated['welcome_section_order']) && is_array($validated['welcome_section_order'])) {
            // Store the sanitized, deduplicated, hero-first order — same
            // normalization the public site reads back.
            Setting::set('welcome_section_order', implode(',', PublicSite::sectionOrder($validated['welcome_section_order'])));
        }

        // Persist only toggles present in the request — the Public Content form
        // always sends all of them, so unchecking still disables a section, but
        // a partial request (e.g. a test or an API call) never wipes the rest.
        foreach (self::TOGGLE_KEYS as $key) {
            if ($request->has($key)) {
                Setting::set($key, $request->boolean($key));
            }
        }

        return Redirect::route('public-content.edit')
            ->with('success', 'Public content updated. The public site reflects it instantly.');
    }
}
