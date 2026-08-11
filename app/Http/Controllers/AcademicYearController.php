<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicYearController extends Controller
{
    /**
     * Academic years with their semesters — one screen manages both.
     */
    public function index(): Response
    {
        return Inertia::render('AcademicYears/Index', [
            'years' => AcademicYear::with(['semesters' => fn ($q) => $q->orderBy('starts_at')])
                ->orderByDesc('start_date')
                ->get(),
        ]);
    }

    /**
     * Create an academic year. The first year becomes the current one.
     */
    public function store(Request $request): RedirectResponse
    {
        // is_current is never accepted on create — the first year is current
        // by rule, and a crafted request must not be able to flip it.
        $validated = $this->validateYear($request, includeCurrent: false);

        // Term presets are a create-time convenience: they auto-create the
        // year's terms with default names and evenly split dates.
        $structure = $request->string('term_structure')->toString() ?: null;
        if ($structure !== null) {
            $request->validate([
                'term_structure' => ['required', Rule::in(['semesters', 'trimesters', 'quarters'])],
            ]);
        }

        $year = AcademicYear::create($validated + [
            'is_current' => AcademicYear::count() === 0,
            'allows_overlap' => $request->boolean('allows_overlap'),
        ]);

        if ($structure !== null) {
            $this->createPresetSemesters($year, $structure);
        }

        return Redirect::route('academics.index')->with('success', 'Academic year created.');
    }

    /**
     * Edit a year; marking it current clears the flag on every other year.
     */
    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $validated = $this->validateYear($request, excludeYearId: $academicYear->id, includeCurrent: true);

        if ($request->boolean('is_current')) {
            AcademicYear::query()->update(['is_current' => false]);
            $validated['is_current'] = true;
        }

        $academicYear->update($validated);

        return $this->redirectAfterSave($request, 'Academic year updated.');
    }

    /**
     * Validate a year's fields and reject any period that overlaps another
     * year already on the calendar (adjacent periods are fine — a year may
     * end exactly the day before the next begins).
     *
     * @return array{name: string, start_date: string, end_date: string, is_current?: bool}
     */
    private function validateYear(Request $request, ?int $excludeYearId = null, bool $includeCurrent = false): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'allows_overlap' => ['sometimes', 'boolean'],
        ];

        if ($includeCurrent) {
            $rules['is_current'] = ['sometimes', 'boolean'];
        }

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request, $excludeYearId) {
            if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                return;
            }

            // A year that explicitly allows overlap is exempt from the
            // calendar-wide no-overlap rule — university-style calendars can
            // run parallel programs with their own periods. When the field is
            // absent (e.g. the dashboard shortcut) the stored value governs,
            // so turning overlap OFF re-applies the rule.
            $allowOverlap = $request->boolean('allows_overlap');
            if ($request->missing('allows_overlap') && $excludeYearId) {
                $allowOverlap = (bool) AcademicYear::whereKey($excludeYearId)->value('allows_overlap');
            }

            if ($allowOverlap) {
                return;
            }

            $start = Carbon::parse($request->string('start_date'));
            $end = Carbon::parse($request->string('end_date'));

            $overlap = AcademicYear::query()
                ->when($excludeYearId, fn ($q) => $q->where('id', '!=', $excludeYearId))
                ->whereDate('start_date', '<=', $end->toDateString())
                ->whereDate('end_date', '>=', $start->toDateString())
                ->exists();

            if ($overlap) {
                $validator->errors()->add('start_date', 'This period overlaps another academic year.');
            }
        });

        return $validator->validate();
    }

    /**
     * Preset term structures: default names for common calendars.
     *
     * @var array<string, list<string>>
     */
    private const TERM_PRESETS = [
        'semesters' => ['First Semester', 'Second Semester'],
        'trimesters' => ['First Term', 'Second Term', 'Third Term'],
        'quarters' => ['Fall Term', 'Winter Term', 'Spring Term', 'Summer Term'],
    ];

    /**
     * Auto-create a year's terms from a preset, splitting the year's date
     * range evenly into adjacent, non-overlapping periods.
     */
    private function createPresetSemesters(AcademicYear $year, string $structure): void
    {
        $names = self::TERM_PRESETS[$structure] ?? [];
        $count = count($names);

        if ($count === 0 || ! $year->start_date || ! $year->end_date) {
            return;
        }

        $start = $year->start_date;
        $end = $year->end_date;
        $totalDays = $start->diffInDays($end);

        // Boundaries at floor(i * total / count) keep the terms adjacent and
        // non-overlapping. Clamped to zero so a very short year (fewer days
        // than terms) never produces an end date before its start — the worst
        // case is zero-length terms, which after_or_equal allows.
        foreach ($names as $i => $name) {
            $termStart = $start->copy()->addDays((int) floor($i * $totalDays / $count));
            $termEndOffset = ($i === $count - 1)
                ? $totalDays
                : max(0, (int) floor(($i + 1) * $totalDays / $count) - 1);
            $termEnd = $start->copy()->addDays($termEndOffset);

            Semester::create([
                'academic_year_id' => $year->id,
                'name' => $name,
                'starts_at' => $termStart->toDateString(),
                'ends_at' => $termEnd->toDateString(),
                'is_active' => false,
            ]);
        }
    }

    /**
     * The dashboard's one-click shortcut should return to the dashboard;
     * the Academics page stays put.
     */
    private function redirectAfterSave(Request $request, string $message): RedirectResponse
    {
        if ($request->input('from') === 'dashboard') {
            return Redirect::route('dashboard')->with('success', $message);
        }

        return Redirect::route('academics.index')->with('success', $message);
    }

    /**
     * Delete an empty year (one without semesters).
     */
    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->semesters()->exists()) {
            return Redirect::route('academics.index')->with(
                'error',
                'Delete its semesters first.',
            );
        }

        $academicYear->delete();

        return Redirect::route('academics.index')->with('success', 'Academic year deleted.');
    }
}
