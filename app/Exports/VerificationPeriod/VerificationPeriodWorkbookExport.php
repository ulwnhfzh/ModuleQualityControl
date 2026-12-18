<?php

namespace App\Exports\VerificationPeriod;

use App\Models\InternalVerificationSchedule;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class VerificationPeriodWorkbookExport implements WithMultipleSheets
{
    private int $tahun;
    private string $company;

    public function __construct(int $tahun, string $company = 'HAMATETSU')
    {
        $this->tahun = $tahun;
        $this->company = $company;
    }

    public function sheets(): array
    {
        $rows = InternalVerificationSchedule::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->orderBy('tool_name')
            ->orderBy('id')
            ->get();

        // Belum ada data: tetap buat satu sheet kosong agar file tetap valid
        if ($rows->isEmpty()) {
            return [new VerificationPeriodExport($this->tahun, $this->company)];
        }

        // Satu sheet per TOOL NAME (nama dirapikan dengan trim)
        $grouped = $rows->groupBy(fn ($item) => trim((string) $item->getAttribute('tool_name')) ?: '-');

        $sheets = [];
        $usedTitles = [];

        foreach ($grouped as $toolName => $group) {
            $title = $this->uniqueTitle($this->safeTitle((string) $toolName), $usedTitles);
            $usedTitles[] = $title;

            $sheets[] = new VerificationPeriodExport(
                $this->tahun,
                $this->company,
                $group->values(),
                $title
            );
        }

        return $sheets;
    }

    // Excel melarang karakter \ / ? * [ ] : pada nama sheet dan maksimal 31 karakter
    private function safeTitle(string $name): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name);
        $clean = trim(preg_replace('/\s+/', ' ', $clean));

        return mb_substr($clean !== '' ? $clean : 'Sheet', 0, 31);
    }

    // Nama sheet tidak boleh sama (Excel tidak membedakan huruf besar/kecil)
    private function uniqueTitle(string $title, array $usedTitles): string
    {
        $lowerUsed = array_map('mb_strtolower', $usedTitles);
        $candidate = $title;
        $counter = 2;

        while (\in_array(mb_strtolower($candidate), $lowerUsed, true)) {
            $suffix = ' ' . $counter++;
            $candidate = mb_substr($title, 0, 31 - mb_strlen($suffix)) . $suffix;
        }

        return $candidate;
    }
}