<?php

namespace App\Http\Controllers;

use App\Http\Requests\FeePlanRequest;
use App\Models\FeePlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class FeePlanController extends Controller
{
    /**
     * Display a listing of fee plans.
     */
    public function index(Request $request): Response
    {
        $feePlans = FeePlan::query()
            ->withCount('studentFeePlans')
            ->when($request->filled('active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('active'));
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('FeePlans/Index', [
            'feePlans' => $feePlans,
            'filters' => ['active' => $request->string('active')],
        ]);
    }

    /**
     * Show the form for creating a new fee plan.
     */
    public function create(): Response
    {
        return Inertia::render('FeePlans/Create');
    }

    /**
     * Store a newly created fee plan.
     */
    public function store(FeePlanRequest $request): RedirectResponse
    {
        FeePlan::create($request->validated());

        return Redirect::route('fee-plans.index')->with('success', 'Fee plan created.');
    }

    /**
     * Show the form for editing the specified fee plan.
     */
    public function edit(FeePlan $feePlan): Response
    {
        return Inertia::render('FeePlans/Edit', ['feePlan' => $feePlan]);
    }

    /**
     * Update the specified fee plan.
     *
     * Existing assignments keep their snapshot amount; only new assignments
     * pick up the new price.
     */
    public function update(FeePlanRequest $request, FeePlan $feePlan): RedirectResponse
    {
        $feePlan->update($request->validated());

        return Redirect::route('fee-plans.index')->with('success', 'Fee plan updated.');
    }

    /**
     * Remove the specified fee plan.
     */
    public function destroy(FeePlan $feePlan): RedirectResponse
    {
        $feePlan->delete();

        return Redirect::route('fee-plans.index')->with('success', 'Fee plan deleted.');
    }
}
