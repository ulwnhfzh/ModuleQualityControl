@php 
    $achievementType = $jenis ?? 'verifikasi';
    $achievementTypeLabel = match ($achievementType) {
        'verifikasi_qc2' => 'Verification Internal QC2',
        'kalibrasi' => 'Kalibrasi Internal',
        'kalibrasi_eksternal' => 'External Calibration',
        default => 'Verification Internal',
    };
@endphp

<section class="mt-4 flex flex-col gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-sm font-semibold text-blue-900">Target pencapaian {{ $achievementTypeLabel }} — {{ $company ?? 'HAMATETSU' }}</h2>
        <p class="mt-1 text-xs text-blue-800">Grafik menggunakan data dan target dari jenis List Up yang dipilih.</p>
    </div>
    <a href="{{ route('verifikasi.achievement', ['tahun' => $tahun, 'company' => $company ?? 'HAMATETSU', 'jenis' => $achievementType]) }}" class="inline-flex shrink-0 items-center justify-center rounded bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
        Lihat grafik target pencapaian
    </a>
</section>
