<?php

namespace App\Imports\Verification;

use App\Imports\Shared\SpreadsheetImportHeaders;
use App\Imports\Shared\SpreadsheetInput;
use App\Models\Verification;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class VerificationImport implements ToModel, WithHeadingRow
{
    // Baris ringkasan yang bukan alat (TOTAL, tanda tangan, dll.) dan tidak boleh diimpor
    private const BARIS_BUKAN_ALAT = ['TOTAL', 'GRAND TOTAL', 'APPROVED', 'CHECKED', 'ISSUED'];

    protected string $tahun;
    protected string $mode;
    protected string $company;
    protected int $rowHeader;
    protected array $plannedNissoSchedules = [];
    protected array $initialNissoSchedules = [];

    public function __construct(string $tahun, string $mode, string $company = 'HAMATETSU', int $rowHeader = 1)
    {
        $this->tahun = $tahun;
        $this->mode = $mode;
        $this->company = $company;
        $this->rowHeader = $rowHeader;
    }

    public function headingRow(): int { return $this->rowHeader; }

    public function model(array $row)
    {
        $toolName = trim((string) $this->pick($row, SpreadsheetImportHeaders::TOOL_NAME));
        if ($toolName === '' || in_array(mb_strtoupper($toolName), self::BARIS_BUKAN_ALAT, true)) {
            return null;
        }

        $data = [
            'tool_name' => strtoupper($toolName),
            'tahun'     => $this->tahun,
            'tipe'      => $this->mode,
            'company'   => $this->company,
        ];

        if ($this->mode === 'harian') {
            $data['tanggal'] = SpreadsheetInput::date($row['tanggal'] ?? null, "{$toolName} / tanggal");
            if ($this->company === 'NISSO GIKEN') {
                $this->validateNissoSchedule($data);
            }
            $fields = ['qa_1', 'qa_1_2', 'qa_inc', 'qa_insp', 'ppic_1', 'ppic_2', 'line_scc', 'p1', 'p2', 'p3', 'p5', 'p6', 'p7', 'p8', 'eng'];
            foreach ($fields as $field) {
                $data[$field] = SpreadsheetInput::integer($this->pick($row, $this->aliases($field)), "{$toolName} / {$field}");
            }

            $data['total'] = array_sum([
                $data['qa_1'], $data['qa_1_2'], $data['qa_inc'], $data['qa_insp'],
                $data['ppic_1'], $data['ppic_2'], $data['line_scc'],
                $data['p1'], $data['p2'], $data['p3'], $data['p5'],
                $data['p6'], $data['p7'], $data['p8'], $data['eng']
            ]);
        } else {
            foreach (SpreadsheetInput::MONTH_FIELDS as $i => $month) {
                $data[$month] = SpreadsheetInput::integer($this->pick($row, SpreadsheetImportHeaders::MONTHS[$i]), "{$toolName} / {$month}");
            }

            $data['total'] = array_sum([
                $data['jan'], $data['feb'], $data['mar'], $data['apr'],
                $data['may'], $data['jun'], $data['jul'], $data['aug'],
                $data['sep'], $data['oct'], $data['nov'], $data['dec']
            ]);
        }

        return new Verification($data);
    }

    Private function aliases(string $field): array
    {
        $aliases = [$field, str_replace('_', '', $field)];
        if ($field === 'qa_1_2') {
            $aliases[] = 'qa_12'; // header "QA 1.2" di-slug Laravel menjadi qa_12
        }
        return $aliases;
    }

    private function pick(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }
        return null;
    }

    private function validateNissoSchedule(array $data): void
    {
        if (empty($data['tanggal'])) {
            throw new \RuntimeException("{$data['tool_name']}: tanggal jadwal NISSO GIKEN wajib diisi.");
        }

        $name = strtoupper($data['tool_name']);
        if (!array_key_exists($name, $this->initialNissoSchedules)) {
            $this->initialNissoSchedules[$name] = Verification::query()
                ->where('company', 'NISSO GIKEN')->where('tipe', 'harian')
                ->where('tool_name', $name)->whereNotNull('tanggal')
                ->get(['tahun', 'tanggal'])->map(fn ($record) => ['tahun' => (int) $record->tahun, 'tanggal' => (string) $record->tanggal])->all();
        }
        $existing = $this->initialNissoSchedules[$name];
        $planned = $this->plannedNissoSchedules[$name] ?? [];
        $sameYearCount = count(array_filter($existing, fn ($record) => $record['tahun'] === (int) $this->tahun))
            + count(array_filter($planned, fn ($date) => (int) substr($date, 0, 4) === (int) $this->tahun));
        if ($sameYearCount >= 2) {
            throw new \RuntimeException("{$name}: maksimal dua jadwal NISSO GIKEN per tahun.");
        }

        $proposed = Carbon::parse($data['tanggal'])->startOfDay();
        if ($proposed->year !== (int) $this->tahun) {
            throw new \RuntimeException("{$name}: tahun data harus sama dengan tahun pada tanggal.");
        }
        $dates = array_merge(array_column($existing, 'tanggal'), $planned);
        foreach ($dates as $date) {
            $previous = Carbon::parse($date)->startOfDay();
            $earlier = $proposed->lessThan($previous) ? $proposed : $previous;
            $later = $proposed->greaterThan($previous) ? $proposed : $previous;
            if ($earlier->copy()->addMonthsNoOverflow(6)->greaterThan($later)) {
                throw new \RuntimeException("{$name}: jarak jadwal NISSO GIKEN harus minimal enam bulan.");
            }
        }
        $this->plannedNissoSchedules[$name][] = $data['tanggal'];
    }
}