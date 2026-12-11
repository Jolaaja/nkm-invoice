<!doctype html>
<html lang="{{ $isEnglish ? 'en' : 'id' }}">
<body style="color:#243247;font-family:Arial,sans-serif;line-height:1.6;margin:0 auto;max-width:640px;padding:24px">
    <p style="color:#52647c;font-size:12px;font-weight:bold;letter-spacing:1px">CV NADIA KARYA MANDIRI</p>
    @if ($isEnglish)
        <p>Hello,</p>
        <p>This is a friendly reminder that invoice <strong>{{ $invoiceNumber }}</strong> has an outstanding balance of <strong>{{ $formattedBalanceDue }}</strong>.</p>
        <p>@if ($isDueToday)Payment is due today, {{ $dueDate }}.@else Payment is due on {{ $dueDate }}.@endif</p>
        <p>If you have already made this payment, please disregard this reminder and contact us so we can update our records.</p>
        <p>Regards,<br>CV Nadia Karya Mandiri</p>
    @else
        <p>Halo,</p>
        <p>Ini pengingat pembayaran untuk invoice <strong>{{ $invoiceNumber }}</strong>. Sisa pembayaran tercatat sebesar <strong>{{ $formattedBalanceDue }}</strong>.</p>
        <p>@if ($isDueToday)Jatuh tempo pembayaran adalah hari ini, {{ $dueDate }}.@else Batas pembayaran adalah {{ $dueDate }}.@endif</p>
        <p>Jika pembayaran sudah dilakukan, mohon abaikan pengingat ini dan hubungi kami agar catatan pembayaran dapat diperbarui.</p>
        <p>Salam,<br>CV Nadia Karya Mandiri</p>
    @endif
</body>
</html>
