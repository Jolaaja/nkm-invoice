<!doctype html>
<html lang="{{ $isEnglish ? 'en' : 'id' }}">
<body style="color:#243247;font-family:Arial,sans-serif;line-height:1.6;margin:0 auto;max-width:640px;padding:24px">
    <p style="color:#52647c;font-size:12px;font-weight:bold;letter-spacing:1px">CV NADIA KARYA MANDIRI</p>
    @if ($isEnglish)
        <p>Hello,</p>
        <p>Please find invoice <strong>{{ $invoiceNumber }}</strong> attached to this email.</p>
        <p>Total: <strong>{{ $formattedTotal }}</strong>@if ($dueDate)<br>Payment due: <strong>{{ $dueDate }}</strong>@endif</p>
        <p>Please reply to this email if you have any questions.</p>
        <p>Regards,<br>CV Nadia Karya Mandiri</p>
    @else
        <p>Halo,</p>
        <p>Invoice <strong>{{ $invoiceNumber }}</strong> terlampir pada email ini.</p>
        <p>Total: <strong>{{ $formattedTotal }}</strong>@if ($dueDate)<br>Batas pembayaran: <strong>{{ $dueDate }}</strong>@endif</p>
        <p>Silakan balas email ini jika ada pertanyaan.</p>
        <p>Salam,<br>CV Nadia Karya Mandiri</p>
    @endif
</body>
</html>
