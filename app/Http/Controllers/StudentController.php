<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    /**
     * Display a listing of students.
     */
    public function index(Request $request): Response
    {
        $students = Student::query()
            ->with(['guardian:id,first_name,last_name'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('first_name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('last_name', 'like', '%'.$request->string('search').'%')
                        ->orWhere('student_number', 'like', '%'.$request->string('search').'%');
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Students/Index', [
            'students' => $students,
            'filters' => [
                'search' => $request->string('search'),
                'status' => $request->string('status'),
            ],
        ]);
    }

    /**
     * Show the form for creating a new student.
     */
    public function create(): Response
    {
        return Inertia::render('Students/Create', $this->formOptions());
    }

    /**
     * Store a newly created student.
     */
    public function store(StudentRequest $request): RedirectResponse
    {
        $student = Student::create($request->validated());

        return Redirect::route('students.index')->with('success', "Student {$student->full_name} created.");
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Student $student): Response
    {
        return Inertia::render('Students/Edit', [
            'student' => $student->load(['guardian:id,first_name,last_name', 'user:id,name']),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return Redirect::route('students.index')->with('success', "Student {$student->full_name} updated.");
    }

    /**
     * Remove the specified student.
     */
    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return Redirect::route('students.index')->with('success', 'Student deleted.');
    }

    /**
     * Shared select options for create/edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'guardians' => Guardian::orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'userAccounts' => User::role('student')->orderBy('name')->get(['id', 'name', 'email']),
        ];
    }
}
