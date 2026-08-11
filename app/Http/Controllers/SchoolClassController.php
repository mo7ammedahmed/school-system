<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolClassRequest;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class SchoolClassController extends Controller
{
    /**
     * Display a listing of school classes.
     */
    public function index(Request $request): Response
    {
        $classes = SchoolClass::query()
            ->with('academicYear:id,name')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->string('search').'%');
            })
            ->when($request->filled('academic_year_id'), function ($query) use ($request) {
                $query->where('academic_year_id', $request->integer('academic_year_id'));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('SchoolClasses/Index', [
            'classes' => $classes,
            'filters' => [
                'search' => $request->string('search'),
                'academic_year_id' => $request->string('academic_year_id'),
            ],
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(['id', 'name']),
        ]);
    }

    /**
     * Show the form for creating a new class.
     */
    public function create(): Response
    {
        return Inertia::render('SchoolClasses/Create', [
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created class.
     */
    public function store(SchoolClassRequest $request): RedirectResponse
    {
        SchoolClass::create($request->validated());

        return Redirect::route('classes.index')->with('success', 'Class created.');
    }

    /**
     * Show the form for editing the specified class.
     */
    public function edit(SchoolClass $schoolClass): Response
    {
        return Inertia::render('SchoolClasses/Edit', [
            'class' => $schoolClass->load('academicYear:id,name'),
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(['id', 'name']),
        ]);
    }

    /**
     * Update the specified class.
     */
    public function update(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return Redirect::route('classes.index')->with('success', 'Class updated.');
    }

    /**
     * Remove the specified class.
     */
    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->delete();

        return Redirect::route('classes.index')->with('success', 'Class deleted.');
    }
}
