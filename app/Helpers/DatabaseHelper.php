<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class DatabaseHelper
{
    /**
     * Operator pencarian teks yang kompatibel lintas driver.
     * PostgreSQL bersifat case-sensitive pada LIKE, sehingga memakai ILIKE.
     * MySQL/MariaDB/SQLite tetap memakai LIKE (case-insensitive secara default).
     */
    public static function likeOperator(bool $negate = false): string
    {
        $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $negate ? "not {$operator}" : $operator;
    }

    /**
     * Cast kolom non-teks (mis. integer) ke teks agar bisa dicari dengan LIKE/ILIKE.
     * MySQL/MariaDB memakai CAST(... AS CHAR); PostgreSQL/SQLite memakai CAST(... AS TEXT).
     */
    public static function castToText(string $column): string
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            ? "CAST({$column} AS CHAR)"
            : "CAST({$column} AS TEXT)";
    }
}
