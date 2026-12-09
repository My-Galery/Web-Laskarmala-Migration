import "server-only";
import nodemailer from "nodemailer";

export async function sendOtpEmail(to: string, name: string, code: string, expiresMinutes: number): Promise<void> {
  const user = process.env.GMAIL_USER;
  const pass = process.env.GMAIL_APP_PASSWORD;

  if (!user || !pass) {
    if (process.env.NODE_ENV === "production") {
      throw new Error("GMAIL_USER atau GMAIL_APP_PASSWORD belum diatur");
    }
    console.log(`\n========================================`);
    console.log(`[DEV MODE] KODE OTP EMAIL UNTUK: ${to} (${name})`);
    console.log(`KODE: ${code}`);
    console.log(`Berlaku: ${expiresMinutes} menit`);
    console.log(`========================================\n`);
    return;
  }

  const transporter = nodemailer.createTransport({
    service: "gmail",
    auth: { user, pass },
  });

  const subject = `${code} adalah kode masuk Admin Pramuka SMKN 49`;
  const textContent = `Halo ${name}, kode masuk admin Anda adalah: ${code}\nBerlaku selama ${expiresMinutes} menit.\nJangan berikan kode ini kepada siapa pun demi keamanan akun.`;

  const htmlContent = `
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${subject}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f8fafc; padding: 32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" style="max-width: 480px; background-color: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
          <!-- Header -->
          <tr>
            <td style="padding: 28px 32px 20px; background-color: #0f172a; text-align: center;">
              <h1 style="margin: 0; font-size: 20px; font-weight: 700; color: #ffffff; letter-spacing: 0.5px;">PRAMUKA SMKN 49</h1>
              <p style="margin: 6px 0 0; font-size: 13px; color: #94a3b8;">Verifikasi Keamanan Akses Pengelola</p>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding: 32px;">
              <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.5; color: #334155;">
                Halo <strong>${name}</strong>,
              </p>
              <p style="margin: 0 0 24px; font-size: 14px; line-height: 1.6; color: #475569;">
                Gunakan kode verifikasi berikut untuk melanjutkan proses masuk ke panel dashboard:
              </p>

              <!-- OTP Box -->
              <div style="background-color: #f1f5f9; border-radius: 12px; border: 1px dashed #cbd5e1; padding: 20px; text-align: center; margin-bottom: 24px;">
                <span style="font-family: 'Courier New', Courier, monospace; font-size: 34px; font-weight: 800; letter-spacing: 8px; color: #0f172a; display: inline-block;">
                  ${code}
                </span>
                <p style="margin: 10px 0 0; font-size: 12px; color: #64748b;">
                  Kode ini berlaku selama <strong>${expiresMinutes} menit</strong>
                </p>
              </div>

              <!-- Security Warning -->
              <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 12px 14px; border-radius: 6px; margin-bottom: 20px;">
                <p style="margin: 0; font-size: 13px; line-height: 1.4; color: #991b1b;">
                  <strong>Penting:</strong> Jangan pernah membagikan kode ini kepada siapa pun, termasuk pengurus lainnya.
                </p>
              </div>

              <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #64748b;">
                Jika Anda tidak merasa mencoba masuk ke panel admin, abaikan pesan ini dan pastikan kredensial password Anda tetap aman.
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding: 20px 32px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; text-align: center;">
              <p style="margin: 0; font-size: 12px; color: #94a3b8;">
                Email otomatis dari Sistem Keamanan Web Pramuka SMKN 49 Jakarta.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
  `.trim();

  await transporter.sendMail({
    from: `"Pramuka SMKN 49" <${user}>`,
    to,
    subject,
    text: textContent,
    html: htmlContent,
  });
}

