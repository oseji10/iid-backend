<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Final Brief - {{ $brief->company_name_snapshot }}</title>
    <style>
        @page { margin: 90px 60px 70px 60px; }

        body {
            font-family: "Helvetica", "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #111;
            line-height: 1.5;
        }

        .title {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 14px;
            text-decoration: underline;
        }

        /*
         * Each field is a "label: ....dotted blank.... " form line, with
         * the value CENTERED on that blank line and the dotted rule
         * running the full remaining row width — matching the source
         * document exactly (labels plain, values on a full-width dotted
         * line, not just underlining the text itself).
         *
         * Built as a table rather than flex/inline spans because dompdf's
         * table auto-layout (unconstrained columns filling remaining
         * width) is reliable, whereas flexbox support is inconsistent.
         * The "width:1%; white-space:nowrap" trick on label cells makes
         * them shrink-to-content so the value cell gets whatever's left.
         */
        table.field-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }
        table.field-row td {
            padding: 0;
            border: none;
            font-size: 11px;
            vertical-align: bottom;
        }
        .label-cell {
            font-weight: bold;
            white-space: nowrap;
            width: 1%;
            padding-right: 6px;
        }
        .label-cell-inner {
            white-space: nowrap;
            width: 1%;
            padding: 0 6px;
            font-weight: bold;
        }
        .value-cell {
            border-bottom: 1px dotted #000;
            text-align: center;
            padding-bottom: 1px;
        }
        .value-cell-narrow {
            border-bottom: 1px dotted #000;
            text-align: center;
            padding-bottom: 1px;
            width: 140px;
        }
        .value-cell-heavy {
            border-bottom: 2px dotted #000;
            text-align: center;
            padding-bottom: 1px;
        }
        .value-cell-heavy-narrow {
            border-bottom: 2px dotted #000;
            text-align: center;
            padding-bottom: 1px;
            width: 160px;
        }

        table.breakdown {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 8px 0;
        }

        table.breakdown th,
        table.breakdown td {
            border: 1px solid #000;
            padding: 6px 8px;
            font-size: 10.5px;
        }

        table.breakdown th {
            background-color: #e6e6e6;
            text-align: center;
        }

        /* Table values are NOT underlined/dotted in the source doc —
           bordered cells already set them apart. */
        table.breakdown td.amount { text-align: right; }
        table.breakdown tr.total-row td { font-weight: bold; }

        .disallowance { margin: 10px 0; }
        .field { margin-bottom: 4px; }

        .signoff { margin-top: 20px; }
    </style>
</head>
<body>
@php
    // Renders one "label: ....dotted-blank(value centered)...." row that
    // fills the full row width. $heavy switches to the thicker dotted
    // rule used for the officer name/designation.
    $row = function (string $label, $value, bool $heavy = false) {
        $cellClass = $heavy ? 'value-cell-heavy' : 'value-cell';
        return '<table class="field-row"><tr>'
            . '<td class="label-cell">' . e($label) . '</td>'
            . '<td class="' . $cellClass . '">' . e($value ?: '') . '</td>'
            . '</tr></table>';
    };

    // Renders a row with TWO label/value pairs — e.g. "NICE REF./FORM 1:
    // .... 125719 .... PAGE: .... 154 ...." — where the first blank is a
    // fixed narrower width and the second stretches to the row's end.
    $rowDouble = function (string $label1, $value1, string $label2, $value2, bool $heavy = false) {
        $narrowClass = $heavy ? 'value-cell-heavy-narrow' : 'value-cell-narrow';
        $wideClass = $heavy ? 'value-cell-heavy' : 'value-cell';
        return '<table class="field-row"><tr>'
            . '<td class="label-cell">' . e($label1) . '</td>'
            . '<td class="' . $narrowClass . '">' . e($value1 ?: '') . '</td>'
            . '<td class="label-cell-inner">' . e($label2) . '</td>'
            . '<td class="' . $wideClass . '">' . e($value2 ?: '') . '</td>'
            . '</tr></table>';
    };
@endphp

    <div class="title">FINAL BRIEF</div>

    {!! $row('NAME OF COMPANY:', $brief->company_name_snapshot) !!}
    {!! $row('ADDRESS:', $brief->company_address_snapshot) !!}
    {!! $row('LOCATION OF ASSETS:', $brief->location_of_assets) !!}
    {!! $row('YEAR OF CLAIM:', $brief->year_of_claim) !!}

    {!! $rowDouble('NICE REF./FORM 1:', $brief->nice_ref_no, 'PAGE:', $brief->nice_ref_page) !!}
    {!! $rowDouble('APPLICATION FEE:', $brief->application_fee_code, 'PAGE:', $brief->application_fee_page) !!}
    {!! $rowDouble('LATE NOTIFICATION FINE:', $brief->late_notification_fine_code, 'PAGE:', $brief->late_notification_fine_page) !!}
    {!! $rowDouble('COLLECTION FEE:', $brief->collection_fee_code, 'PAGE:', $brief->collection_fee_page) !!}

    {!! $row('RETURN SUMMARY PAGE:', $brief->return_summary_page) !!}
    {!! $row('PROJECT COMPLETION FORMS PAGES:', $brief->project_completion_forms_pages) !!}
    {!! $row('PRE-INSPECTION REVIEW PAGES:', $brief->pre_inspection_review_pages) !!}
    {!! $row('DATE OF INSPECTION:', $brief->date_of_inspection ? $brief->date_of_inspection->format('jS F, Y') : 'N/A') !!}
    {!! $row('INSPECTION REPORT PAGES:', $brief->inspection_report_pages) !!}
    {!! $row('EVALUATION REPORT PAGE:', $brief->evaluation_report_page) !!}
    {!! $row('SOURCE OF FUNDING:', $brief->source_of_funding) !!}
    {!! $row('AMOUNT CLAIMED:', 'N ' . number_format($brief->amount_claimed, 2)) !!}
    {!! $row('AMOUNT RECOMMENDED:', 'N ' . number_format($brief->amount_recommended, 2)) !!}

    <div class="field" style="margin-top:14px;"><strong>BREAKDOWN OF RECOMMENDED VALUES:</strong></div>

    <table class="breakdown">
        <thead>
            <tr>
                <th style="width:34%;">ASSET COST CENTRE</th>
                <th style="width:22%;">VALUE OF LOCAL CONTENT (N)</th>
                <th style="width:22%;">VALUE OF FOREIGN CONTENT (N)</th>
                <th style="width:22%;">TOTAL, N</th>
            </tr>
        </thead>
        <tbody>
            @foreach($brief->assetCostCentres as $costCentreRow)
                <tr>
                    <td>{{ $costCentreRow->cost_centre_name }}</td>
                    <td class="amount">{{ $costCentreRow->local_content_value > 0 ? number_format($costCentreRow->local_content_value, 2) : '-' }}</td>
                    <td class="amount">{{ $costCentreRow->foreign_content_value > 0 ? number_format($costCentreRow->foreign_content_value, 2) : '-' }}</td>
                    <td class="amount">{{ $costCentreRow->total > 0 ? number_format($costCentreRow->total, 2) : '-' }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>TOTAL, N</td>
                <td class="amount">{{ number_format($brief->total_local_content, 2) }}</td>
                <td class="amount">{{ $brief->total_foreign_content > 0 ? number_format($brief->total_foreign_content, 2) : '-' }}</td>
                <td class="amount">{{ number_format($brief->grand_total, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- "Nil" is left plain (matches the source doc, which never
         underlines this line); an actual disallowance amount uses the
         same full-width dotted blank as every other field above. --}}
    @if($brief->disallowance_amount > 0)
        {!! $row('Disallowance:', 'N ' . number_format($brief->disallowance_amount, 2)) !!}
    @else
        <div class="disallowance">Disallowance: Nil</div>
    @endif
    @if($brief->disallowance_amount > 0 && $brief->disallowance_comment)
        <div class="field">Reason: {{ $brief->disallowance_comment }}</div>
    @endif

    @if($brief->has_transfer)
        <div class="field" style="margin-top:8px;"><strong>Transfer made:</strong> Yes</div>
        @if($brief->transfer_comment)
            <div class="field">{{ $brief->transfer_comment }}</div>
        @endif
    @endif

    <div class="signoff">
        {!! $rowDouble('NAME OF OFFICER:', $brief->officer_name, 'SIGNATURE:', '', true) !!}
        {!! $rowDouble(
            'DESIGNATION:',
            $brief->officer_designation,
            'DATE:',
            $brief->officer_signature_date ? $brief->officer_signature_date->format('jS F, Y') : '',
            true
        ) !!}
    </div>
</body>
</html>