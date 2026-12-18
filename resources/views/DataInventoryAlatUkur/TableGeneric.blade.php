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
@endphp
<p class="mb-2 text-[11px] text-slate-500 sm:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
<div class="w-full min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
<div id="inventory-horizontal-table" class="table-sticky-scroll inventory-table-scroll overflow-x-auto max-w-full w-full min-w-0">
    <table class="inventory-table border-collapse text-xs text-slate-800" style="width: max-content; min-width: 100%; table-layout: fixed;">
        <colgroup>
            @foreach($headers as $header)
                <col style="width: {{ $columnWidths[$header] ?? 112 }}px">
            @endforeach
            @if(auth()->user()?->role === 'admin')
                <col style="width: 122px">
            @endif
        </colgroup>
        <thead class="bg-slate-100 text-slate-700">
            @if(!empty($sheet['header_groups']))
                @php
                    $groups = $sheet['header_groups'];
                    $groupedColumns = [];
                    foreach ($groups as $group) {
                        foreach (range($group['start'], $group['start'] + $group['span'] - 1) as $columnIndex) {
                            $groupedColumns[] = $columnIndex;
                        }
                    }
                @endphp
                <tr>
                    @foreach($headers as $index => $header)
                        @php
                            $group = collect($groups)->firstWhere('start', $index);
                        @endphp
                        @if($group)
                            <th colspan="{{ $group['span'] }}" class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-center font-bold text-white">{{ $group['label'] }}</th>
                        @elseif(!in_array($index, $groupedColumns, true))
                            <th rowspan="2" class="whitespace-normal border border-blue-200 bg-blue-50 px-2 py-2 text-center font-semibold {{ $index === 0 ? 'sticky left-0 z-20' : '' }}">{{ $header }}</th>
                        @endif
                    @endforeach
                @if($canEdit)
                        <th rowspan="2" class="whitespace-normal border border-blue-200 bg-blue-50 px-2 py-2 text-center font-semibold">AKSI</th>
                    @endif
                </tr>
                <tr>
                    @foreach($headers as $index => $header)
                        @if(in_array($index, $groupedColumns, true))
                            <th class="whitespace-normal border border-blue-200 bg-blue-50 px-2 py-2 text-center font-semibold">{{ $header }}</th>
                        @endif
                    @endforeach
                </tr>
            @else
                <tr>
                    @foreach($headers as $header)
                        <th class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-left font-semibold text-white {{ $loop->first ? 'sticky left-0 z-20' : '' }}">{{ $header }}</th>
                    @endforeach
                    @if($canEdit)
                        <th class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-left font-semibold text-white">AKSI</th>
                    @endif
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $sppStatus = $sheet['route'] === 'spp' ? strtoupper(trim((string) ($row['STATUS SPP'] ?? ''))) : '';
                    $sppStatusColors = [
                        'OPEN' => '#FFFFFF',
                        'REVISE' => '#FF66FF',
                        'CLOSED' => '#95B3D7',
                        'CANCEL' => '#FFFF00',
                        'PROGRESS' => '#FABF8F',
                        'PENDING' => '#B1A0C7',
                    ];
                    $rowStatusColor = $sppStatusColors[$sppStatus] ?? null;
                    $isNgArrival = $sheet['route'] === 'kedatangan'
                        && strtoupper(trim((string) ($row['STATUS NG/OK'] ?? ''))) === 'NG';
                    if ($isNgArrival) {
                        $rowStatusColor = '#FEE2E2';
                    }
                @endphp
                <tr class="hover:bg-slate-50 {{ $rowStatusColor !== null ? 'inventory-status-row' : '' }} {{ $isNgArrival ? 'inventory-ng-row' : '' }}" style="{{ $rowStatusColor !== null ? '--inventory-status-color: ' . $rowStatusColor . ';' : '' }}">
                    @foreach($headers as $header)
                        <td class="whitespace-nowrap border border-slate-200 px-2 py-1 {{ $loop->first ? 'sticky left-0 z-10 bg-white' : '' }}">{{ $row[$header] ?? '' }}</td>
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
