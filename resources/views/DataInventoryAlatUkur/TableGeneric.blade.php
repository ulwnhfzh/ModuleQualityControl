@php
    $columnWidths = [
        'NO' => 56, 'YEAR' => 76, 'TOOL NAME' => 150, 'NAMA ALAT UKUR' => 160,
        'TYPE' => 84, 'SIZE' => 82, 'NUMBER SERI' => 126, 'NUMBER REG.' => 112,
        'NUMBER REG' => 112, 'PART NAME' => 142, 'PART NUMBER' => 148,
        'PROCESS NAME' => 142, 'STATUS ORDER' => 132, 'MAKER' => 100,
        'DEPT.' => 90, 'SHOP' => 90, 'STATUS NG/OK' => 104,
        'DISTRIBUTION DATE (TO PRODUCTION)' => 164, 'RECEIVED DATE' => 116,
        'RECEIVED DATE 1st' => 116, 'RECEIVED DATE 2nd' => 116, 'RECEIVED DATE 3rd' => 116,
        'DATE CLAIM' => 116, 'TANGGAL' => 116, 'SPP NUMBER' => 142,
        'JGM 1st' => 78, 'JGM 2nd' => 78, 'JGM 3rd' => 78,
        'NOTE' => 168, 'NOTE NG 1st' => 168, 'NOTE NG 2nd' => 168, 'NOTE NG 3rd' => 168,
        'ACTION' => 92, 'PIC' => 90, 'KODE ALAT UKUR' => 136, 'KATEGORI' => 132,
        'STOCK AWAL' => 100, 'STOCK AKHIR' => 100, 'MASUK' => 88, 'KELUAR' => 88,
        'JUMLAH MASUK' => 112, 'JUMLAH KELUAR' => 112, 'QTY (PCS)' => 90,
    ];
    $widths = $sheet['widths'] ?? [];
    $stickyLeft = $sheet['sticky_left'] ?? 1;
    $widthOf = fn ($header) => $widths[$header] ?? ($columnWidths[$header] ?? 112);

    // Posisi kiri (px) untuk kolom yang dibekukan
    $leftOffsets = [];
    $offset = 0;
    foreach ($headers as $i => $header) {
        $leftOffsets[$i] = $offset;
        $offset += $widthOf($header);
    }

    // Susun header bertingkat: tiap sel ditempatkan di kolom kosong pertama, seperti tabel HTML
    $matrix = $sheet['header_matrix'] ?? null;
    $headerRows = [];
    if ($matrix) {
        $occupied = [];
        foreach ($matrix as $r => $cells) {
            $c = 0;
            foreach ($cells as $cell) {
                while (!empty($occupied[$r][$c])) {
                    $c++;
                }
                $rowSpan = $cell['rows'] ?? 1;
                $colSpan = $cell['cols'] ?? 1;
                for ($dr = 0; $dr < $rowSpan; $dr++) {
                    for ($dc = 0; $dc < $colSpan; $dc++) {
                        $occupied[$r + $dr][$c + $dc] = true;
                    }
                }
                $headerRows[$r][] = ['cell' => $cell, 'col' => $c];
                $c += $colSpan;
            }
        }
    }

    // Warna baris SPP mengikuti Excel (OPEN tanpa warna)
    $sppStatusColors = [
        'OPEN' => null,
        'REVISE' => '#FF66FF',
        'CLOSED' => '#00B0F0',
        'CANCEL' => '#FFFF00',
        'PROGRESS' => '#FABF8F',
        'PENDING' => '#B1A0C7',
    ];
@endphp
<p class="mb-2 text-[11px] text-slate-500 sm:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
<div class="w-full min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
<div id="inventory-horizontal-table" class="table-sticky-scroll inventory-table-scroll overflow-x-auto max-w-full w-full min-w-0">
    <table class="inventory-table border-collapse text-xs text-slate-800" style="width: max-content; min-width: 100%; table-layout: fixed;">
        <colgroup>
            @foreach($headers as $header)
                <col style="width: {{ $widthOf($header) }}px">
            @endforeach
            @if(auth()->user()?->role === 'admin')
                <col style="width: 122px">
            @endif
        </colgroup>
        <thead class="bg-blue-600 text-white">
            @if($matrix)
                @foreach($matrix as $r => $cells)
                    <tr>
                        @foreach(($headerRows[$r] ?? []) as $placed)
                            @php
                                $cell = $placed['cell'];
                                $col = $placed['col'] ?? 0;
                                $frozen = $col < ($stickyLeft ?? 1);
                                $stickyStyle = $frozen
                                    ? 'position: sticky; left: ' . ($leftOffsets[$col] ?? 0) . 'px; z-index: 30;'
                                    : '';
                            @endphp
                            <th colspan="{{ $cell['cols'] ?? 1 }}" rowspan="{{ $cell['rows'] ?? 1 }}"
                                style="background-color: {{ $cell['bg'] ?? '#2563EB' }}; {{ $stickyStyle }}"
                                class="whitespace-normal border border-blue-700 px-2 py-2 text-center font-semibold text-white">{{ $cell['text'] ?? '' }}</th>
                        @endforeach
                        @if($r === 0 && ($canEdit ?? false))
                            <th rowspan="{{ count($matrix) }}" class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-center font-semibold text-white">AKSI</th>
                        @endif
                    </tr>
                @endforeach
            @else
                <tr>
                    @foreach($headers as $i => $header)
                        <th class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-left font-semibold text-white"
                            style="{{ $i < ($stickyLeft ?? 1) ? 'position: sticky; left: ' . ($leftOffsets[$i] ?? 0) . 'px; z-index: 30;' : '' }}">{{ $header }}</th>
                    @endforeach
                    @if($canEdit ?? false)
                        <th class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-left font-semibold text-white">AKSI</th>
                    @endif
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $sppStatus = $sheet['route'] === 'spp' ? strtoupper(trim((string) ($row['STATUS SPP'] ?? ''))) : '';
                    $rowStatusColor = $sppStatusColors[$sppStatus] ?? null;
                    $isNgArrival = $sheet['route'] === 'kedatangan'
                        && strtoupper(trim((string) ($row['STATUS NG/OK'] ?? ''))) === 'NG';
                    if ($isNgArrival) {
                        $rowStatusColor = '#FEE2E2';
                    }
                @endphp
                <tr class="hover:bg-slate-50 {{ $rowStatusColor !== null ? 'inventory-status-row' : '' }} {{ $isNgArrival ? 'inventory-ng-row' : '' }}" style="{{ $rowStatusColor !== null ? '--inventory-status-color: ' . $rowStatusColor . ';' : '' }}">
                    @foreach($headers as $i => $header)
                        <td class="whitespace-nowrap border border-slate-200 px-2 py-1"
                            style="{{ $i < $stickyLeft ? 'position: sticky; left: ' . $leftOffsets[$i] . 'px; z-index: 10; background-color: ' . ($rowStatusColor ?? '#FFFFFF') . ';' : '' }}">
                            @if($sheet['route'] === 'spp' && $header === 'SPP NUMBER' && !empty($row['_scan_url']))
                                <button type="button" onclick="showSppScan(@js($row['_scan_url']), @js($row[$header] ?? ''))" class="font-semibold text-blue-700 underline hover:text-blue-900">{{ $row[$header] ?? '' }}</button>
                            @elseif($sheet['route'] === 'kedatangan' && $header === 'RECEIVED DATE' && !empty($row['_distribution_scan_url']))
                                <button type="button" onclick="showSppScan(@js($row['_distribution_scan_url']), @js($row[$header] ?? 'Bukti penerimaan'))" class="font-semibold text-blue-700 underline hover:text-blue-900">{{ $row[$header] ?: 'Lihat scan' }}</button>
                            @elseif($sheet['route'] === 'keluar' && $header === 'TANGGAL' && !empty($row['_keluar_scan_url']))
                                <button type="button" onclick="showSppScan(@js($row['_keluar_scan_url']), @js($row[$header] ?? 'Bukti keluar'))" class="font-semibold text-blue-700 underline hover:text-blue-900">{{ $row[$header] ?: 'Lihat scan' }}</button>
                            @else
                                {{ $row[$header] ?? '' }}
                            @endif
                        </td>
                    @endforeach
                    @if($canEdit)
                        <td class="whitespace-nowrap border border-slate-200 px-2 py-1.5">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('DataInventoryAlatUkur.' . $sheet['route'] . '.edit', $row['_id']) }}" class="inventory-action-button inventory-action-edit">EDIT</a>
                                <form method="POST" action="{{ route('DataInventoryAlatUkur.' . $sheet['route'] . '.destroy', $row['_id']) }}" class="inline-flex" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inventory-action-button inventory-action-delete bg-red-600">HAPUS</button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) + ($canEdit ? 1 : 0) }}" class="px-4 py-8 text-center text-slate-500">
                        <p>Belum ada data untuk ditampilkan.</p>
                        @if($canEdit)
                            <a href="{{ route('DataInventoryAlatUkur.import.form') }}" class="mt-2 inline-flex font-semibold text-blue-700 hover:text-blue-900">Impor data dari Excel</a>
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
</div>

<div class="mt-3">{{ $paginator->links() }}</div>

@if(in_array($sheet['route'], ['spp', 'kedatangan', 'keluar'], true))
    <div id="spp-scan-overlay" style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:3vh 2vw;background:rgba(15,23,42,.42);box-sizing:border-box;">
      <section role="dialog" aria-modal="true" aria-labelledby="spp-scan-title" style="display:flex;flex-direction:column;width:min(94vw,1100px);height:90vh;margin:auto;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 24px 64px rgba(15,23,42,.32);">
        <div style="display:flex;flex:0 0 46px;align-items:center;justify-content:space-between;gap:16px;padding:8px 16px;border-bottom:1px solid #e2e8f0;background:#fff;box-sizing:border-box;">
            <h3 id="spp-scan-title" class="text-sm font-semibold text-slate-800">Pratinjau Dokumen</h3>
            <div style="display:flex;align-items:center;gap:14px;">
                <a id="spp-scan-open" href="about:blank" target="_blank" rel="noopener" style="color:#2563eb;font-size:13px;text-decoration:underline;">Buka di tab baru</a>
                <button type="button" onclick="closeSppScan()" style="font-size:20px;line-height:1;padding:2px 6px;border:0;background:transparent;cursor:pointer;color:#475569;" aria-label="Tutup pratinjau">&times;</button>
            </div>
        </div>
        <iframe id="spp-scan-frame" src="about:blank" title="Pratinjau dokumen" style="display:block;flex:1;width:100%;min-height:0;border:0;background:#f1f5f9;"></iframe>
      </section>
    </div>
    <script>
        function showSppScan(url, sppNumber) {
            document.getElementById('spp-scan-title').textContent = 'Scan - ' + sppNumber;
            document.getElementById('spp-scan-frame').src = url;
            document.getElementById('spp-scan-open').href = url;
            document.getElementById('spp-scan-overlay').style.display = 'flex';
        }
        function closeSppScan() {
            document.getElementById('spp-scan-overlay').style.display = 'none';
            document.getElementById('spp-scan-frame').src = 'about:blank';
        }
    </script>
@endif
