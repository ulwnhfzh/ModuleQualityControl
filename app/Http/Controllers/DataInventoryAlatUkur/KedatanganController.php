<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Kedatangan;

class KedatanganController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'kedatangan';
    }

    protected function modelClass(): string
    {
        return Kedatangan::class;
    }

    protected function baseQuery()
    {
        return Kedatangan::query();
    }

    protected function defaults(): array
    {
        return [
            'no' => ((int) Kedatangan::max('no')) + 1,
            'received_date' => now()->format('Y-m-d'),
        ];
    }
}