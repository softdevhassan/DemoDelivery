<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CodeGeneratorService
{
    /**
     * Generate a unique sequential document code in the format AAYYMMDDNNN.
     *
     * Example: TR261101001
     * - AA: 2-letter uppercase entity prefix (e.g., TR, DS, PR, TA, BL, DA, PY)
     * - YY: 2-digit year (e.g., 26)
     * - MM: 2-digit month (e.g., 11)
     * - DD: 2-digit day (e.g., 01)
     * - NNN: 3-digit zero-padded sequence starting at 001 for that entity on that day
     *
     * @param string $prefix 2-letter uppercase prefix (e.g., 'TR', 'BL', 'TA')
     * @param string $table Database table name (e.g., 'trucks', 'bilties')
     * @param string $column Code column name in the database table (defaults to 'code')
     * @param DateTimeInterface|null $date Specific date for code generation, defaults to current date
     * @return string
     */
    public function generate(
        string $prefix,
        string $table,
        string $column = 'code',
        ?DateTimeInterface $date = null
    ): string {
        $prefix = strtoupper(trim($prefix));
        $targetDate = $date ? Carbon::instance($date) : Carbon::now();
        $dateStr = $targetDate->format('ymd'); // 2-digit year, 2-digit month, 2-digit day (e.g., 261101)
        $pattern = $prefix . $dateStr;

        // Query the highest existing code for this prefix and date with lock if in transaction
        $query = DB::table($table)->where($column, 'LIKE', $pattern . '%');
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }
        $latestCode = $query
            ->orderByRaw("LENGTH({$column}) DESC")
            ->orderByDesc($column)
            ->value($column);

        $nextSeq = 1;

        if ($latestCode !== null && is_string($latestCode)) {
            $existingSuffix = substr($latestCode, strlen($pattern));
            if (is_numeric($existingSuffix)) {
                $nextSeq = ((int) $existingSuffix) + 1;
            }
        }

        // Collision-proof loop to guarantee uniqueness in high-concurrency environments
        do {
            $candidate = sprintf('%s%s%03d', $prefix, $dateStr, $nextSeq);
            $exists = DB::table($table)->where($column, $candidate)->exists();
            if (!$exists) {
                return $candidate;
            }
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Static helper for quick generation.
     */
    public static function make(
        string $prefix,
        string $table,
        string $column = 'code',
        ?DateTimeInterface $date = null
    ): string {
        return app(self::class)->generate($prefix, $table, $column, $date);
    }
}
