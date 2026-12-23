@php
    $heading = $heading ?? 'Una celebración llena de cariño';
    $eyebrow = $eyebrow ?? 'PEQUEÑOS DETALLES, GRANDES RECUERDOS';
    $intro = $intro ?? '';
    $text = $text ?? '';
    $actionUrl = $actionUrl ?? null;
    $actionText = $actionText ?? 'Abrir mi espacio';
    $code = $code ?? null;
    $notice = $notice ?? null;
    $preheader = $preheader ?? $heading;
    $ulfito = isset($message) ? $message->embed(public_path('images/ulfito/welcome-240.jpg')) : 'data:image/jpeg;base64,'.base64_encode(file_get_contents(public_path('images/ulfito/welcome-240.jpg')));
@endphp
<!doctype html>
<html lang="es-CL">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $heading }}</title>
    <style>@media only screen and (max-width:600px){.email-outer{padding:16px 8px!important}.email-content{padding:28px 22px!important}.email-title{font-size:29px!important}.email-button{display:block!important;text-align:center!important}.email-code{font-size:29px!important;letter-spacing:6px!important}}</style>
</head>
<body style="margin:0;padding:0;background-color:#fcf8f3;color:#30483f;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%">
    <div style="display:none;font-size:1px;line-height:1px;color:#fcf8f3;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all">{{ $preheader }}</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fcf8f3"><tr><td align="center" class="email-outer" style="padding:32px 16px">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:580px;margin:0 auto">
            <tr><td align="center" style="padding:0 0 22px"><p style="margin:0;font-family:Georgia,serif;font-size:29px;font-weight:bold;color:#30483f">fenrir</p><p style="margin:6px 0 0;font-size:10px;letter-spacing:3px;color:#637660">BABY SHOWER</p></td></tr>
            <tr><td style="height:8px;background-color:#dce6d6;border-radius:20px 20px 0 0;font-size:1px;line-height:8px">&nbsp;</td></tr>
            <tr><td class="email-content" style="padding:36px 38px;background-color:#ffffff;border-left:1px solid #e9e5dc;border-right:1px solid #e9e5dc">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center" style="padding-bottom:22px"><img src="{{ $ulfito }}" width="112" height="112" alt="Ulfito, tu compañero en esta dulce espera" style="display:block;width:112px;height:112px;border:0;border-radius:28px"><p style="margin:10px 0 0;font-family:Georgia,serif;font-style:italic;font-size:14px;color:#78634e">Un pequeño compañero para una gran llegada.</p></td></tr></table>
                <p style="margin:0 0 12px;font-size:10px;line-height:18px;font-weight:bold;letter-spacing:2px;color:#657a59">{{ $eyebrow }}</p>
                <h1 class="email-title" style="margin:0 0 20px;font-family:Georgia,'Times New Roman',serif;font-size:34px;line-height:1.2;font-weight:normal;color:#30483f">{{ $heading }}</h1>
                @if($intro)<p style="margin:0 0 16px;font-size:16px;line-height:27px;color:#4e6457">{{ $intro }}</p>@endif
                @foreach(preg_split('/\r?\n/', $text) as $paragraph)
                    @if(trim($paragraph) !== '')<p style="margin:0 0 16px;font-size:15px;line-height:26px;color:#627060;overflow-wrap:anywhere;word-break:break-word">{{ $paragraph }}</p>@endif
                @endforeach
                @if($code)
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center" style="padding:22px 12px;background-color:#f0eaf5;border:1px solid #e3d9ed;border-radius:16px"><p style="margin:0 0 10px;font-size:11px;color:#705b7e">TU CÓDIGO DE ACCESO</p><p class="email-code" style="margin:0;font-family:'Courier New',monospace;font-size:36px;font-weight:bold;letter-spacing:8px;color:#53425f">{{ $code }}</p></td></tr></table>
                @endif
                @if($actionUrl)
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0"><tr><td align="center" bgcolor="#456f5c" style="border-radius:25px;mso-padding-alt:15px 24px"><a class="email-button" href="{{ $actionUrl }}" style="display:inline-block;padding:15px 24px;border-radius:25px;color:#ffffff;font-size:15px;line-height:20px;font-weight:bold;text-decoration:none">{{ $actionText }} &rarr;</a></td></tr></table>
                @endif
                @if($notice)<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:22px"><tr><td style="padding:16px 18px;border-radius:14px;background-color:#f6eee6;color:#74604c;font-size:12px;line-height:21px">{{ $notice }}</td></tr></table>@endif
                <p style="margin:27px 0 0;font-family:Georgia,serif;font-size:17px;line-height:26px;color:#647e61">Con cariño,<br>Ulfito y el equipo de Fenrir Baby Shower</p>
            </td></tr>
            <tr><td style="height:8px;background-color:#eee7f3;border-radius:0 0 20px 20px;font-size:1px;line-height:8px">&nbsp;</td></tr>
            @if($actionUrl)<tr><td style="padding:22px 12px 0;font-size:11px;line-height:19px;color:#657160;word-break:break-all"><p style="margin:0 0 7px;word-break:normal">Si el botón no abre, copia y pega este enlace en tu navegador:</p><a href="{{ $actionUrl }}" style="color:#456f5c;text-decoration:underline">{{ $actionUrl }}</a></td></tr>@endif
            <tr><td align="center" style="padding:24px 15px 8px;font-size:11px;line-height:19px;color:#76806f">Hecho para celebrar lo que viene.<br>Este correo es automático. No compartas enlaces privados ni códigos de acceso.</td></tr>
        </table>
    </td></tr></table>
</body>
</html>
