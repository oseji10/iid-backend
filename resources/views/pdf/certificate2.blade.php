<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Certificate - {{ $brief->company_name_snapshot }}</title>
    <style>
        /*
         * US Letter, zero margins — pure overlay for the pre-printed FMI /
         * Industrial Inspectorate certificate sheet (Form II).
         *
         * REVISION 2 — recalibrated directly against a physical test print
         * (not just the reference docx). Two structural corrections from
         * the first version:
         *   1. The form has FOUR cost-centre rows, not three: Building and
         *      Site Development / Production Machines and Equipment /
         *      Installation / Vehicles, etc — each its own line, not a
         *      2-line wrap. If your FinalBrief only has 3 rows saved,
         *      add a 4th ("Installation") so all four print correctly.
         *   2. Every field sits on the SAME line as its pre-printed label
         *      (like "IID No.....value"), not floating above/below it.
         * Row spacing throughout the form measures a consistent 0.25in.
         *
         * This is still calibrated from a skewed phone-photo test print,
         * which has inherent measurement uncertainty (+/- 0.05-0.1in).
         * For the next round, use a flatbed scan (or a photo taken
         * straight-down, tripod/flat surface, no tilt) — it'll make any
         * remaining tweak much easier to measure accurately. Nudge via
         * $OFFSET_X / $OFFSET_Y below, or an individual field's $pos() call.
         */
        @page { margin: 0; size: letter portrait; }
        body { margin: 0; padding: 0; }

        .f {
            position: absolute;
            font-family: "Times New Roman", Times, serif;
            font-size: 13px;
            white-space: nowrap;
        }
        .wrap { white-space: normal; }
        .center { text-align: center; }
    </style>
</head>
<body>
@php
    $OFFSET_X = 0.0;
    // REVISION 3 — after a 2nd test print, the clearest unambiguous
    // measurements (company name, address — fields with no risk of
    // confusion with prior-attempt ghost ink) landed consistently ~0.20in
    // above their labels. Applying that as a uniform nudge here rather
    // than re-deriving each field individually, since the rest of that
    // print had ink from an earlier attempt bleeding through (the same
    // physical pre-printed sheet was reused), which makes finer
    // per-field correction unreliable until a fresh-sheet print confirms it.
    $OFFSET_Y = 0.20;

    $pos = function (float $left, float $top) use ($OFFSET_X, $OFFSET_Y) {
        return sprintf('left:%.2fin; top:%.2fin;', $left + $OFFSET_X, $top + $OFFSET_Y);
    };

    $money = fn ($v) => $v === null ? null : number_format((float) $v, 2);
    $dashOr = fn ($v, $prefix = '') => ($v === null || $v === '') ? '--' : $prefix . $v;

    $localTotal = (float) $brief->total_local_content;
    $foreignTotal = (float) $brief->total_foreign_content;
    $grandTotal = (float) $brief->grand_total;

    // FOUR cost-centre rows, matching the paper exactly. If fewer than 4
    // are saved on the brief, the remaining row(s) simply show "--".
    $rows = $brief->assetCostCentres->take(4)->values();
    $rowY = [5.30, 5.55, 5.80, 6.05];
    $totalY = 6.30;
@endphp

    {{-- Year of claim (typed at the very top margin of the sheet — no pre-printed label to align against here) --}}
    <div class="f center" style="{{ $pos(3.20, 0.42) }} width:2.60in;">
        YEAR OF CLAIM: {{ $brief->year_of_claim }}
    </div>

    {{-- IID No. / Date of Issue — same line as each label, which start at the same X but differ in length --}}
    <div class="f" style="{{ $pos(5.70, 2.05) }}">
        {{ $certificate->iid_no }}
    </div>
    @if($certificate->date_of_issue)
        <div class="f" style="{{ $pos(6.25, 2.55) }}">
            {{ $certificate->date_of_issue->format('jS F, Y') }}
        </div>
    @endif

    {{-- Name of Business/Company — same line as its label --}}
    <div class="f" style="{{ $pos(2.60, 3.28) }} width:5.40in;">
        {{ strtoupper($brief->company_name_snapshot) }}
    </div>

    {{-- Address and Location — starts on its label's line, wraps to the blank line below if long --}}
    <div class="f wrap" style="{{ $pos(2.60, 3.83) }} width:5.60in; line-height:0.25in;">
        {{ strtoupper($certificate->address_and_location ?: $brief->company_address_snapshot) }}
    </div>

    {{-- Breakdown table: Local / Foreign / Total columns, 4 rows + TOTAL --}}
    @foreach($rows as $i => $row)
        <div class="f center" style="{{ $pos(3.00, $rowY[$i]) }} width:1.60in;">
            {{ $dashOr($row->local_content_value > 0 ? $money($row->local_content_value) : null) }}
        </div>
        <div class="f center" style="{{ $pos(5.10, $rowY[$i]) }} width:1.60in;">
            {{ $dashOr($row->foreign_content_value > 0 ? $money($row->foreign_content_value) : null) }}
        </div>
        <div class="f center" style="{{ $pos(6.60, $rowY[$i]) }} width:1.70in;">
            {{ $dashOr($row->total > 0 ? $money($row->total) : null) }}
        </div>
    @endforeach

    {{-- TOTAL row --}}
    <div class="f center" style="{{ $pos(3.00, $totalY) }} width:1.60in;">
        {{ $dashOr($localTotal > 0 ? $money($localTotal) : null) }}
    </div>
    <div class="f center" style="{{ $pos(5.10, $totalY) }} width:1.60in;">
        {{ $dashOr($foreignTotal > 0 ? $money($foreignTotal) : null) }}
    </div>
    <div class="f center" style="{{ $pos(6.60, $totalY) }} width:1.70in;">
        {{ $dashOr($grandTotal > 0 ? $money($grandTotal) : null) }}
    </div>

    {{-- Source of funding, on the "and that the contribution..." line --}}
    <div class="f center" style="{{ $pos(4.44, 6.70) }} width:2.60in;">
        {{ strtoupper($brief->source_of_funding) }}
    </div>

    {{-- Financing percentages — each on its own label's line --}}
    <div class="f" style="{{ $pos(3.25, 6.97) }}">
        {{ $dashOr($certificate->nigerian_equity_percent, '') }}{{ $certificate->nigerian_equity_percent !== null ? '%' : '' }}
    </div>
    <div class="f" style="{{ $pos(3.25, 7.23) }}">
        {{ $dashOr($certificate->foreign_equity_percent, '') }}{{ $certificate->foreign_equity_percent !== null ? '%' : '' }}
    </div>
    <div class="f" style="{{ $pos(3.25, 7.48) }}">
        {{ $dashOr($certificate->local_loans_percent, '') }}{{ $certificate->local_loans_percent !== null ? '%' : '' }}
    </div>
    <div class="f" style="{{ $pos(3.25, 7.73) }}">
        {{ $dashOr($certificate->foreign_loans_percent, '') }}{{ $certificate->foreign_loans_percent !== null ? '%' : '' }}
    </div>

    {{-- Previous investment history — each on its own label's line --}}
    <div class="f" style="{{ $pos(3.25, 7.98) }}">
        {{ $certificate->previous_investment_year }}
    </div>
    <div class="f" style="{{ $pos(3.35, 8.23) }}">
        {{ $certificate->previous_acceptance_reference }}
    </div>
    <div class="f" style="{{ $pos(3.25, 8.48) }}">
        N{{ $money($certificate->previous_investment_amount) }}
    </div>
    <div class="f" style="{{ $pos(3.25, 8.73) }}">
        N{{ $money($certificate->total_investment_to_date) }}
    </div>

    {{-- Signee name — typed between the signature line and the "Name" caption --}}
    <div class="f center" style="{{ $pos(5.06, 9.35) }} width:3.20in;">
        {{ strtoupper($brief->officer_name) }}
    </div>
</body>
</html>