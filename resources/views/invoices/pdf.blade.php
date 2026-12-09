@php
    $documentLanguage = $invoice->document_language === 'en' ? 'en' : 'id';
    $documentLabels = trans('invoice.document', [], $documentLanguage);
    $invoiceCategory = $documentLabels['categories'][$invoice->invoice_category] ?? $documentLabels['categories']['general'];
    $formatAmount = fn (int $amount): string => $documentLanguage === 'en'
        ? 'IDR '.number_format($amount, 0, '.', ',')
        : 'Rp '.number_format($amount, 0, ',', '.');
    $formatDate = fn ($date): string => $documentLanguage === 'en' ? $date->format('F j, Y') : $date->format('d/m/Y');
    $formatQuantity = fn ($quantity): string => rtrim(rtrim(
        number_format((float) $quantity, 3, $documentLanguage === 'en' ? '.' : ',', $documentLanguage === 'en' ? ',' : '.'),
        '0',
    ), $documentLanguage === 'en' ? '.' : ',');
@endphp
<!doctype html>
<html lang="{{ $documentLanguage }}">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 18mm 17mm 23mm; }
        * { box-sizing: border-box; }
        body { color: #17211d; font-family: DejaVu Sans, sans-serif; font-size: 10pt; line-height: 1.5; }
        .topline { border-bottom: 2px solid #176247; color: #176247; display: flex; font-size: 8pt; font-weight: bold; justify-content: space-between; letter-spacing: 1px; padding-bottom: 10px; }
        .head { display: table; margin: 28px 0; width: 100%; }
        .seller, .number { display: table-cell; vertical-align: top; width: 58%; }
        .number { text-align: right; width: 42%; }
        .logo { height: 54px; margin-bottom: 8px; max-width: 150px; }
        h1 { color: #176247; font-size: 21pt; margin: 0 0 8px; }
        h2 { font-size: 12pt; margin: 0 0 4px; }
        p { margin: 2px 0; }
        .business-description { color: #176247; font-size: 8pt; font-weight: bold; margin-bottom: 6px; }
        .label { color: #6b7771; display: block; font-size: 8pt; font-weight: bold; letter-spacing: .8px; margin-bottom: 6px; text-transform: uppercase; }
        .number strong { color: #176247; display: block; font-size: 14pt; margin-bottom: 8px; }
        .category-badge { background: #eaf4ef; border-radius: 10px; color: #176247; display: inline-block; font-size: 8pt; font-weight: bold; margin: 0 0 5px auto; padding: 3px 8px; }
        .bill { background: #f7faf8; border: 1px solid #e8eee9; border-left: 3px solid #176247; margin: 18px 0 24px; padding: 14px 16px; page-break-inside: avoid; }
        .purchase-order-reference { background: #f5f8f6; border: 1px solid #e2e9e5; margin: -10px 0 18px; padding: 8px 10px; page-break-inside: avoid; }
        table { border-collapse: collapse; width: 100%; }
        .invoice-items-table { table-layout: fixed; }
        .invoice-items-table th:first-child { width: 35%; }
        .invoice-items-table th:nth-child(2) { width: 11%; }
        .invoice-items-table th:nth-child(3) { width: 10%; }
        .invoice-items-table th:nth-child(4), .invoice-items-table th:nth-child(5) { width: 22%; }
        th { background: #eaf4ef; color: #104c36; font-size: 8pt; letter-spacing: .4px; text-align: left; text-transform: uppercase; }
        th, td { border-bottom: 1px solid #dfe6e2; padding: 10px 8px; }
        td { vertical-align: top; }
        tbody tr:nth-child(even) td { background: #fbfcfb; }
        td { vertical-align: top; }
        tr { page-break-inside: avoid; }
        .right { text-align: right; }
        .totals { margin: 16px 0 20px auto; width: 48%; }
        .totals td { border: 0; padding: 5px 0; }
        .grand td { border-top: 2px solid #176247; color: #176247; font-size: 12pt; font-weight: bold; padding-top: 10px; }
        .notes { border-top: 1px solid #dfe6e2; margin-top: 20px; padding-top: 12px; }
        .notes h3 { font-size: 9pt; margin: 10px 0 3px; }
        .footer { background: white; border-top: 1px solid #dfe6e2; bottom: -16mm; color: #6b7771; font-size: 8pt; left: 0; padding-top: 7px; position: fixed; right: 0; }
        .page-number:after { content: counter(page); }
        .invoice-template-modern .topline { border-bottom-width: 3px; letter-spacing: 1.5px; }
        .invoice-template-modern .bill { background: #fff; border-left: 4px solid #176247; padding-left: 16px; }
        .invoice-template-modern th { background: #eaf4ef; color: #104c36; }
        .invoice-template-minimal .topline { border-bottom: 1px solid #dfe6e2; color: #18251f; }
        .invoice-template-minimal .bill { background: #fff; border: 1px solid #e2e9e5; }
        .invoice-template-minimal th { background: #fff; border-bottom: 2px solid #176247; color: #176247; }
        .invoice-template-minimal .grand td { border-color: #18251f; color: #18251f; }
    </style>
</head>
<body class="invoice-template-{{ $templateName }}">
    <div class="topline"><span>CV NADIA KARYA MANDIRI</span><span>{{ $documentLabels['commercial_title'] }}</span></div>
    <div class="head">
        <div class="seller">
            @if ($logoData)<img class="logo" src="{{ $logoData }}" alt="Logo NKM">@endif
            <h2>{{ $company['name'] }}</h2>
            <p class="business-description">{{ ($company['business_description'] ?? null) ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION }}</p>
            <p>{!! nl2br(e($company['address'])) !!}</p>
            @if ($company['email'])<p>{{ $company['email'] }}</p>@endif
            @if ($company['phone'])<p>{{ $company['phone'] }}</p>@endif
            @if ($company['website'])<p>{{ $company['website'] }}</p>@endif
        </div>
        <div class="number"><span class="label">{{ $documentLabels['invoice_number'] }}</span><strong>{{ $invoice->number }}</strong><span class="category-badge">{{ $invoiceCategory }}</span><p>{{ $documentLabels['issue_date'] }}: {{ $formatDate($invoice->issued_at) }}</p>@if ($invoice->due_at)<p>{{ $documentLabels['due_date'] }}: {{ $formatDate($invoice->due_at) }}</p>@endif</div>
    </div>
    <div class="bill"><span class="label">{{ $documentLabels['billed_to'] }}</span><h2>{{ $invoice->customer_snapshot['name'] }}</h2>
        @if ($invoice->customer_snapshot['address'])<p>{!! nl2br(e($invoice->customer_snapshot['address'])) !!}</p>@endif
        @if ($invoice->customer_snapshot['email'])<p>{{ $invoice->customer_snapshot['email'] }}</p>@endif
        @if ($invoice->customer_snapshot['phone'])<p>{{ $invoice->customer_snapshot['phone'] }}</p>@endif
    </div>
    @if ($invoice->purchase_order_number)<p class="purchase-order-reference"><strong>{{ $documentLabels['purchase_order'] }}:</strong> {{ $invoice->purchase_order_number }}</p>@endif
    <table class="invoice-items-table">
        <thead><tr><th>{{ $documentLabels['description'] }}</th><th class="right">{{ $documentLabels['quantity'] }}</th><th>{{ $documentLabels['unit'] }}</th><th class="right">{{ $documentLabels['unit_price'] }}</th><th class="right">{{ $documentLabels['amount'] }}</th></tr></thead>
        <tbody>@foreach ($invoice->items as $item)
            <tr><td>{{ $item->description }}</td><td class="right">{{ $formatQuantity($item->quantity) }}</td><td>{{ $item->unit ?: '—' }}</td><td class="right">{{ $formatAmount($item->unit_price) }}</td><td class="right">{{ $formatAmount($item->line_total) }}</td></tr>
        @endforeach</tbody>
    </table>
    <table class="totals"><tr><td>{{ $documentLabels['subtotal'] }}</td><td class="right">{{ $formatAmount($invoice->subtotal) }}</td></tr><tr class="grand"><td>{{ $documentLabels['total'] }}</td><td class="right">{{ $formatAmount($invoice->total) }}</td></tr></table>
    @if ($invoice->payment_terms || $company['payment_instructions'] || $invoice->notes)
        <div class="notes">
            @if ($invoice->payment_terms)<h3>{{ $documentLabels['payment_terms'] }}</h3><p>{!! nl2br(e($invoice->payment_terms)) !!}</p>@endif
            @if ($company['payment_instructions'])<h3>{{ $documentLabels['payment_information'] }}</h3><p>{!! nl2br(e($company['payment_instructions'])) !!}</p>@endif
            @if ($invoice->notes)<h3>{{ $documentLabels['notes'] }}</h3><p>{!! nl2br(e($invoice->notes)) !!}</p>@endif
        </div>
    @endif
    <div class="footer">{{ $documentLabels['thank_you'] }} · {{ $invoice->number }} <span style="float:right">{{ $documentLabels['page'] }} <span class="page-number"></span></span></div>
</body>
</html>
