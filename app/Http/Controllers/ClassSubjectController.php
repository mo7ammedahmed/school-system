<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ClassSubjectController extends Controller
{
    /**
     * All class ↔ subject ↔ teacher assignments, filterable by class.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('ClassSubjects/Index', [
            'assignments' => ClassSubject::query()
                ->with([
                    'schoolClass:id,name',
                    'subject:id,name,code',
                    'teacher:id,first_name,last_name',
                ])
                ->when($request->filled('school_class_id'), function ($query) use ($request) {
                    $query->where('school_class_id', $request->integer('school_class_id'));
                })
                ->orderBy('school_class_id')
                ->orderBy('subject_id')
                ->get(),
            'filters' => ['school_class_id' => $request->string('school_class_id')],
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name', 'code']),
            'teachers' => Teacher::orderBy('first_name')->get(['id', 'first_name', 'last_name']),
        ]);
    }

    /**
     * Assign a subject (and optionally a teacher) to a class.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
        ]);

        $already = ClassSubject::where('school_class_id', $validated['school_class_id'])
            ->where('subject_id', $validated['subject_id'])
            ->exists();

        if ($already) {
            return Redirect::route('class-subjects.index')->with(
                'error',
                'That subject is already assigned to this class.',
            );
        }

        try {
            ClassSubject::create($validated);
        } catch (QueryException) {
            // A concurrent request may have slipped past the pre-check —
            // the unique index turns that race into the same friendly message.
            return Redirect::route('class-subjects.index')->with(
                'error',
                'That subject is already assigned to this class.',
            );
        }

        return Redirect::route('class-subjects.index')->with('success', 'Subject assigned to class.');
    }

    /**
     * Remove an assignment — unless grades or the timetable reference it.
     */
    public function destroy(ClassSubject $classSubject): RedirectResponse
    {
        if ($classSubject->grades()->exists() || TimetableEntry::where('class_subject_id', $classSubject->id)->exists()) {
            return Redirect::route('class-subjects.index')->with(
                'error',
                'This assignment is in use by grades or the timetable.',
            );
        }

        $classSubject->delete();

        return Redirect::route('class-subjects.index')->with('success', 'Assignment removed.');
    }
}
