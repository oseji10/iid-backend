@php
    $upper = fn ($v) => mb_strtoupper(trim((string) $v));
    $date = fn ($d) => $d ? $d->format('j') . '<sup>' . strtoupper($d->format('S')) . '</sup> ' . strtoupper($d->format('F, Y')) : '';
    $amount = fn ($v) => '<span class="naira">N</span> ' . number_format((float) $v, 2);

    // [label, value, page label, page]
    $lines = [
        ['NAME OF COMPANY', e($upper($brief->company_name_snapshot))],
        ['ADDRESS', e($upper($brief->company_address_snapshot))],
        ['LOCATION OF ASSETS', e($upper($brief->location_of_assets))],
        ['YEAR OF CLAIM', e($brief->year_of_claim)],
        ['NICE REF./FORM 1', e($brief->nice_ref_no), $brief->nice_ref_page],
        ['APPLICATION FEE', e($brief->application_fee_code), $brief->application_fee_page],
        ['LATE NOTIFICATION FINE', e($brief->late_notification_fine_code), $brief->late_notification_fine_page],
        ['COLLECTION FEE', e($brief->collection_fee_code), $brief->collection_fee_page],
        ['RETURN SUMMARY PAGE', e($brief->return_summary_page)],
        ['PROJECT COMPLETION FORMS PAGES', e($brief->project_completion_forms_pages)],
        ['PRE-INSPECTION REVIEW PAGES', e($brief->pre_inspection_review_pages)],
        ['DATE OF INSPECTION', $date($brief->date_of_inspection)],
        ['INSPECTION REPORT PAGES', e($brief->inspection_report_pages)],
        ['EVALUATION REPORT PAGES', e($brief->evaluation_report_page)],
        ['SOURCE OF FUNDING', e($brief->source_of_funding)],
        ['AMOUNT CLAIMED', $amount($brief->amount_claimed)],
        ['AMOUNT RECOMMENDED', $amount($brief->amount_recommended)],
    ];
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Final Brief - {{ $brief->company_name_snapshot }}</title>
    <style>
        @page { margin: 26px 50px; }
        body { font-family: "Times New Roman", Times, serif; font-size: 14px; color: #000; }
        .title { text-align: center; font-weight: bold; font-size: 18px; text-decoration: underline; margin-bottom: 8px; }
        table.line { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.line td { padding: 0 3px 0 0; vertical-align: bottom; }
        td.label { white-space: nowrap; width: 1%; }
        td.fill { border-bottom: 1px dashed #000; text-align: center; }
        .small { font-size: 11px; margin: 10px 0 4px 24px; }
        table.centres { width: 94%; margin: 0 auto; border-collapse: collapse; }
        table.centres td { border-left: 1px solid #000; border-right: 1px solid #000; text-align: center; padding: 3px 5px; vertical-align: top; }
        table.centres td.left { text-align: left; }
        table.centres tr.head td { border: 1px solid #000; }
        table.centres tr.row td { padding-bottom: 7px; }
        table.centres tr.total td { border: 1px solid #000; font-weight: bold; }
        .naira { text-decoration: line-through; }
    </style>
</head>
<body>
    <div class="title">FINAL BRIEF</div>

    @foreach($lines as $line)
        <table class="line">
            <tr>
                <td class="label">{{ $line[0] }}:</td>
                <td class="fill">{!! $line[1] !!}</td>
                @if(count($line) > 2)
                    <td class="label">PAGE:</td>
                    <td class="fill" style="width:28%;">{{ $line[2] }}</td>
                @endif
            </tr>
        </table>
    @endforeach

    <div class="small">BREAKDOWN OF RECOMMENDED VALUES:</div>
    @include('pdf.partials.cost_centres', ['costCentres' => $brief->assetCostCentres])

    <div style="margin: 2px 0 10px 8px;">
        Disallowance:
        @if($brief->disallowance_amount > 0)
            {!! $amount($brief->disallowance_amount) !!}{{ $brief->disallowance_comment ? ' - ' . $brief->disallowance_comment : '' }}
        @else
            Nil
        @endif
        @if($brief->has_transfer && $brief->transfer_comment)
            <br>Transfer: {{ $brief->transfer_comment }}
        @endif
    </div>

    <table class="line">
        <tr>
            <td class="label">NAME OF OFFICER:</td>
            <td class="fill">{{ $upper($brief->officer_name) }}</td>
            <td class="label">SIGNATURE:</td>
            <td class="fill" style="width:22%;"></td>
        </tr>
    </table>
    <table class="line">
        <tr>
            <td class="label">DESIGNATION:</td>
            <td class="fill">{{ $brief->officer_designation }}</td>
            <td class="label">DATE:</td>
            <td class="fill" style="width:40%;">{!! $date($brief->officer_signature_date) !!}</td>
        </tr>
    </table>
</body>
</html>