@extends('layouts.app')

@section('content')
@php
    $isSpp = $jenis === 'spp';
    $title = $isSpp ? 'Grafik SPP' : 'Grafik Kedatangan';
    $statusColors = ['OPEN' => '#6B2EBB', 'CANCEL' => '#F5B400', 'CLOSED' => '#18A7D8', 'RE-SPP' => '#94A3B8'];
    $series = ['OPEN', 'CANCEL', 'CLOSED', 'RE-SPP'];
    $values = collect($values)->values();
    $total = $isSpp ? (int) $sppSummary['total'] : (int) $values->sum('total');
    $monthMax = $isSpp ? max(1, (int) $values->map(fn ($v) => array_sum(array_intersect_key($v, array_flip($series))))->max()) : max(1, (int) $values->max('total'));
    $monthAxisMax = max(5, (int) ceil($monthMax / 5) * 5);
    $percentMax = 30;
    $arrivalPoints = !$isSpp && $total ? $values->values()->map(fn ($v,$i) => round(80+$i*91+26,1).','.round(300-min(($v['total']/$total*100),$percentMax)/$percentMax*260,1))->implode(' ') : '';
    $statusKeys = $isSpp ? $series : ['OK','NG',''];
    $arrivalStatusTotals = collect($arrivalStatus)->keyBy(fn($r)=>strtoupper(trim((string)$r->status)));
@endphp
<div class="space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <div><p class="text-xs font-semibold uppercase text-blue-700">Data Inventory Alat Ukur</p><h1 class="mt-1 text-xl font-bold text-slate-900">{{ $title }} — {{ $year }}</h1><p class="mt-1 text-sm text-slate-500">Rincian grafik dari data List Up tahun terpilih.</p></div>
        <a href="{{ route('DataInventoryAlatUkur.'.$jenis.'.index', ['tahun' => $year]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Kembali ke List Up</a>
    </header>

    @if($isSpp)
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">Total SPP</p><strong class="mt-1 block text-2xl text-slate-900">{{ number_format($sppSummary['total']) }}</strong></div>
            @foreach(['OPEN','CANCEL','CLOSED','RE-SPP'] as $status)
                <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">{{ $status }}</p><strong class="mt-1 block text-2xl" style="color:{{ $statusColors[$status] }}">{{ number_format($sppSummary['statuses'][$status] ?? 0) }}</strong></div>
            @endforeach
        </div>
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">SPP periode Jan–Des {{ $year }}</h2><p class="mb-3 mt-1 text-xs text-slate-500">Kolom bertumpuk menurut status; bulan diambil dari ISSUED atau SPP Number jika tanggal kosong.</p>
            @if($total)
                <div class="w-full overflow-x-auto"><svg viewBox="0 0 1200 360" role="img" aria-label="SPP per bulan menurut status" style="display:block;width:100%;min-width:760px;height:360px">
                    @foreach([0,1,2,3,4,5] as $tick) @php($y=300-$tick*52) <line x1="58" y1="{{ $y }}" x2="1180" y2="{{ $y }}" stroke="#e2e8f0"/><text x="48" y="{{ $y+4 }}" text-anchor="end" fill="#64748b" font-size="12">{{ (int)round($monthAxisMax*$tick/5) }}</text> @endforeach
                    @foreach($values as $i=>$month) @php($monthTotal=array_sum(array_intersect_key($month,array_flip($series)))) @php($x=80+$i*91) @php($cursor=300)
                        @foreach($series as $status) @php($count=(int)($month[$status]??0)) @if($count) @php($height=$count/$monthAxisMax*260) @php($cursor-=$height)<rect x="{{ $x }}" y="{{ $cursor }}" width="52" height="{{ $height }}" fill="{{ $statusColors[$status] }}"><title>{{ $month['label'] }} {{ $status }}: {{ $count }}</title></rect> @endif @endforeach
                        @if($monthTotal)<text x="{{ $x+26 }}" y="{{ max(26,$cursor-7) }}" text-anchor="middle" fill="#334155" font-size="12" font-weight="600">{{ $monthTotal }}</text>@endif <text x="{{ $x+26 }}" y="326" text-anchor="middle" fill="#475569" font-size="12">{{ $month['label'] }}</text>
                    @endforeach
                </svg></div>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-3 text-xs">@foreach($series as $status)<span class="inline-flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm" style="background:{{ $statusColors[$status] }}"></i>{{ $status }}</span>@endforeach</div>
                <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-[760px] w-full border-collapse text-xs text-slate-700">
                        <thead><tr class="bg-yellow-100 text-left font-semibold text-slate-800"><th class="border border-slate-200 px-2 py-2">MONTH</th>@foreach($values as $month)<th class="border border-slate-200 px-2 py-2 text-center">{{ strtoupper($month['label']) }}</th>@endforeach<th class="border border-slate-200 px-2 py-2 text-center">TOTAL</th></tr></thead>
                        <tbody>
                            @foreach($series as $status)
                                <tr><th class="border border-slate-200 bg-slate-50 px-2 py-2 text-left">{{ $status }}</th>@foreach($values as $month)<td class="border border-slate-200 px-2 py-2 text-center tabular-nums">{{ $month[$status] }}</td>@endforeach<td class="border border-slate-200 bg-slate-50 px-2 py-2 text-center font-semibold tabular-nums">{{ $values->sum($status) }}</td></tr>
                            @endforeach
                            <tr class="bg-slate-50 font-semibold"><th class="border border-slate-200 px-2 py-2 text-left">TOTAL SPP</th>@foreach($values as $month)<td class="border border-slate-200 px-2 py-2 text-center tabular-nums">{{ array_sum(array_intersect_key($month, array_flip($series))) }}</td>@endforeach<td class="border border-slate-200 px-2 py-2 text-center tabular-nums">{{ $total }}</td></tr>
                        </tbody>
                    </table>
                </div>
            @else <p class="py-10 text-center text-sm text-slate-500">Belum ada data SPP tahun ini.</p>@endif
        </section>
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Perbandingan total SPP tahunan</h2><p class="mb-3 mt-1 text-xs text-slate-500">Jumlah status per tahun untuk tiga tahun terakhir.</p>
            <div class="w-full overflow-x-auto"><svg viewBox="0 0 900 300" role="img" aria-label="Perbandingan status SPP tahunan" style="display:block;width:100%;min-width:600px;height:300px">
                @php($annualMax=max(1,(int)$yearly->max('total'))) @foreach([0,1,2,3,4] as $tick) @php($y=245-$tick*55)<line x1="60" y1="{{ $y }}" x2="880" y2="{{ $y }}" stroke="#e2e8f0"/><text x="50" y="{{ $y+4 }}" text-anchor="end" fill="#64748b" font-size="11">{{ (int)round($annualMax*$tick/4) }}</text>@endforeach
                @foreach($yearly as $i=>$row) @php($x=170+$i*250) @php($cursor=245) @foreach($series as $status) @php($count=(int)$row[$status]) @if($count) @php($height=$count/$annualMax*220) @php($cursor-=$height)<rect x="{{ $x }}" y="{{ $cursor }}" width="100" height="{{ $height }}" fill="{{ $statusColors[$status] }}"><title>{{ $row['year'] }} {{ $status }} {{ $count }}</title></rect>@endif @endforeach <text x="{{ $x+50 }}" y="268" text-anchor="middle" fill="#475569" font-size="12">{{ $row['year'] }}</text><text x="{{ $x+50 }}" y="{{ max(25,$cursor-8) }}" text-anchor="middle" fill="#334155" font-size="12" font-weight="600">{{ $row['total'] }}</text>@endforeach
            </svg></div>
        </section>
    @else
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">Total Number Reg unik</p><strong class="mt-1 block text-2xl text-slate-900">{{ number_format($total) }}</strong></div>
            @foreach(['OK'=>'#16A34A','NG'=>'#DC2626',''=>'#94A3B8'] as $status=>$color)
                <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">{{ $status === '' ? 'Belum diisi' : $status }}</p><strong class="mt-1 block text-2xl" style="color:{{ $color }}">{{ number_format((int)($arrivalStatusTotals[$status]->total ?? 0)) }}</strong></div>
            @endforeach
        </div>
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-2"><div><h2 class="font-semibold text-slate-900">Kedatangan per bulan</h2><p class="mb-3 mt-1 text-xs text-slate-500">Number Reg unik berdasarkan Received Date dan persentase kontribusi bulan.</p></div><span class="text-sm font-semibold">Total {{ number_format($total) }}</span></div>
            @if($total)<div class="w-full overflow-x-auto"><svg viewBox="0 0 1200 360" role="img" aria-label="Grafik kedatangan per bulan dengan persentase" style="display:block;width:100%;min-width:760px;height:360px">
                @foreach([0,1,2,3,4,5] as $tick) @php($y=300-$tick*52)<line x1="58" y1="{{ $y }}" x2="1180" y2="{{ $y }}" stroke="#e2e8f0"/><text x="48" y="{{ $y+4 }}" text-anchor="end" fill="#64748b" font-size="12">{{ (int)round($monthAxisMax*$tick/5) }}</text>@endforeach
                @foreach($values as $i=>$month) @php($x=80+$i*91+26) @php($barHeight=$month['total']/$monthAxisMax*260)<rect x="{{ $x-26 }}" y="{{ 300-$barHeight }}" width="52" height="{{ $barHeight }}" fill="#0284c7"><title>{{ $month['label'] }} {{ $month['total'] }}</title></rect><text x="{{ $x }}" y="{{ max(25,300-$barHeight-8) }}" text-anchor="middle" fill="#334155" font-size="12" font-weight="600">{{ $month['total'] }}</text><text x="{{ $x }}" y="326" text-anchor="middle" fill="#475569" font-size="12">{{ $month['label'] }}</text>@endforeach
                <polyline points="{{ $arrivalPoints }}" fill="none" stroke="#dc2626" stroke-width="3"/>@foreach($values as $i=>$month) @php($x=80+$i*91+26) @php($pct=$month['total']/$total*100) @php($y=300-min($pct,$percentMax)/$percentMax*260)<circle cx="{{ $x }}" cy="{{ $y }}" r="4" fill="#dc2626" stroke="white" stroke-width="2"/><text x="{{ $x }}" y="{{ max(18,$y-9) }}" text-anchor="middle" fill="#b91c1c" stroke="white" stroke-width="5" paint-order="stroke" font-size="12" font-weight="600">{{ number_format($pct,0) }}%</text>@endforeach
            </svg></div>                <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-[680px] w-full border-collapse text-xs text-slate-700">
                        <thead><tr class="bg-emerald-50 font-semibold"><th class="border border-slate-200 px-3 py-2 text-left">Bulan</th>@foreach($values as $month)<th class="border border-slate-200 px-2 py-2">{{ $month['label'] }}</th>@endforeach<th class="border border-slate-200 px-2 py-2">TOTAL</th></tr></thead>
                        <tbody>
                            <tr><th class="border border-slate-200 bg-slate-50 px-3 py-2 text-left">Number Reg unik</th>@foreach($values as $month)<td class="border border-slate-200 px-2 py-2 text-center tabular-nums">{{ number_format($month['total']) }}</td>@endforeach<td class="border border-slate-200 bg-slate-50 px-2 py-2 text-center font-semibold tabular-nums">{{ number_format($total) }}</td></tr>
                            <tr><th class="border border-slate-200 bg-slate-50 px-3 py-2 text-left">Persentase</th>@foreach($values as $month)<td class="border border-slate-200 px-2 py-2 text-center tabular-nums">{{ $total ? number_format($month['total'] / $total * 100, 1) : '0.0' }}%</td>@endforeach<td class="border border-slate-200 bg-slate-50 px-2 py-2 text-center font-semibold">100%</td></tr>
                        </tbody>
                    </table>
                </div>
            @else<p class="py-10 text-center text-sm text-slate-500">Belum ada data Kedatangan tahun ini.</p>@endif
        </section>
                <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold text-slate-900">Total kedatangan tahunan</h2><p class="mb-3 mt-1 text-xs text-slate-500">Perbandingan jumlah Number Reg unik selama empat tahun terakhir.</p><div class="flex h-52 items-end gap-3 border-b border-slate-200">@php($annualMax=max(1,(int)$yearly->max('total')))@foreach($yearly as $row)<div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-1"><strong class="text-xs">{{ number_format($row->total) }}</strong><div class="w-full max-w-14 rounded-t bg-cyan-600" style="height:{{ max(2,round($row->total/$annualMax*75)) }}%"></div><span class="text-xs text-slate-600">{{ $row->year }}</span></div>@endforeach</div></section>
    @endif
</div>
@endsection





