<?php

namespace Tests\Feature;

use App\Exports\InternalExport;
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

        $this->assertSame(['NISSHO ONLY'], $export->collection()->pluck('tool_name')->all());
    }
}
