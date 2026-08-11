<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Privacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class PrivacyController extends Controller
{
    /**
     * Show the PDPL privacy screen — the collection toggle plus a live count
     * of how many national IDs are stored.
     */
    public function edit(): Response
    {
        return Inertia::render('Privacy/Edit', [
            'national_id_collection' => Privacy::nationalIdCollectionEnabled(),
            'stored' => Privacy::storedNationalIds(),
        ]);
    }

    /**
     * Update the national ID collection toggle.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'national_id_collection' => ['sometimes', 'boolean'],
        ]);

        Setting::set('national_id_collection', (bool) ($validated['national_id_collection'] ?? false));

        return Redirect::route('privacy.edit')->with(
            'success',
            'Privacy settings updated.',
        );
    }
}
