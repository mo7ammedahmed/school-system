<?php

namespace App\Http\Controllers;

use App\Http\Requests\LeadRequest;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public const STATUSES = ['new', 'contacted', 'converted', 'closed'];

    /**
     * Store a new lead from the public welcome page.
     */
    public function store(LeadRequest $request): RedirectResponse
    {
        $lead = Lead::create($request->validated());

        // Ping the admins' bells the moment a lead lands from the welcome page.
        User::permission('leads.manage')->get()->each->notify(new SystemAlertNotification(
            'New enrollment lead',
            trim($lead->name.' — '.$lead->email.($lead->phone ? ' · '.$lead->phone : '')),
            route('leads.index'),
        ));

        return Redirect::back()->with('success', 'Thank you! Your enrollment request has been received — we will contact you soon.');
    }

    /**
     * Admin pipeline: every lead captured from the welcome page.
     */
    public function index(Request $request): Response
    {
        $leads = Lead::query()
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Leads/Index', [
            'leads' => $leads,
            'filters' => ['status' => $request->string('status', '')->toString()],
            'statuses' => self::STATUSES,
            'counts' => [
                'new' => Lead::where('status', 'new')->count(),
                'contacted' => Lead::where('status', 'contacted')->count(),
                'converted' => Lead::where('status', 'converted')->count(),
                'closed' => Lead::where('status', 'closed')->count(),
                'total' => Lead::count(),
            ],
        ]);
    }

    /**
     * Move a lead along the pipeline.
     */
    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
        ]);

        $lead->update($validated);

        return Redirect::back()->with('success', 'Lead marked as '.$validated['status'].'.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $lead->delete();

        return Redirect::back()->with('success', 'Lead deleted.');
    }
}
