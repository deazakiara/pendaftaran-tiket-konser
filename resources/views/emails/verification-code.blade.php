{{--
    Template email kode verifikasi akun baru.
    Layout pakai <table> dan style inline supaya tampil rapi di Gmail/Outlook.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode verifikasi {{ config('konser.name') }}</title>
</head>
<body style="margin:0; padding:0; background:#ECE8F4;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ECE8F4;">
    <tr>
        <td align="center" style="padding:32px 12px;">
            <table role="presentation" width="480" cellpadding="0" cellspacing="0"
                   style="width:100%; max-width:480px; background:#FBF9FF; border-radius:16px; overflow:hidden; font-family:Arial, Helvetica, sans-serif; color:#1C1A2E;">
                <tr>
                    <td style="background:#2B2453; background-image:linear-gradient(180deg, #191C3D 0%, #4A2C5E 55%, #C8503F 100%); padding:28px 32px;">
                        <p style="margin:0 0 6px; font-size:14px; color:#E6DAF3;">Verifikasi akun</p>
                        <h1 style="margin:0; font-family:'Big Shoulders Display', Impact, 'Arial Narrow', sans-serif; font-size:34px; line-height:1; color:#FBF9FF;">
                            {{ config('konser.name') }}
                        </h1>
                    </td>
                </tr>
                <tr>
                    <td style="height:6px; background:#FF7A33; font-size:0; line-height:0;">&nbsp;</td>
                </tr>
                <tr>
                    <td style="padding:28px 32px 8px; font-size:15px; line-height:1.55;">
                        <p style="margin:0 0 12px;">Halo {{ $name }},</p>
                        <p style="margin:0;">Masukkan kode ini di halaman daftar akun untuk menyelesaikan pendaftaran:</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 32px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3EEFB; border:2px dashed #DCD5EA; border-radius:12px;">
                            <tr>
                                <td align="center" style="padding:20px 16px;">
                                    <p style="margin:0; font-family:'Courier New', Courier, monospace; font-size:36px; font-weight:bold; letter-spacing:10px; color:#191C3D;">{{ $code }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:4px 32px 28px; font-size:14px; line-height:1.55; color:#625C78;">
                        Kode berlaku {{ $minutes }} menit. Jangan berikan kode ini ke siapa pun.
                        Kalau kamu tidak merasa membuat akun, abaikan email ini.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
