@php
    $logo = $message->embed(public_path('images/logo.png'));
@endphp

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
</head>
<body style="margin:0; background-color:#f4f7fb; color:#1e293b; font-family:Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f7fb;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;">
                    <tr>
                        <td align="center" style="padding:0 0 20px;">
                            <img src="{{ $logo }}" width="59" height="56" alt="LMS"
                                 style="display:block; border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 24px; background-color:#ffffff; border:1px solid #dbe5ef; border-radius:12px;">
                            <h1 style="margin:0 0 14px; color:#173d6e; font-size:22px; line-height:1.3;">
                                Halo, {{ $nama }}!
                            </h1>
                            <p style="margin:0; font-size:16px; line-height:1.6;">
                                {!! nl2br(e($pesan)) !!}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>