<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Generates document numbers like PREFIX-YYYYMMDD-0001 (A3).
 * The counter restarts at 0001 every day. It runs inside a transaction with the
 * sequence row locked, so concurrent requests never get the same number.
 */
class NumberGenerator
{
    public static function next(string $prefix, int $digits = 4): string
    {
        return DB::transaction(function () use ($prefix, $digits) {
            $date = now()->format('Ymd');
            $key = "{$prefix}-{$date}";

            DB::table('number_sequences')->insertOrIgnore([
                'sequence_key' => $key,
                'last_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('number_sequences')->where('sequence_key', $key)->lockForUpdate()->first();
            $next = $row->last_value + 1;

            DB::table('number_sequences')->where('id', $row->id)->update([
                'last_value' => $next,
                'updated_at' => now(),
            ]);

            return sprintf('%s-%s-%0'.$digits.'d', $prefix, $date, $next);
        });
    }
}
