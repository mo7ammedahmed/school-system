<?php

namespace App\Support;

use App\Models\Guardian;
use App\Models\Setting;
use App\Models\Student;

/**
 * PDPL compliance helpers — the Saudi Personal Data Protection Law frames
 * national ID collection as an activity the school should be able to switch
 * off and account for.
 *
 * The single source of truth for whether the school is currently collecting
 * national IDs is the `national_id_collection` site setting (default: on).
 * The stored-ID counts are what the admin banner and Privacy screen show, so
 * the school always knows how much personal data it is holding even after it
 * stops collecting more.
 */
class Privacy
{
    /**
     * Is the school currently collecting national IDs on new/edited records?
     */
    public static function nationalIdCollectionEnabled(): bool
    {
        return (bool) Setting::get('national_id_collection', true);
    }

    /**
     * How many national IDs are stored right now, per record type and total.
     *
     * Works on the raw column — a stored ID is any non-NULL value (ciphertext
     * or not), so the count never requires decrypting anything.
     *
     * @return array{students: int, guardians: int, total: int}
     */
    public static function storedNationalIds(): array
    {
        $students = Student::query()->whereNotNull('national_id')->count();
        $guardians = Guardian::query()->whereNotNull('national_id')->count();

        return [
            'students' => $students,
            'guardians' => $guardians,
            'total' => $students + $guardians,
        ];
    }
}
