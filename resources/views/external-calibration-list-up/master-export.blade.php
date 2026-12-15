<table border="1" cellspacing="0" cellpadding="4" style="width:100%; font-size:9px; border-collapse:collapse;">
    <tr><th colspan="11">LIST UP MASTER KALIBRATOR</th></tr>
    <tr><th colspan="11">PT HAMATETSU INDONESIA - TAHUN {{ $year }}</th></tr>
    <tr>
        @foreach(['NO','TOOL NAME','SPECIFICATION','NUMBER SERI','NUMBER REGISTRATION','SHOP','CALIBRATION DATE','NEXT CALIBRATION DATE','JGM','NUMBER KALIBRASI','NOTE'] as $heading)
            <th>{{ $heading }}</th>
        @endforeach
    </tr>
    @foreach($items as $item)
        <tr>
            <td>{{ $loop->iteration }}</td>
            @foreach(['tool_name','specification','serial_number','registration_number','shop'] as $field)
                <td>{{ $item->$field ?: '-' }}</td>
            @endforeach
            <td>{{ $item->calibration_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
            <td>{{ $item->next_calibration_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td>
            <td>{{ $item->jgm ?: '-' }}</td>
            <td>{{ $item->calibration_number ?: '-' }}</td>
            <td>{{ $item->note ?: '-' }}</td>
        </tr>
    @endforeach
</table>