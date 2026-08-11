<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubjectRequest;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    /**
     * Display a listing of subjects.
     */
    public function index(Request $request): Response
    {
        $subjects = Subject::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('code', 'like', '%'.$request->string('search').'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Subjects/Index', [
            'subjects' => $subjects,
            'filters' => ['search' => $request->string('search')],
        ]);
    }

    /**
     * Show the form for creating a new subject.
     */
    public function create(): Response
    {
        return Inertia::render('Subjects/Create');
    }

    /**
     * Store a newly created subject.
     */
    public function store(SubjectRequest $request): RedirectResponse
    {
        Subject::create($request->validated());

        return Redirect::route('subjects.index')->with('success', 'Subject created.');
    }

    /**
     * Show the form for editing the specified subject.
     */
    public function edit(Subject $subject): Response
    {
        return Inertia::render('Subjects/Edit', ['subject' => $subject]);
    }

    /**
     * Update the specified subject.
     */
    public function update(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        return Redirect::route('subjects.index')->with('success', 'Subject updated.');
    }

    /**
     * Remove the specified subject.
     */
    public function destroy(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return Redirect::route('subjects.index')->with('success', 'Subject deleted.');
    }
}
