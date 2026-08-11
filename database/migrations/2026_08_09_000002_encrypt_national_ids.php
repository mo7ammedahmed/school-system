<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encrypt the national_id columns on students and parents.
 *
 * The models now read these columns through the EncryptedNullable cast, so
 * every stored value must be a Crypt::encryptString envelope (the same
 * format the built-in "encrypted" cast uses). The columns are widened from
 * string(30) to TEXT first — the ciphertext envelope is far longer than the
 * plaintext IDs, and MySQL strict mode would truncate it in place.
 *
 * Named (not anonymous) so the backfill logic is directly invocable in tests.
 */
class EncryptNationalIds extends Migration
{
    /**
     * Tables that carry a national_id column.
     *
     * @var list<string>
     */
    private const TABLES = ['students', 'parents'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->text('national_id')->nullable()->change();
            });

            DB::table($table)
                ->whereNotNull('national_id')
                ->orderBy('id')
                ->select('id', 'national_id')
                ->chunkById(200, function ($rows) use ($table) {
                    foreach ($rows as $row) {
                        $value = trim((string) $row->national_id);

                        DB::table($table)->where('id', $row->id)->update([
                            'national_id' => $value === ''
                                ? null
                                : Crypt::encryptString($value),
                        ]);
                    }
                });
        }
    }

    /**
     * Reverse the migrations: restore the plaintext values and the original
     * string(30) definition.
     */
    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::table($table)
                ->whereNotNull('national_id')
                ->orderBy('id')
                ->select('id', 'national_id')
                ->chunkById(200, function ($rows) use ($table) {
                    foreach ($rows as $row) {
                        try {
                            $plain = Crypt::decryptString((string) $row->national_id);
                        } catch (Throwable) {
                            continue; // already plaintext — nothing to restore
                        }

                        DB::table($table)->where('id', $row->id)->update([
                            'national_id' => $plain,
                        ]);
                    }
                });

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('national_id', 30)->nullable()->change();
            });
        }
    }
}
