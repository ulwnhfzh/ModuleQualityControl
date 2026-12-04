<?php

return [
    'sheets' => [
        'ANAK TIMBANGAN', 'BALL ANVIL', 'BASE', 'BLADE MM', 'BLOCK GAUGE', 'CALIPER',
        'CHAMPER GAUGE', 'DEPTH CALIPER', 'DISC MICROMETER', 'GEAR TOOTH MICROMETER',
        'HEIGHT GAUGE', 'HEIGHT MASTER', 'HOLETESTER', 'INSIDE CALIPER', 'INSIDE DC',
        'INSIDE MM', 'JIG GAUGE', 'MODUL SH', 'OUTSIDE MM', 'PIN GAUGE', 'PLUGE GAUGE',
        'POINT MM', 'RADIUS GAUGE', 'RING GAUGE', 'RING MASTER', 'SNAPE GAUGE',
        'SNAPE METER', 'SPLINE MM', 'TAPER ARBOR', 'THREAD PLUGE GAUGE',
        'THREAD RING GAUGE', 'TIMBANGAN',
    ],
    // nama di database (kiri) -> nama sheet standar (kanan)
    'aliases' => [
        'MODUL'             => 'MODUL SH',
        'SANPE GAUGE'       => 'SNAPE GAUGE',
        'TAPPER ARBOR'      => 'TAPER ARBOR',
        'SPLINE MICROMETER' => 'SPLINE MM',
    ],

    // Default sesuai sheet Excel; admin dapat mengatur jumlah dan rentangnya per bulan.
    'default_week_ranges' => [
        [1, 8],
        [9, 15],
        [16, 22],
        [23, 31],
    ],

    'default_week_ranges_by_company' => [
        'NISSO GIKEN' => [
            [1, 5],
            [6, 12],
            [13, 19],
            [20, 26],
            [27, 31],
        ],
    ],
];