<!doctype html>
<html lang="id">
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
        .bill { background: #eaf4ef; margin: 18px 0 24px; padding: 14px; page-break-inside: avoid; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #176247; color: white; font-size: 8pt; text-align: left; }
        th, td { border-bottom: 1px solid #dfe6e2; padding: 10px 8px; }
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
    <div class="topline"><span>CV NADIA KARYA MANDIRI</span><span>INVOICE KOMERSIAL</span></div>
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
        <div class="number"><span class="label">Nomor invoice</span><strong>{{ $invoice->number }}</strong><p>Tanggal: {{ $invoice->issued_at->format('d/m/Y') }}</p>@if ($invoice->due_at)<p>Jatuh tempo: {{ $invoice->due_at->format('d/m/Y') }}</p>@endif</div>
    </div>
    <div class="bill"><span class="label">Ditagihkan kepada</span><h2>{{ $invoice->customer_snapshot['name'] }}</h2>
        @if ($invoice->customer_snapshot['address'])<p>{!! nl2br(e($invoice->customer_snapshot['address'])) !!}</p>@endif
        @if ($invoice->customer_snapshot['email'])<p>{{ $invoice->customer_snapshot['email'] }}</p>@endif
        @if ($invoice->customer_snapshot['phone'])<p>{{ $invoice->customer_snapshot['phone'] }}</p>@endif
    </div>
    <table>
        <thead><tr><th>Deskripsi</th><th class="right">Kuantitas</th><th class="right">Harga satuan</th><th class="right">Jumlah</th></tr></thead>
        <tbody>@foreach ($invoice->items as $item)
            <tr><td>{{ $item->description }}</td><td class="right">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</td><td class="right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td><td class="right">Rp {{ number_format($item->line_total, 0, ',', '.') }}</td></tr>
        @endforeach</tbody>
    </table>
    <table class="totals"><tr><td>Subtotal</td><td class="right">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td></tr><tr class="grand"><td>Total</td><td class="right">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td></tr></table>
    @if ($invoice->payment_terms || $company['payment_instructions'] || $invoice->notes)
        <div class="notes">
            @if ($invoice->payment_terms)<h3>Syarat pembayaran</h3><p>{!! nl2br(e($invoice->payment_terms)) !!}</p>@endif
            @if ($company['payment_instructions'])<h3>Informasi pembayaran</h3><p>{!! nl2br(e($company['payment_instructions'])) !!}</p>@endif
            @if ($invoice->notes)<h3>Catatan</h3><p>{!! nl2br(e($invoice->notes)) !!}</p>@endif
        </div>
    @endif
    <div class="footer">Terima kasih atas kepercayaan Anda. · {{ $invoice->number }} <span style="float:right">Halaman <span class="page-number"></span></span></div>
</body>
</html>
