<table border="1" cellspacing="0" cellpadding="4" style="width:100%; font-size:9px; border-collapse:collapse;">
    <tr><th colspan="12">LIST UP KALIBRASI EKSTERNAL</th></tr>
    <tr><th colspan="12">PT HAMATETSU INDONESIA - TAHUN {{ $year }}</th></tr>
    <tr>
        @foreach(['NO','TOOL NAME','MACHINE MODEL','CODE NUMBER','NUMBER SERI','NUMBER MACHINE','SHOP','CALIBRATION DATE','NEXT CALIBRATION DATE','JGM','NUMBER SERTIFIKAT','NOTE'] as $heading)
            <th>{{ $heading }}</th>
        @endforeach
    </tr>
    @foreach($items as $item)
        <tr>
            <td>{{ $loop->iteration }}</td>
            @foreach(['tool_name','machine_model','code_number','serial_number','machine_number','shop'] as $field)
                <td>{{ $item->$field ?? '-' }}</td>
            @endforeach
            <td>{{ $item->calibration_date?->format('d F Y') ?? '-' }}</td>
            <td>{{ $item->next_calibration_date?->format('d F Y') ?? '-' }}</td>
            <td>{{ $item->jgm ?? '-' }}</td>
            <td>{{ $item->certificate_number ?? '-' }}</td>
            <td>{{ $item->note ?? '-' }}</td>
        </tr>
    @endforeach
</table>