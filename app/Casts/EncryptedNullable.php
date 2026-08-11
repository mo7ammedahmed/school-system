<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Support\Facades\Crypt;

/**
 * Null-safe encrypted string cast for columns that are usually empty.
 *
 * The built-in "encrypted" cast calls decrypt() even for NULL values, which
 * throws a DecryptException on the very first serialization of a row whose
 * column is unset — unusable for a nullable column like national_id. This
 * cast stores/reads the exact same Crypt::encryptString / decryptString
 * envelope (so values are interchangeable with the built-in cast), but treats
 * NULL and empty values as absent instead of attempting to decrypt them.
 */
class EncryptedNullable implements CastsAttributes
{
    /**
     * Decrypt the stored value, mapping absent/legacy values to null.
     */
    public function get($model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            // A value that cannot be decrypted (e.g. restored from a backup
            // without the key) reads as absent rather than 500-ing the page.
            return null;
        }
    }

    /**
     * Encrypt non-empty values; store NULL for empty input.
     */
    public function set($model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [$key => null];
        }

        return [$key => Crypt::encryptString($value)];
    }
}
