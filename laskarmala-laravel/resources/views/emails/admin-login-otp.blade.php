<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode verifikasi admin pramuka49</title>
</head>
<body style="margin:0;padding:32px 16px;background:#f8fafc;font-family:Arial,sans-serif;color:#1e293b">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden">
        <tr>
            <td style="padding:28px 32px 20px;background:#1e293b;text-align:center;color:#fff">
                <h1 style="margin:0;font-size:20px">PRAMUKA SMKN 49</h1>
                <p style="margin:6px 0 0;color:#cbd5e1;font-size:13px">Verifikasi Keamanan Akses Pengelola</p>
            </td>
        </tr>
        <tr>
            <td style="padding:32px">
                <p>Halo <strong>{{ $username }}</strong>,</p>
                <p>Gunakan kode verifikasi ini untuk melanjutkan proses masuk ke panel admin:</p>
                <div style="margin:24px 0;padding:20px;text-align:center;background:#f1f5f9;border:1px dashed #cbd5e1;border-radius:12px">
                    <span style="font-family:monospace;font-size:34px;font-weight:bold;letter-spacing:8px">{{ $code }}</span>
                    <p style="margin:10px 0 0;color:#64748b;font-size:12px">Kode berlaku selama {{ $expiresInMinutes }} menit.</p>
                </div>
                <p style="padding:12px 14px;background:#fef2f2;border-left:4px solid #ef4444;color:#991b1b;font-size:13px">
                    Jangan bagikan kode ini kepada siapa pun, termasuk pengurus lainnya.
                </p>
                <p style="color:#64748b;font-size:13px">Jika Anda tidak mencoba masuk ke panel admin, abaikan pesan ini.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 32px;background:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;color:#94a3b8;font-size:12px">
                Email otomatis dari Sistem Keamanan Web Pramuka SMKN 49 Jakarta.
            </td>
        </tr>
    </table>
</body>
</html>
