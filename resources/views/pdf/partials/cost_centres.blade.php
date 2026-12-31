@php
    // The template's four rows, matched by keyword so older and newer names land in the right place
    $sheet = [];
    foreach (['BUILD' => 'BUILDING &amp; SITE DEV.', 'MACHIN' => 'MACHINERY &amp; EQUIP', 'INSTALL' => 'INSTALLATION', 'MISC' => 'MISC. VEHICLES, ETC'] as $key => $label) {
        $sheet[$key] = ['label' => $label, 'local' => 0.0, 'foreign' => 0.0];
    }

    foreach ($costCentres as $cc) {
        $name = strtoupper($cc->cost_centre_name);
        $match = null;
        foreach (['BUILD' => ['BUILD'], 'MACHIN' => ['MACHIN', 'PLANT'], 'INSTALL' => ['INSTALL'], 'MISC' => ['MISC', 'VEHIC']] as $key => $words) {
            foreach ($words as $word) {
                if ($match === null && str_contains($name, $word)) {
                    $match = $key;
                }
            }
        }
        $match ??= $name;
        $sheet[$match] ??= ['label' => e($name), 'local' => 0.0, 'foreign' => 0.0];
        $sheet[$match]['local'] += (float) $cc->local_content_value;
        $sheet[$match]['foreign'] += (float) $cc->foreign_content_value;
    }

    $money = fn ($v) => $v > 0 ? number_format($v, 2) : '-';
    $local = array_sum(array_column($sheet, 'local'));
    $foreign = array_sum(array_column($sheet, 'foreign'));
@endphp
<table class="centres">
    <tr class="head">
        <td style="width:31%;">ASSET COST CENTRE</td>
        <td style="width:25%;">VALUE OF LOCAL<br>CONTENT (<span class="naira">N</span>)</td>
        <td style="width:22%;">VALUE OF<br>FOREIGN<br>CONTENT (<span class="naira">N</span>)</td>
        <td style="width:22%;" class="left"><b>TOTAL, <span class="naira">N</span></b></td>
    </tr>
    @foreach($sheet as $row)
        <tr class="row">
            <td class="left">{!! $row['label'] !!}</td>
            <td>{{ $money($row['local']) }}</td>
            <td>{{ $money($row['foreign']) }}</td>
            <td>{{ $money($row['local'] + $row['foreign']) }}</td>
        </tr>
    @endforeach
    <tr class="total">
        <td class="left">TOTAL, <span class="naira">N</span></td>
        <td>{{ $money($local) }}</td>
        <td>{{ $money($foreign) }}</td>
        <td>{{ $money($local + $foreign) }}</td>
    </tr>
</table>