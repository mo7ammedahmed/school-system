<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollmentRequest;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    /**
     * Display a listing of enrollments.
     */
    public function index(Request $request): Response
    {
        $enrollments = Enrollment::query()
            ->with([
                'student:id,first_name,last_name,student_number',
                'schoolClass:id,name',
                'semester:id,name,academic_year_id',
                'semester.academicYear:id,name',
            ])
            ->when($request->filled('semester_id'), function ($query) use ($request) {
                $query->where('semester_id', $request->integer('semester_id'));
            })
            ->when($request->filled('school_class_id'), function ($query) use ($request) {
                $query->where('school_class_id', $request->integer('school_class_id'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Enrollments/Index', [
            'enrollments' => $enrollments,
            'filters' => [
                'semester_id' => $request->string('semester_id'),
                'school_class_id' => $request->string('school_class_id'),
                'status' => $request->string('status'),
            ],
            'semesters' => Semester::with('academicYear:id,name')->orderByDesc('id')->get(['id', 'name', 'academic_year_id']),
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Show the form for creating a new enrollment.
     */
    public function create(): Response
    {
        return Inertia::render('Enrollments/Create', $this->formOptions());
    }

    /**
     * Store a newly created enrollment.
     *
     * If a record already exists for this student + semester (e.g. a
     * withdrawn enrollment), reactivate the existing row instead of
     * inserting a duplicate.
     */
    public function store(EnrollmentRequest $request): RedirectResponse
    {
        $existing = Enrollment::where('student_id', $request->integer('student_id'))
            ->where('semester_id', $request->integer('semester_id'))
            ->first();

        if ($existing) {
            $existing->update($request->validated());

            return Redirect::route('enrollments.index')->with('success', 'Enrollment updated.');
        }

        $enrollment = Enrollment::create($request->validated());

        // A new student joined — surface it to the enrollments managers.
        $enrollment->load('student:id,first_name,last_name', 'schoolClass:id,name');
        User::permission('enrollments.manage')->get()->each->notify(new SystemAlertNotification(
            'New enrollment',
            trim((string) $enrollment->student?->full_name).' → '.($enrollment->schoolClass?->name ?? 'Class'),
            route('enrollments.index'),
        ));

        return Redirect::route('enrollments.index')->with('success', 'Enrollment created.');
    }

    /**
     * Show the form for editing the specified enrollment.
     */
    public function edit(Enrollment $enrollment): Response
    {
        return Inertia::render('Enrollments/Edit', [
            'enrollment' => $enrollment->load([
                'student:id,first_name,last_name,student_number',
                'schoolClass:id,name',
                'semester:id,name',
            ]),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the specified enrollment.
     */
    public function update(EnrollmentRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->update($request->validated());

        return Redirect::route('enrollments.index')->with('success', 'Enrollment updated.');
    }

    /**
     * Remove the specified enrollment.
     */
    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $enrollment->delete();

        return Redirect::route('enrollments.index')->with('success', 'Enrollment deleted.');
    }

    /**
     * Shared select options for create/edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'students' => Student::orderBy('first_name')->get(['id', 'first_name', 'last_name', 'student_number']),
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'semesters' => Semester::with('academicYear:id,name')->orderByDesc('id')->get(['id', 'name', 'academic_year_id']),
        ];
    }
}
