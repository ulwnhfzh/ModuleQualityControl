<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductionData extends Model
{
    use HasFactory;

    protected $table = 'data_all_produksis';

    protected $fillable = [
        'division', 'category', 'year', 'is_year_template', 'tool_name', 'type', 'size', 'number_seri', 'number_reg',
        'part_name', 'part_number', 'adjustment', 'jan', 'feb', 'mar', 'apr', 'may', 'jun',
        'jul', 'aug', 'sep', 'oct', 'nov', 'dec', 'note',
        'marking', 'mutation_to', 'mutation_from', 'mutation_source_id', 'mutation_month'
    ];

    public const MARKINGS = [
        'new_arrival' => ['New Arrival', '#00B050'],
        'submission' => ['Submission', '#00B0F0'],
        'mutation' => ['Mutation', '#92D050'],
        'before_verification' => ['Before Verification', '#FFFF00'],
        'ng' => ['NG', '#FF0000'],
        'ng_temporary' => ['NG (Use Temporarily)', '#C0504D'],
    ];

    private const MONTHS = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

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

    public function rowColor(): ?string
    {
        if ($this->marking === 'ng_temporary') {
            return self::MARKINGS['ng_temporary'][1];
        }

        if (collect(self::MONTHS)->contains(fn ($month) => $this->resultStatus($month) === 'NG')) {
            return self::MARKINGS['ng'][1];
        }

        if ($this->mutation_to) {
            return (self::MARKINGS[$this->marking] ?? self::MARKINGS['mutation'])[1];
        }

        return self::MARKINGS[$this->marking][1] ?? null;
    }

    public function colorsMonth(int $month): bool
    {
        $stops = $this->mutation_month
            && ! $this->mutation_to
            && $this->rowColor() === self::MARKINGS['mutation'][1];

        return ! $stops || $month <= (int) $this->mutation_month;
    }

    /** Mengembalikan baris yang sekarang memegang alat. */
    public function mutateTo(string $destination, int $month): self
    {
        return DB::transaction(function () use ($destination, $month) {
            $master = ($this->mutation_source_id ? self::find($this->mutation_source_id) : null) ?? $this;
            $copy = self::where('mutation_source_id', $master->id)->first();

            // Alat kembali ke departemen asal
            if ($destination === $master->division) {
                if ($copy) {
                    $latest = $copy->only([...self::MONTHS, 'adjustment', 'note']);
                    $master->fill(array_filter($latest, fn ($value) => $value !== null && $value !== ''));
                    $copy->delete();
                }
                $master->mutation_to = null;
                $master->save();

                return $master;
            }

            $copy ??= $master->replicate();
            $copy->fill([
                'division' => $destination,
                'marking' => 'mutation',
                'mutation_to' => null,
                'mutation_from' => $master->division,
                'mutation_source_id' => $master->id,
                'mutation_month' => $month,
            ])->save();

            $master->update(['mutation_to' => $destination]);

            return $copy;
        });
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