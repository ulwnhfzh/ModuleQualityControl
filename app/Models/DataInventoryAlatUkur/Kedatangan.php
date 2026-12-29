<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;
use App\Services\DataInventoryAlatUkur\KedatanganNgSyncService;

class Kedatangan extends Model
{
    protected $table = 'kedatangan';

    protected $fillable = [
        'no', 'received_date', 'spp_number', 'tool_name', 'type', 'size', 'number_seri',
        'number_reg', 'part_name', 'part_number', 'process_name', 'status_order', 'maker', 'source_key',
        'dept', 'status_ng_ok', 'status_ng_at', 'distribution_date', 'distribution_scan_path', 'note',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $kedatangan): void {
            $newStatus = strtoupper(trim((string) $kedatangan->status_ng_ok));
            $oldStatus = strtoupper(trim((string) $kedatangan->getOriginal('status_ng_ok')));

            if ($newStatus === 'NG' && $oldStatus !== 'NG') {
                $kedatangan->status_ng_at = now();
            }
        });

        static::saved(function (self $kedatangan): void {
            if (strtoupper(trim((string) $kedatangan->status_ng_ok)) === 'NG') {
                app(KedatanganNgSyncService::class)->sync($kedatangan);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'status_ng_at' => 'datetime',
            'distribution_date' => 'date',
        ];
    }

    public function getDistributionScanUrlAttribute(): ?string
    {
        return $this->distribution_scan_path
            ? route('DataInventoryAlatUkur.kedatangan.scan', $this)
            : null;
    }
}
