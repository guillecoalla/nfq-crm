<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Numeración correlativa por serie y año (P2026-0001, F2026-0001).
 * Las facturas sólo consumen número al emitirse, para que la serie no tenga huecos.
 */
class Numbering
{
    public static function next(string $series, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return DB::transaction(function () use ($series, $year) {
            $row = DB::table('document_sequences')->where(compact('series', 'year'))->lockForUpdate()->first();
            if (! $row) {
                DB::table('document_sequences')->insert(compact('series', 'year') + ['last_number' => 0]);
                $last = 0;
            } else {
                $last = $row->last_number;
            }
            $n = $last + 1;
            DB::table('document_sequences')->where(compact('series', 'year'))->update(['last_number' => $n]);

            return sprintf('%s%d-%04d', $series, $year, $n);
        });
    }
}
