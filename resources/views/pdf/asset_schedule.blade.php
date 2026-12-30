<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Asset Schedule - {{ $schedule->company->companyName ?? '' }}</title>
    <style>
        @page { margin: 30px 24px; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10.5px; color: #111; }

        .title { text-align: center; font-weight: bold; font-size: 15px; margin-bottom: 4px; }
        .subtitle { text-align: center; font-size: 11px; margin-bottom: 14px; }

        .header-grid { width: 100%; margin-bottom: 12px; }
        .header-grid td { padding: 2px 4px; vertical-align: top; }
        .header-label { font-weight: bold; width: 190px; }

        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td {
            border: 1px solid #333;
            padding: 4px 6px;
            font-size: 10px;
        }
        table.items th { background-color: #e8e8e8; text-align: center; }
        table.items td.num { text-align: right; }
        table.items td.center { text-align: center; }

        tr.category-row td {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        tr.total-row td { font-weight: bold; border-top: 2px solid #333; }
    </style>
</head>
<body>
    <div class="title">ASSET SCHEDULE</div>
    <div class="subtitle">Federal Ministry of Industry — Industrial Inspectorate Department</div>

    <table class="header-grid">
        <tr>
            <td class="header-label">NAME AND ADDRESS:</td>
            <td>{{ $schedule->company->companyName ?? '' }}, {{ $schedule->company->companyAddress ?? '' }}</td>
        </tr>
        <tr>
            <td class="header-label">YEAR OF CLAIM:</td>
            <td>{{ $schedule->year_of_claim }}</td>
        </tr>
        <tr>
            <td class="header-label">DATE INSPECTION WAS CARRIED OUT:</td>
            <td>{{ $schedule->date_of_inspection ? $schedule->date_of_inspection->format('jS F, Y') : 'N/A' }}</td>
        </tr>
        <tr>
            <td class="header-label">NICE NO:</td>
            <td>{{ $schedule->nice_no ?: 'N/A' }}</td>
        </tr>
        <tr>
            <td class="header-label">PERIOD:</td>
            <td>
                {{ $schedule->period_from ? $schedule->period_from->format('M Y') : 'N/A' }}
                &ndash;
                {{ $schedule->period_to ? $schedule->period_to->format('M Y') : 'N/A' }}
            </td>
        </tr>
        <tr>
            <td class="header-label">NATURE OF BUSINESS:</td>
            <td>{{ $schedule->nature_of_business ?: 'N/A' }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:4%;">S/N</th>
                <th style="width:12%;">LOCATION</th>
                <th style="width:28%;">BRIEF DESCRIPTION OF ASSETS</th>
                <th style="width:7%;">YEAR</th>
                <th style="width:14%;">AMOUNT CLAIMED (N)</th>
                <th style="width:14%;">AMOUNT APPROVED (N)</th>
                <th style="width:11%;">DISALLOWANCE (N)</th>
                <th style="width:10%;">REMARK</th>
            </tr>
        </thead>
        <tbody>
            @php $sn = 1; @endphp
            @foreach($schedule->items as $item)
                @if($item->category)
                    <tr class="category-row">
                        <td colspan="8">{{ $item->category }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="center">{{ $sn++ }}</td>
                    <td>{{ $item->location }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="center">{{ $item->year }}</td>
                    <td class="num">{{ $item->amount_claimed > 0 ? number_format($item->amount_claimed, 2) : '-' }}</td>
                    <td class="num">{{ $item->amount_approved > 0 ? number_format($item->amount_approved, 2) : '-' }}</td>
                    <td class="num">{{ $item->disallowance > 0 ? number_format($item->disallowance, 2) : '-' }}</td>
                    <td>{{ $item->remark }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="center">TOTAL</td>
                <td class="num">{{ number_format($schedule->total_claimed, 2) }}</td>
                <td class="num">{{ number_format($schedule->total_approved, 2) }}</td>
                <td class="num">{{ number_format($schedule->total_disallowance, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>
</html>