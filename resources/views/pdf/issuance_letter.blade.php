<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Issuance Letter - {{ $brief->company_name_snapshot }}</title>
    <style>
        @page { margin: 60px 55px; }
        body { font-family: "Times New Roman", Times, serif; font-size: 12.5px; color: #111; line-height: 1.5; }

        .ref-block { margin-bottom: 20px; }
        .ref-block div { margin-bottom: 2px; }

        .addressee { margin: 18px 0; }

        .subject { font-weight: bold; text-decoration: underline; margin: 16px 0; }

        .body p { margin: 0 0 12px 0; text-align: justify; }

        .signoff { margin-top: 30px; }
        .signoff .name { font-weight: bold; margin-top: 45px; }

        .cc { margin-top: 40px; font-size: 11.5px; }
        .cc-label { font-weight: bold; }
    </style>
</head>
<body>
    <div class="ref-block">
        <div><strong>Ref:</strong> {{ $letter->letter_reference }}</div>
        <div>{{ $letter->letter_date ? $letter->letter_date->format('jS F, Y') : '' }}</div>
    </div>

    <div class="addressee">
        The Managing Director,<br>
        {{ $brief->company_name_snapshot }},<br>
        {{ $brief->company_address_snapshot }}.
    </div>

    <div class="subject">
        ISSUANCE OF ACCEPTANCE CERTIFICATE FOR {{ $brief->year_of_claim }} CAPITAL EXPENDITURE
    </div>

    <div class="body">
        <p>
            I am directed to forward to you the Acceptance Certificate number
            {{ $certificate->iid_no }} with the corresponding Asset Schedule for
            {{ $brief->year_of_claim }} Capital Expenditure.
        </p>
        <p>
            Overleaf is for your information and necessary action. You may present it to the
            Nigeria Revenue Service (NRS) for the computation of your Capital Allowance.
        </p>
    </div>

    <div class="signoff">
        <div>Thank you.</div>
        <div class="name">Engr. Eyitope Aina Osinowo</div>
        <div>Director (Industrial Inspectorate Department)</div>
        <!-- <div class="name">{{ strtoupper($brief->officer_name) }}</div>
        <div>{{ $brief->officer_designation }}</div> -->
        <div>For: Honourable Minister</div>
    </div>

    @if($letter->cc_name)
        <div class="cc">
            <span class="cc-label">CC:</span><br>
            {{ $letter->cc_name }}@if($letter->cc_address),<br>{{ $letter->cc_address }}@endif
        </div>
    @endif
</body>
</html>