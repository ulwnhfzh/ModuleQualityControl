<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Spp;

class SppController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'spp';
    }

    protected function modelClass(): string
    {
        return Spp::class;
    }

    protected function baseQuery()
    {
        return Spp::query();
    }

    protected function defaults(): array
    {
        return ['year' => (int) date('Y'), 'status_spp' => 'OPEN'];
    }
}
