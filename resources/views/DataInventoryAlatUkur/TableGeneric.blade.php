<p class="mb-2 text-[11px] text-slate-500 sm:hidden">Geser tabel ke samping untuk melihat semua kolom.</p>
<div class="inventory-table-scroll overflow-x-auto overscroll-x-contain rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="inventory-table w-max min-w-full border-collapse text-xs text-slate-800">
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
                        @php($group = collect($groups)->firstWhere('start', $index))
                        @if($group)
                            <th colspan="{{ $group['span'] }}" class="whitespace-nowrap border border-slate-300 bg-emerald-600 px-2 py-2 text-center font-bold text-white">{{ $group['label'] }}</th>
                        @elseif(!in_array($index, $groupedColumns, true))
                            <th rowspan="2" class="whitespace-nowrap border border-slate-300 bg-amber-100 px-2 py-2 text-center font-semibold {{ $index === 0 ? 'sticky left-0 z-20' : '' }}">{{ $header }}</th>
                        @endif
                    @endforeach
                @if($canEdit)
                        <th rowspan="2" class="whitespace-nowrap border border-slate-300 px-2 py-2 text-center font-semibold">AKSI</th>
                    @endif
                </tr>
                <tr>
                    @foreach($headers as $index => $header)
                        @if(in_array($index, $groupedColumns, true))
                            <th class="whitespace-nowrap border border-slate-300 bg-emerald-50 px-2 py-2 text-center font-semibold">{{ $header }}</th>
                        @endif
                    @endforeach
                </tr>
            @else
                <tr>
                    @foreach($headers as $header)
                        <th class="whitespace-nowrap border border-slate-200 px-2 py-2 text-left font-semibold {{ $loop->first ? 'sticky left-0 z-20' : '' }}">{{ $header }}</th>
                    @endforeach
                    @if($canEdit)
                        <th class="whitespace-nowrap border border-slate-200 px-2 py-2 text-left font-semibold">AKSI</th>
                    @endif
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr class="hover:bg-slate-50">
                    @foreach($headers as $header)
                        <td class="whitespace-nowrap border border-slate-200 px-2 py-1 {{ $loop->first ? 'sticky left-0 z-10 bg-white' : '' }}">{{ $row[$header] ?? '' }}</td>
                    @endforeach
                    @if($canEdit)
                        <td class="whitespace-nowrap border border-slate-200 px-2 py-1">
                            <a href="{{ route('DataInventoryAlatUkur.' . $sheet['route'] . '.edit', $row['_id']) }}" class="font-semibold text-blue-700">Ubah</a>
                            <form method="POST" action="{{ route('DataInventoryAlatUkur.' . $sheet['route'] . '.destroy', $row['_id']) }}" class="inline" onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ml-2 font-semibold text-red-600">Hapus</button>
                            </form>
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

<div class="mt-3">{{ $paginator->links() }}</div>
