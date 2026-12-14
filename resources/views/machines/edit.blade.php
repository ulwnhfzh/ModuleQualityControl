@extends('layouts.app')

@section('content')
<div class="bg-white p-6 rounded-lg shadow-sm mb-6 max-w-4xl mx-auto">
    <h2 class="text-xl font-bold mb-4">Edit Data Machine</h2>

    @if ($errors->any())
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <p class="font-bold mb-1">Ada kesalahan:</p>
        <ul class="list-disc list-inside text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @php
        $tahunTerpilih = (int) old('tahun', $mesin->tahun);
    @endphp

    <form action="{{ route('mesin.update', $mesin->id) }}" method="POST">
        @csrf
        @method('PUT')
        <input type="hidden" name="company" value="{{ old('company', $mesin->company) }}">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div>
                <label class="block text-sm font-semibold mb-1">Tool / Machine Name *</label>
                <input type="text" name="tool_name" value="{{ old('tool_name', $mesin->tool_name) }}" required
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Tahun *</label>
                <select name="tahun" required class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
                    @for($y = max((int) date('Y') + 1, $tahunTerpilih); $y >= min((int) date('Y') - 5, $tahunTerpilih); $y--)
                    <option value="{{ $y }}" @selected($tahunTerpilih === $y)>YEAR {{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Machine Model</label>
                <input type="text" name="machine_model" value="{{ old('machine_model', $mesin->machine_model) }}"
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Code Number</label>
                <input type="text" name="code_number" value="{{ old('code_number', $mesin->code_number) }}"
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Serial Number</label>
                <input type="text" name="serial_number" value="{{ old('serial_number', $mesin->serial_number) }}"
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Maker</label>
                <input type="text" name="maker" value="{{ old('maker', $mesin->maker) }}"
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">No. Machine</label>
                <input type="text" name="no_machine" value="{{ old('no_machine', $mesin->no_machine) }}"
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Retension</label>
                <input type="text" name="retension" value="{{ old('retension', $mesin->retension) }}"
                       class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Start Date</label>
                <x-date-entry name="start_date" :value="old('start_date', $mesin->start_date)" input-class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none" />
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Next Date</label>
                <x-date-entry name="next_date" :value="old('next_date', $mesin->next_date)" input-class="w-full border border-gray-300 p-2 rounded focus:ring-2 focus:ring-blue-500 outline-none" />
            </div>
        </div>

        <h3 class="font-semibold text-gray-700 mb-3 border-b pb-2">Jumlah Kalibrasi External per Bulan</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-6">
            @php
                $bulan = [
                    'jan' => 'Januari', 'feb' => 'Februari', 'mar' => 'Maret', 'apr' => 'April',
                    'may' => 'Mei', 'jun' => 'Juni', 'jul' => 'Juli', 'aug' => 'Agustus',
                    'sep' => 'September', 'oct' => 'Oktober', 'nov' => 'November', 'dec' => 'Desember'
                ];
            @endphp
            @foreach($bulan as $name => $label)
            <div>
                <label class="block text-xs font-semibold mb-1 text-gray-600">{{ $label }}</label>
                <input type="number" name="{{ $name }}" value="{{ old($name, $mesin->$name) }}" min="0" max="2147483647" step="1" inputmode="numeric" class="w-full border border-gray-300 p-2 rounded text-center focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            @endforeach
        </div>

        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded font-semibold hover:bg-blue-700 transition">Update</button>
            <a href="{{ route('mesin.index') }}" class="bg-gray-200 text-gray-700 px-6 py-2 rounded font-semibold hover:bg-gray-300 transition">Batal</a>
        </div>
    </form>
</div>
@endsection