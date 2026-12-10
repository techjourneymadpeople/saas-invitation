<?php

namespace App\Support;

class SpreadsheetHelper
{
    /**
     * Cegah CSV/Excel formula injection dengan menambahkan prefix kutip tunggal pada karakter berbahaya.
     */
    public static function escapeFormula(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }
}
