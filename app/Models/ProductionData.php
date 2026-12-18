<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionData extends Model
{
    use HasFactory;

    protected $table = 'data_all_produksis';

    protected $fillable = [
        'division', 'category', 'year', 'is_year_template', 'tool_name', 'type', 'size', 'number_seri', 'number_reg',
        'part_name', 'part_number', 'adjustment', 'jan', 'feb', 'mar', 'apr', 'may', 'jun',
        'jul', 'aug', 'sep', 'oct', 'nov', 'dec', 'note'
    ];

    protected $casts = [
        'year' => 'integer',
        'is_year_template' => 'boolean',
    ];

    public function resultStatus(string $month): ?string
    {
        $value = strtoupper(trim((string) $this->getAttribute($month)));
        if ($value === '') {
            return null;
        }

        if (preg_match('/(^|[^A-Z])NG([^A-Z]|$)/', $value)) {
            return 'NG';
        }
        if (preg_match('/(^|[^A-Z])OK([^A-Z]|$)/', $value)) {
            return 'OK';
        }

        return null;
    }

    public function adjustmentMarkingStyle(): string
    {
        $adjustment = strtoupper(trim((string) $this->adjustment));

        if ($adjustment === '') {
            return '';
        }

        if (str_contains($adjustment, 'PROGRESS')) {
            return 'background-color: #fff2cc; color: #7f6000;';
        }

        if (str_contains($adjustment, 'VERIFIKASI') || str_contains($adjustment, 'KALIBRASI')) {
            return 'background-color: #d9ead3; color: #274e13;';
        }

        return 'background-color: #fce4d6; color: #783f04;';
    }
}
