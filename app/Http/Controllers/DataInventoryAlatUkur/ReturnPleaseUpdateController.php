<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\ReturnPleaseUpdate;

class ReturnPleaseUpdateController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'return_please_update';
    }

    protected function modelClass(): string
    {
        return ReturnPleaseUpdate::class;
    }

    protected function baseQuery()
    {
        return ReturnPleaseUpdate::query();
    }

    protected function defaults(): array
    {
        return [
            'no' => ((int) ReturnPleaseUpdate::max('no')) + 1,
            'received_date_1st' => now()->format('Y-m-d'),
            'date_claim' => now()->format('Y-m-d'),
        ];
    }
}