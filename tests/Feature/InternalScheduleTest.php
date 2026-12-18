<?php

namespace Tests\Feature;

use App\Exports\Calibration\InternalExport;
use App\Models\Internal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_index_filters_schedules_by_company_and_exposes_company_dropdown(): void
    {
        Internal::create([
            'tool_name' => 'HAMATETSU ONLY',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'jan' => 1,
            'qty' => 1,
        ]);
        Internal::create([
            'tool_name' => 'NISSHO ONLY',
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'feb' => 1,
            'qty' => 1,
        ]);

        $this->get(route('internal.index', ['tahun' => 2026, 'company' => 'NISSO GIKEN']))
            ->assertOk()
            ->assertSee('value="NISSO GIKEN" selected', false)
            ->assertSee('NISSHO GIKEN')
            ->assertSee('NISSHO ONLY')
            ->assertSee('Total 1 jadwal')
            ->assertDontSee('HAMATETSU ONLY');
    }

    public function test_internal_excel_export_is_scoped_to_the_selected_company(): void
    {
        Internal::create([
            'tool_name' => 'HAMATETSU ONLY',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'jan' => 1,
            'qty' => 1,
        ]);
        Internal::create([
            'tool_name' => 'NISSHO ONLY',
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'feb' => 1,
            'qty' => 1,
        ]);

        $export = new InternalExport('2026', 'NISSO GIKEN');

        $rows = $export->collection();

        $this->assertSame('NISSHO ONLY', $rows->first()[1]);
        $this->assertCount(2, $rows);
    }

    public function test_internal_excel_export_shows_zero_totals_when_no_schedules_exist(): void
    {
        $rows = (new InternalExport('2026', 'HAMATETSU'))->collection();

        $this->assertSame(['TOTAL', '', ...array_fill(0, 13, 0)], $rows->last());
    }

    public function test_internal_excel_export_shows_zero_for_empty_month_cells(): void
    {
        Internal::create([
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'jan' => 3,
            'qty' => 3,
        ]);

        $row = (new InternalExport('2026', 'HAMATETSU'))->collection()->first();

        $this->assertSame([3, ...array_fill(0, 11, 0)], array_slice($row, 2, 12));
    }
}
