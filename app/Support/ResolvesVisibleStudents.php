<?php

namespace App\Support;

use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Resolves the students a user may act on: the student themself, else a
 * parent's linked children, else nobody.
 *
 * Shared by the finance, attendance and grades controllers so the ownership
 * rule exists in exactly one place instead of a per-controller copy.
 */
trait ResolvesVisibleStudents
{
    /**
     * IDs of the students the current user may see / pay for.
     *
     * @return list<int>
     */
    private function visibleStudentIds(): array
    {
        return $this->visibleStudents()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The students the current user may see / pay for.
     *
     * @return Collection<int, Student>
     */
    private function visibleStudents(): Collection
    {
        $user = auth()->user();

        $student = Student::where('user_id', $user->id)->first();

        if ($student) {
            return collect([$student]);
        }

        $guardian = Guardian::where('user_id', $user->id)->first();

        return $guardian?->students()->orderBy('first_name')->get() ?? collect();
    }

    /**
     * The first visible student (or null when the user has no linked student).
     */
    private function visibleStudent(): ?Student
    {
        return $this->visibleStudents()->first();
    }
}
