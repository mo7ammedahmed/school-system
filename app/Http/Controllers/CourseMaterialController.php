<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\CourseMaterial;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseMaterialController extends Controller
{
    private const ALLOWED_MIMES = 'jpg,jpeg,png,webp,gif,mp4,webm,ogg,mov,pdf,doc,docx,ppt,pptx,xls,xlsx';

    /**
     * Teacher/admin management list (scoped to what the teacher teaches).
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $teacher = Teacher::where('user_id', $user->id)->first();

        $materials = CourseMaterial::query()
            ->with([
                'subject:id,name',
                'schoolClass:id,name',
                'semester:id,name',
                'teacher:id,first_name,last_name',
            ])
            ->when(! $user->hasRole('admin'), function ($q) use ($teacher) {
                // A teacher-role user with no linked Teacher record sees
                // nothing — never the whole system.
                return $teacher ? $this->scopeToPairs($q, $teacher->teachingPairs()) : $q->whereRaw('1 = 0');
            })
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('CourseMaterials/Index', [
            'materials' => $materials,
            'filters' => [
                'school_class_id' => $request->string('school_class_id'),
                'subject_id' => $request->string('subject_id'),
            ],
            'classes' => $this->scopeClasses(),
            'subjects' => $this->scopeSubjects(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('CourseMaterials/Create', [
            'pairs' => $this->scopePairs(),
            'semesters' => $this->semesters(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            // Keep inside PHP's default post_max_size (8M) so php.ini doesn't
            // silently reject larger files before validation can fire.
            'file' => ['required', 'file', 'mimes:'.self::ALLOWED_MIMES, 'max:8192'],
        ]);

        $this->authorizeScope((int) $validated['school_class_id'], (int) $validated['subject_id']);

        $file = $request->file('file');
        $path = $file->store('materials', 'local');

        if ($path === false) {
            return Redirect::back()->with('error', 'Could not save the file. Please try again.');
        }

        CourseMaterial::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => CourseMaterial::typeFor($file->getMimeType() ?? 'application/octet-stream'),
            'subject_id' => $validated['subject_id'],
            'school_class_id' => $validated['school_class_id'],
            'semester_id' => $validated['semester_id'] ?? null,
            'teacher_id' => Teacher::where('user_id', auth()->id())->value('id'),
        ]);

        return Redirect::route('materials.index')->with('success', 'Material uploaded.');
    }

    public function edit(CourseMaterial $material): Response
    {
        $this->authorizeScope($material->school_class_id, $material->subject_id);

        return Inertia::render('CourseMaterials/Edit', [
            'material' => $material->load('subject:id,name', 'schoolClass:id,name', 'semester:id,name'),
            'pairs' => $this->scopePairs(),
            'semesters' => $this->semesters(),
        ]);
    }

    public function update(Request $request, CourseMaterial $material): RedirectResponse
    {
        $this->authorizeScope($material->school_class_id, $material->subject_id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'file' => ['nullable', 'file', 'mimes:'.self::ALLOWED_MIMES, 'max:8192'],
        ]);

        $this->authorizeScope((int) $validated['school_class_id'], (int) $validated['subject_id']);

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'school_class_id' => $validated['school_class_id'],
            'subject_id' => $validated['subject_id'],
            'semester_id' => $validated['semester_id'] ?? null,
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('materials', 'local');

            if ($path !== false) {
                Storage::disk('local')->delete($material->file_path);
                $data['file_path'] = $path;
                $data['file_name'] = $file->getClientOriginalName();
                $data['file_type'] = CourseMaterial::typeFor($file->getMimeType() ?? 'application/octet-stream');
            }
        }

        $material->update($data);

        return Redirect::route('materials.index')->with('success', 'Material updated.');
    }

    public function destroy(CourseMaterial $material): RedirectResponse
    {
        $this->authorizeScope($material->school_class_id, $material->subject_id);

        Storage::disk('local')->delete($material->file_path);
        $material->delete();

        return Redirect::back()->with('success', 'Material deleted.');
    }

    /**
     * Student library — only materials for classes the student is enrolled in.
     */
    public function library(Request $request): Response
    {
        $student = Student::where('user_id', auth()->id())->first();
        $classIds = $student?->enrolledClassIds() ?? [];

        $materials = CourseMaterial::query()
            ->with(['subject:id,name', 'schoolClass:id,name', 'semester:id,name', 'teacher:id,first_name,last_name'])
            ->when($classIds !== [], fn ($q) => $q->whereIn('school_class_id', $classIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('CourseMaterials/Library', [
            'materials' => $materials,
            'filters' => ['subject_id' => $request->string('subject_id')],
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Authorized file stream — the only way the file ever leaves the server.
     * The stored file itself is on the local disk, never web-accessible.
     */
    public function download(CourseMaterial $material): StreamedResponse
    {
        $this->authorizeAccess($material);

        return Storage::disk('local')->download($material->file_path, $material->file_name);
    }

    // ---------- scope helpers ----------

    /**
     * Teachers may only work with class+subject pairs they actually teach.
     */
    private function authorizeScope(int $schoolClassId, int $subjectId): void
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        abort_if(! $teacher || ! $teacher->teaches($schoolClassId, $subjectId), 403, 'You can only manage materials for classes you teach.');
    }

    private function authorizeAccess(CourseMaterial $material): void
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();
        if ($teacher && ($teacher->id === $material->teacher_id || $teacher->teaches($material->school_class_id, $material->subject_id))) {
            return;
        }

        $student = Student::where('user_id', $user->id)->first();
        if ($student && in_array($material->school_class_id, $student->enrolledClassIds(), true)) {
            return;
        }

        abort(403, 'You are not allowed to download this material.');
    }

    private function scopeToPairs($query, array $pairs)
    {
        if ($pairs === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($pairs) {
            foreach ($pairs as $pair) {
                $q->orWhere(fn ($w) => $w
                    ->where('school_class_id', $pair['school_class_id'])
                    ->where('subject_id', $pair['subject_id']));
            }
        });
    }

    /**
     * Class+subject pairs available to the current user (teacher scope).
     *
     * @return Collection<int, array{school_class_id: int, subject_id: int, class_name: string, subject_name: string}>
     */
    private function scopePairs(): Collection
    {
        $user = auth()->user();

        $query = ClassSubject::query()
            ->whereNotNull('subject_id')
            ->with(['schoolClass:id,name', 'subject:id,name']);

        if (! $user->hasRole('admin')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if (! $teacher) {
                return collect();
            }
            $query->where('teacher_id', $teacher->id);
        }

        return $query->get()->map(fn (ClassSubject $cs) => [
            'school_class_id' => (int) $cs->school_class_id,
            'subject_id' => (int) $cs->subject_id,
            'class_name' => $cs->schoolClass?->name ?? 'Unknown class',
            'subject_name' => $cs->subject?->name ?? 'Unknown subject',
        ])->values();
    }

    /**
     * Distinct classes available to the current user.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function scopeClasses(): Collection
    {
        return $this->scopePairs()
            ->unique('school_class_id')
            ->map(fn ($pair) => ['id' => $pair['school_class_id'], 'name' => $pair['class_name']])
            ->values();
    }

    /**
     * Distinct subjects available to the current user.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function scopeSubjects(): Collection
    {
        return $this->scopePairs()
            ->unique('subject_id')
            ->map(fn ($pair) => ['id' => $pair['subject_id'], 'name' => $pair['subject_name']])
            ->values();
    }

    /**
     * Semesters for the form (active first).
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function semesters(): Collection
    {
        return Semester::query()
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'name']);
    }
}
