<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Quiz;
use App\Models\Semester;
use App\Models\StudentFeePlan;
use App\Models\TimetableEntry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class SemesterController extends Controller
{
    /**
     * Create a semester inside an academic year.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request, includeYear: true);

        if ($request->boolean('is_active')) {
            $this->deactivateOthers();
            $validated['is_active'] = true;
        }

        Semester::create($validated);

        return Redirect::route('academics.index')->with('success', 'Semester created.');
    }

    /**
     * Edit a semester; activating it clears the flag on every other semester.
     */
    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $validated = $this->validated($request, includeYear: false, excludeSemesterId: $semester->id);

        if ($request->boolean('is_active')) {
            $this->deactivateOthers();
            $validated['is_active'] = true;
        }

        $semester->update($validated);

        if ($request->input('from') === 'dashboard') {
            return Redirect::route('dashboard')->with('success', 'Semester updated.');
        }

        return Redirect::route('academics.index')->with('success', 'Semester updated.');
    }

    /**
     * Delete a semester that no record references.
     */
    public function destroy(Semester $semester): RedirectResponse
    {
        if ($semester->is_active) {
            return Redirect::route('academics.index')->with(
                'error',
                'Activate another semester first before deleting this one.',
            );
        }

        $used = Enrollment::where('semester_id', $semester->id)->exists()
            || Grade::where('semester_id', $semester->id)->exists()
            || Attendance::where('semester_id', $semester->id)->exists()
            || Invoice::where('semester_id', $semester->id)->exists()
            || StudentFeePlan::where('semester_id', $semester->id)->exists()
            || TimetableEntry::where('semester_id', $semester->id)->exists()
            || Quiz::where('semester_id', $semester->id)->exists()
            || CourseMaterial::where('semester_id', $semester->id)->exists();

        if ($used) {
            return Redirect::route('academics.index')->with(
                'error',
                'This semester is in use by records and cannot be deleted.',
            );
        }

        $semester->delete();

        return Redirect::route('academics.index')->with('success', 'Semester deleted.');
    }

    /**
     * Validate a semester: its dates must sit inside its academic year, and
     * it must not overlap any other semester of the same year (adjacent
     * periods are fine — one may end the day before the next begins).
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $includeYear, ?int $excludeSemesterId = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        // The year is only ever chosen on create — an update must not be able
        // to relocate a semester into another year (which would skip the
        // within-year and sibling-overlap checks resolved from the model).
        if ($includeYear) {
            $rules['academic_year_id'] = ['required', 'integer', 'exists:academic_years,id'];
        }

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request, $includeYear, $excludeSemesterId) {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }

            $start = Carbon::parse($request->string('starts_at'));
            $end = Carbon::parse($request->string('ends_at'));

            // On update the year is unchanged, so resolve it from the model.
            $yearId = $includeYear
                ? $request->integer('academic_year_id')
                : (int) Semester::whereKey($excludeSemesterId)->value('academic_year_id');

            $year = AcademicYear::find($yearId);
            if (! $year) {
                return;
            }

            $yearStart = $year->start_date?->toDateString();
            $yearEnd = $year->end_date?->toDateString();

            // A year without stored dates is a data problem, not something a
            // new semester should be validated against.
            if (! $yearStart || ! $yearEnd) {
                return;
            }

            if ($start->lt(Carbon::parse($yearStart)) || $end->gt(Carbon::parse($yearEnd))) {
                $validator->errors()->add(
                    'starts_at',
                    "Semester dates must fall inside the academic year ({$yearStart} → {$yearEnd}).",
                );

                return;
            }

            $overlap = Semester::query()
                ->where('academic_year_id', $yearId)
                ->when($excludeSemesterId, fn ($q) => $q->where('id', '!=', $excludeSemesterId))
                ->whereDate('starts_at', '<=', $end->toDateString())
                ->whereDate('ends_at', '>=', $start->toDateString())
                ->exists();

            if ($overlap) {
                $validator->errors()->add('starts_at', 'This period overlaps another semester of the same academic year.');
            }
        });

        return $validator->validate();
    }

    /**
     * Only one semester is active at a time.
     */
    private function deactivateOthers(): void
    {
        Semester::query()->update(['is_active' => false]);
    }
}
