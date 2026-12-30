@php
    $company = $schedule->company;
    $upper = fn ($v) => mb_strtoupper(trim((string) $v));
    $money = fn ($v) => $v > 0 ? number_format($v, 2) : '';

    $state = $upper($company->state ?? '');
    $stateName = trim(str_replace(' STATE', '', $state));
    if ($state !== '' && ! str_contains($state, 'STATE') && ! str_contains($state, 'FCT') && ! str_contains($state, 'CAPITAL')) {
        $state .= ' STATE';
    }

    $address = rtrim($upper($company->companyAddress ?? ''), ' ,.');
    if ($stateName !== '' && ! str_contains($address, $stateName)) {
        $address .= ($address ? ', ' : '') . $state;
    }
    $nameAndAddress = implode(', ', array_filter([$upper($company->companyName ?? ''), $address]));

    // Months only, as on the sample, unless the financial year crosses two calendar years
    $from = $schedule->period_from;
    $to = $schedule->period_to;
    $format = $from && $to && $from->year !== $to->year ? 'F Y' : 'F';
    $period = $from || $to
        ? $upper(($from ? $from->format($format) : '') . ' – ' . ($to ? $to->format($format) : ''))
        : '';

    // One numbered entry per expenditure type, in the order of the classification
    $order = [];
    foreach (\App\Models\AssetScheduleItem::TAXONOMY as $types) {
        foreach ($types as $type => $classes) {
            $order[] = $type;
        }
    }

    $groups = $schedule->items
        ->groupBy(fn ($i) => $i->expenditure_type ?: ($i->category ?: 'Other Assets'))
        ->sortBy(function ($items, $type) use ($order) {
            $position = array_search($type, $order, true);

            return $position === false ? count($order) : $position;
        });

    // Items of the same kind print as one paragraph with one figure
    $entry = fn ($items) => [
        'description' => $items->pluck('description')->map(fn ($d) => rtrim(trim($d), ' ,.;'))->filter()->implode(', '),
        'claimed' => $items->sum('amount_claimed'),
        'approved' => $items->sum('amount_approved'),
        'disallowance' => $items->sum('disallowance'),
        'remark' => $items->pluck('remark')->filter()->unique()->implode('; '),
    ];

    $rows = [];
    $sn = 0;
    foreach ($groups as $type => $items) {
        $sn++;
        $classes = $items->groupBy(fn ($i) => (string) $i->asset_class);

        if ($classes->count() === 1 && (string) $classes->keys()->first() === '') {
            $rows[] = ['sn' => $sn, 'title' => $type, 'letter' => null, 'class' => null] + $entry($items);
            continue;
        }

        $letter = 'a';
        foreach ($classes as $class => $classItems) {
            $first = $letter === 'a';
            $rows[] = [
                'sn' => $first ? $sn : null,
                'title' => $first ? $type : null,
                'letter' => $letter++,
                'class' => $class ?: 'Other',
            ] + $entry($classItems);
        }
    }

    // Location and year appear once, around the middle of the table
    $middle = max(0, (int) floor((count($rows) - 1) / 2));
    $spacer = max(0, 340 - count($rows) * 75);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Assets Schedule - {{ $company->companyName ?? '' }}</title>
    <style>
        @page { margin: 26px 30px; }
        body { font-family: "Times New Roman", Times, serif; font-size: 13px; color: #000; }

        .title { text-align: center; font-weight: bold; font-size: 18px; margin-bottom: 16px; }

        table.line { width: 100%; border-collapse: collapse; margin-bottom: 9px; }
        table.line td { padding: 0 3px 0 0; vertical-align: bottom; }
        td.label { white-space: nowrap; width: 1%; }
        td.fill { border-bottom: 1px dotted #000; text-align: center; }

        table.items { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.items th { border: 1px solid #000; font-weight: normal; padding: 2px 4px; vertical-align: top; text-align: center; }
        table.items td { border-left: 1px solid #000; border-right: 1px solid #000; padding: 2px 5px 12px; vertical-align: top; }
        table.items tr.total td { border: 1px solid #000; padding: 2px 5px; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .heading { font-weight: bold; text-decoration: underline; }
        .sub { padding-left: 14px; }
        .desc { text-align: justify; }
        .naira { text-decoration: line-through; }
    </style>
</head>
<body>
    <div class="title">ASSETS SCHEDULE</div>

    <table class="line">
        <tr>
            <td class="label">NAME AND ADDRESS:</td>
            <td class="fill">{{ $nameAndAddress }}</td>
        </tr>
    </table>
    <table class="line">
        <tr>
            <td class="label">DATE INSPECTION WAS CARRIED OUT:</td>
            <td class="fill">
                @if($schedule->date_of_inspection)
                    {{ $schedule->date_of_inspection->format('j') }}<sup>{{ $schedule->date_of_inspection->format('S') }}</sup>
                    {{ $upper($schedule->date_of_inspection->format('F, Y')) }}
                @endif
            </td>
            <td class="label">NICE NO:</td>
            <td class="fill">{{ $schedule->nice_no }}</td>
            <td class="label">FINANCIAL PERIOD:</td>
            <td class="fill">{{ $period }}</td>
        </tr>
    </table>
    <table class="line">
        <tr>
            <td class="label">NATURE OF BUSINESS:</td>
            <td class="fill">{{ $upper($schedule->nature_of_business ?: ($company->natureOfBusiness ?? '')) }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:4%;">S/N</th>
                <th style="width:9%;">LOCATION</th>
                <th style="width:36%;">BRIEF DESCRIPTION OF ASSETS</th>
                <th style="width:6%;">YEAR</th>
                <th style="width:14%;">AMOUNT CLAIMED<br>(<span class="naira">N</span>)</th>
                <th style="width:13%;">AMOUNT APPROVED<br>(<span class="naira">N</span>)</th>
                <th style="width:10%;">DISALLOW-<br>ANCE (<span class="naira">N</span>)</th>
                <th style="width:8%;">REMARK</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $index => $row)
                <tr>
                    <td>{{ $row['sn'] }}</td>
                    <td class="center">{{ $index === $middle ? $state : '' }}</td>
                    <td>
                        @if($row['title'])
                            <div class="heading">{{ $upper($row['title']) }}</div>
                        @endif
                        @if($row['letter'])
                            <div>{{ $row['letter'] }}.&nbsp;&nbsp;<span class="heading">{{ $row['class'] }}</span></div>
                        @endif
                        <div class="desc {{ $row['letter'] ? 'sub' : '' }}">{{ $row['description'] }}</div>
                    </td>
                    <td class="center">{{ $index === $middle ? $schedule->year_of_claim : '' }}</td>
                    <td class="center"><br>{{ $money($row['claimed']) }}</td>
                    <td class="center"><br>{{ $money($row['approved']) }}</td>
                    <td class="center"><br>{{ $money($row['disallowance']) }}</td>
                    <td><br>{{ $row['remark'] }}</td>
                </tr>
            @endforeach
            @if($spacer)
                <tr>
                    <td style="height: {{ $spacer }}px;"></td>
                    <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            @endif
            <tr class="total">
                <td></td>
                <td></td>
                <td class="center">Total</td>
                <td></td>
                <td class="center bold">{{ number_format($schedule->total_claimed, 2) }}</td>
                <td class="center bold">{{ number_format($schedule->total_approved, 2) }}</td>
                <td class="center bold">{{ $money($schedule->total_disallowance) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>
</html>