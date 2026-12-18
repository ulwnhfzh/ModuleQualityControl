<?php

namespace App\Imports\Shared;

class SpreadsheetImportHeaders
{
    public const TOOL_NAME = ['tool_name', 'nama_alat', 'nama_alat_ukur', 'alat_ukur', 'tool'];

    public const TYPE = ['type', 'tool_type', 'tipe'];

    public const MONTHS = [
        ['jan', 'january', 'januari'],
        ['feb', 'february', 'februari'],
        ['mar', 'march', 'maret'],
        ['apr', 'april'],
        ['may', 'mei'],
        ['jun', 'june', 'juni'],
        ['jul', 'july', 'juli'],
        ['aug', 'agu', 'august', 'agustus', 'ags'],
        ['sep', 'september'],
        ['oct', 'okt', 'october', 'oktober'],
        ['nov', 'november'],
        ['dec', 'des', 'december', 'desember'],
    ];

    public const INTERNAL_MONTHLY = [
        self::TOOL_NAME,
        ...self::MONTHS,
        ['qty'],
    ];

    public const EXTERNAL_MONTHLY = [
        self::TOOL_NAME,
        ...self::MONTHS,
        ['qty_set'],
    ];

    // Import kalibrasi eksternal small tool:: qty_set dihitung dari bulan, jadi tidak wajib ada di file
    public const EXTERNAL_SMALL_IMPORT = [
        self::TOOL_NAME,
        ...self::MONTHS,
    ];

    // Tipe verifikasi diisi dari pilihan form (bulanan/harian), bukan dari kolom file,
    // jadi kolom "tipe" tidak lagi diwajibkan ada di file.
    public const VERIFICATION_MONTHLY = [
        self::TOOL_NAME,
        ...self::MONTHS,
    ];
}