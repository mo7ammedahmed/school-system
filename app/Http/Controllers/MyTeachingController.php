<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\Semester;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyTeachingController extends Controller
{
    /**
     * Teacher hub: every class + subject this teacher is assigned to teach,
     * with live student / material / quiz counts and quick links into the
     * matching attendance, grades, materials and quizzes screens.
     *
     * Admins see the full teaching map (every assignment), mirroring the
     * other teacher-scoped screens.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $teacher = Teacher::where('user_id', $user->id)->first();
        $isAdmin = $user->hasRole('admin');

        $assignments = ClassSubject::query()
            ->with(['schoolClass:id,name', 'subject:id,name,code'])
            ->when(! $isAdmin, function ($query) use ($teacher) {
                return $query->where('teacher_id', $teacher?->id ?? 0);
            })
            ->orderBy('school_class_id')
            ->orderBy('subject_id')
            ->get();

        $classIds = $assignments->pluck('school_class_id')->unique()->all();

        // One query per stat type instead of per-assignment N+1s.
        $studentCounts = Enrollment::query()
            ->where('status', 'active')
            ->whereIn('school_class_id', $classIds !== [] ? $classIds : [0])
            ->selectRaw('school_class_id, COUNT(DISTINCT student_id) as total')
            ->groupBy('school_class_id')
            ->pluck('total', 'school_class_id');

        $materialCounts = CourseMaterial::query()
            ->selectRaw('school_class_id, subject_id, COUNT(*) as total')
            ->groupBy('school_class_id', 'subject_id')
            ->get()
            ->keyBy(fn ($row) => $row->school_class_id.'-'.$row->subject_id);

        $quizCounts = Quiz::query()
            ->selectRaw('school_class_id, subject_id, COUNT(*) as total')
            ->groupBy('school_class_id', 'subject_id')
            ->get()
            ->keyBy(fn ($row) => $row->school_class_id.'-'.$row->subject_id);

        return Inertia::render('Teaching/Index', [
            'courses' => $assignments->map(function (ClassSubject $assignment) use ($studentCounts, $materialCounts, $quizCounts) {
                $key = $assignment->school_class_id.'-'.$assignment->subject_id;

                return [
                    'class_subject_id' => $assignment->id,
                    'school_class_id' => (int) $assignment->school_class_id,
                    'subject_id' => (int) $assignment->subject_id,
                    'class_name' => $assignment->schoolClass?->name ?? '—',
                    'subject_name' => $assignment->subject?->name ?? '—',
                    'subject_code' => $assignment->subject?->code,
                    'students' => (int) ($studentCounts[$assignment->school_class_id] ?? 0),
                    'materials' => (int) ($materialCounts[$key]->total ?? 0),
                    'quizzes' => (int) ($quizCounts[$key]->total ?? 0),
                ];
            })->values(),
            'teacher_name' => $teacher?->full_name,
            'semester_name' => Semester::active()?->name,
            'can' => [
                'attendance' => $user->can('attendance.manage'),
                'grades' => $user->can('grades.manage'),
                'materials' => $user->can('materials.manage'),
                'quizzes' => $user->can('quizzes.manage'),
                'manage_assignments' => $user->can('class-subjects.manage'),
            ],
        ]);
    }
}
