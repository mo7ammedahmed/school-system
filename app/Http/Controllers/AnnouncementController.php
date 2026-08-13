<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\ParentAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Admin list: every announcement, published or draft.
     */
    public function index(): Response
    {
        return Inertia::render('Announcements/Index', [
            'announcements' => Announcement::query()
                ->with('author:id,name')
                ->orderByDesc('id')
                ->get(),
            'audiences' => Announcement::AUDIENCES,
        ]);
    }

    /**
     * Publish a new announcement (draft unless the publish flag is set).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'audience' => ['required', 'in:'.implode(',', Announcement::AUDIENCES)],
            'publish' => ['sometimes', 'boolean'],
        ]);

        $published = ! empty($validated['publish']);

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'audience' => $validated['audience'],
            'author_id' => auth()->id(),
            'published_at' => $published ? now() : null,
        ]);

        // A published announcement reaches every parent account — bell plus
        // SMS via their linked guardian phone (delivery log always recorded).
        if ($published) {
            ParentAlerts::announcement($announcement);
        }

        return Redirect::back()->with(
            'success',
            $published ? 'Announcement published.' : 'Announcement saved as a draft.'
        );
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return Redirect::back()->with('success', 'Announcement deleted.');
    }
}
