<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardianRequest;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class GuardianController extends Controller
{
    /**
     * Display a listing of guardians with their child counts.
     */
    public function index(Request $request): Response
    {
        $guardians = Guardian::query()
            ->withCount('students')
            ->with('user:id,name')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('first_name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('last_name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('phone', 'like', '%'.$request->string('search').'%')
                        ->orWhere('email', 'like', '%'.$request->string('search').'%');
                });
            })
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Guardians/Index', [
            'guardians' => $guardians,
            'filters' => ['search' => $request->string('search')],
        ]);
    }

    /**
     * Show the form for creating a new guardian.
     */
    public function create(): Response
    {
        return Inertia::render('Guardians/Create', $this->formOptions());
    }

    /**
     * Store a newly created guardian.
     */
    public function store(GuardianRequest $request): RedirectResponse
    {
        $guardian = Guardian::create($request->validated());

        return Redirect::route('guardians.index')->with('success', "Guardian {$guardian->full_name} created.");
    }

    /**
     * Show the form for editing the specified guardian.
     */
    public function edit(Guardian $guardian): Response
    {
        return Inertia::render('Guardians/Edit', [
            'guardian' => $guardian->load('user:id,name', 'students:id,first_name,last_name,student_number'),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the specified guardian.
     */
    public function update(GuardianRequest $request, Guardian $guardian): RedirectResponse
    {
        $guardian->update($request->validated());

        return Redirect::route('guardians.index')->with('success', "Guardian {$guardian->full_name} updated.");
    }

    /**
     * Remove the specified guardian — unless they have children linked.
     */
    public function destroy(Guardian $guardian): RedirectResponse
    {
        if ($guardian->students()->exists()) {
            return Redirect::route('guardians.index')->with(
                'error',
                'This guardian has children linked — reassign or remove them first.',
            );
        }

        $guardian->delete();

        return Redirect::route('guardians.index')->with('success', 'Guardian deleted.');
    }

    /**
     * Shared select options for create/edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'userAccounts' => User::role('parent')->orderBy('name')->get(['id', 'name', 'email']),
        ];
    }
}
