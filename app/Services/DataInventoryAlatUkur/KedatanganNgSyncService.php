<?php

namespace App\Services\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Models\DataInventoryAlatUkur\ReturnPleaseUpdate;
use App\Models\DataInventoryAlatUkur\Spp;
use Illuminate\Support\Facades\DB;

class KedatanganNgSyncService
{
    public function sync(Kedatangan $kedatangan): void
    {
        DB::transaction(function () use ($kedatangan): void {
            $sourceKey = 'KEDATANGAN_NG:' . $kedatangan->getKey();
            $return = ReturnPleaseUpdate::firstOrNew(['source_key' => $sourceKey]);
            $isNew = !$return->exists;

            $return->fill([
                'no' => $isNew ? ((int) ReturnPleaseUpdate::max('no')) + 1 : $return->no,
                'tool_name' => $kedatangan->tool_name,
                'type' => $kedatangan->type,
                'size' => $kedatangan->size,
                'number_seri' => $kedatangan->number_seri,
                'number_reg' => $kedatangan->number_reg,
                'part_name' => $kedatangan->part_name,
                'part_number' => $kedatangan->part_number,
                'process_name' => $kedatangan->process_name,
                'status_order' => $kedatangan->status_order,
                'maker' => $kedatangan->maker,
                'received_date_1st' => $kedatangan->received_date,
                'date_claim' => $kedatangan->status_ng_at?->toDateString() ?? now()->toDateString(),
                'shop' => $kedatangan->spp_number
                    ? Spp::where('spp_number', $kedatangan->spp_number)->value('shop')
                    : null,
            ]);

            if ($isNew) {
                $return->jgm = 'NG';
            }

            $return->save();
        });
    }
}
