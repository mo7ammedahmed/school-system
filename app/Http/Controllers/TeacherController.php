<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    /**
     * Display a listing of teachers.
     */
    public function index(Request $request): Response
    {
        $teachers = Teacher::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('first_name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('last_name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('employee_number', 'like', '%'.$request->string('search').'%');
                });
            })
            ->when($request->filled('specialization'), function ($query) use ($request) {
                $query->where('specialization', $request->string('specialization'));
            })
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Teachers/Index', [
            'teachers' => $teachers,
            'filters' => [
                'search' => $request->string('search'),
                'specialization' => $request->string('specialization'),
            ],
            'specializations' => Teacher::query()
                ->whereNotNull('specialization')
                ->distinct()
                ->orderBy('specialization')
                ->pluck('specialization'),
        ]);
    }

    /**
     * Show the form for creating a new teacher.
     */
    public function create(): Response
    {
        return Inertia::render('Teachers/Create', $this->formOptions());
    }

    /**
     * Store a newly created teacher.
     */
    public function store(TeacherRequest $request): RedirectResponse
    {
        $teacher = Teacher::create($request->validated());

        return Redirect::route('teachers.index')->with('success', "Teacher {$teacher->full_name} created.");
    }

    /**
     * Show the form for editing the specified teacher.
     */
    public function edit(Teacher $teacher): Response
    {
        return Inertia::render('Teachers/Edit', [
            'teacher' => $teacher->load('user:id,name'),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the specified teacher.
     */
    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $teacher->update($request->validated());

        return Redirect::route('teachers.index')->with('success', "Teacher {$teacher->full_name} updated.");
    }

    /**
     * Remove the specified teacher.
     */
    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return Redirect::route('teachers.index')->with('success', 'Teacher deleted.');
    }

    /**
     * Shared select options for create/edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'userAccounts' => User::role('teacher')->orderBy('name')->get(['id', 'name', 'email']),
        ];
    }
}
