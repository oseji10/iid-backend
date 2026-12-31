<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Evaluation - {{ $evaluation->company->companyName ?? '' }}</title>
    <style>
        @page { margin: 60px 70px; }
        body { font-family: "Times New Roman", Times, serif; font-size: 15px; color: #000; }
        .heading { font-weight: bold; text-decoration: underline; }
        .addressee { font-size: 15px; }
        p { margin: 0 0 12px; text-align: justify; }
        table.centres { width: 94%; margin: 0 auto; border-collapse: collapse; }
        table.centres td { border-left: 1px solid #000; border-right: 1px solid #000; text-align: center; padding: 4px 5px; vertical-align: top; }
        table.centres td.left { text-align: left; }
        table.centres tr.head td { border: 1px solid #000; }
        table.centres tr.row td { padding-bottom: 10px; }
        table.centres tr.total td { border: 1px solid #000; font-weight: bold; }
        .naira { text-decoration: line-through; }
        .year { margin-bottom: 18px; page-break-inside: avoid; }
    </style>
</head>
<body>
    @php
        $years = $evaluation->years->pluck('year')->implode(', ');
        $note = trim((string) $evaluation->reference_note);
    @endphp

    <p class="heading addressee">ACII 2 (S)</p>

    {{-- A bare number is read as the page reference; anything else prints as typed --}}
    @if($note !== '')
        <p>{{ ctype_digit($note) ? "Yours on page {$note} refers." : $note }}</p>
    @endif

    <p>The price verification has been carried out. Based on the investigation, the following recommendation is made for company’s {{ $years }} CAPEX claims; the breakdown is as follows:</p>

    @foreach($evaluation->years as $year)
        <div class="year">
            <p class="heading">{{ $year->year }}:</p>
            @include('pdf.partials.cost_centres', ['costCentres' => $year->costCentres])
            <div>
                Disallowance:
                @if($year->disallowance_amount > 0)
                    <span class="naira">N</span> {{ number_format($year->disallowance_amount, 2) }}{{ $year->disallowance_comment ? ' - ' . $year->disallowance_comment : '' }}
                @else
                    Nil
                @endif
            </div>
        </div>
    @endforeach

    <div style="margin-top: 50px;">{{ $evaluation->prepared_by }}</div>
    <div style="margin-top: 40px;">
        @if($evaluation->evaluation_date)
            {{ $evaluation->evaluation_date->format('j') }}<sup>{{ $evaluation->evaluation_date->format('S') }}</sup>
            {{ $evaluation->evaluation_date->format('F, Y') }}
        @endif
    </div>
</body>
</html>