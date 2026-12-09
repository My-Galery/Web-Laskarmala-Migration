"use client";
import { useActionState, useEffect, useRef, useState, useTransition } from "react";
import { Lock, Mail, RefreshCw } from "lucide-react";
import { loginAction, resendOtpAction, verifyOtpAction, type LoginState, type OtpState } from "./actions";

const OTP_DURATION_SEC = 300; // 5 menit dalam detik

export default function LoginClient() {
  const [login, loginForm, loginPending] = useActionState<LoginState, FormData>(loginAction, {});
  const [otp, otpForm, otpPending] = useActionState<OtpState, FormData>(verifyOtpAction, {});
  const [closed, setClosed] = useState(false);
  const [resendExpiresAt, setResendExpiresAt] = useState<number>(0);
  const [timeLeft, setTimeLeft] = useState<number>(OTP_DURATION_SEC);
  const [resendInfo, setResendInfo] = useState<{ message?: string; error?: string }>({});
  const [resendPending, startResend] = useTransition();
  const codeRef = useRef<HTMLInputElement>(null);
  const showOtp = login.step === "otp" && !closed && !otp.expired;
  const expiresAt = Math.max(resendExpiresAt, login.sentAt ? login.sentAt + OTP_DURATION_SEC * 1000 : 0);

  useEffect(() => {
    if (showOtp) {
      codeRef.current?.focus();
    }
  }, [showOtp, login.sentAt]);

  useEffect(() => {
    if (!showOtp || !expiresAt) return;
    const tick = () => {
      const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
      setTimeLeft(remaining);
    };
    const init = setTimeout(tick, 0);
    const timer = setInterval(tick, 1000);
    return () => {
      clearTimeout(init);
      clearInterval(timer);
    };
  }, [showOtp, expiresAt]);

  const handleResend = () => {
    setResendInfo({});
    startResend(async () => {
      const res = await resendOtpAction();
      if (res.expiredSession) {
        setClosed(true);
        setResendInfo({ error: res.error });
        return;
      }
      if (res.error) {
        setResendInfo({ error: res.error });
        return;
      }
      const nextTarget = Date.now() + OTP_DURATION_SEC * 1000;
      setResendExpiresAt(nextTarget);
      setTimeLeft(OTP_DURATION_SEC);
      setResendInfo({ message: "Kode baru telah dikirim ke email Anda." });
      if (codeRef.current) {
        codeRef.current.value = "";
        setTimeout(() => codeRef.current?.focus(), 0);
      }
    });
  };

  const formatTime = (seconds: number) => {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return `${m}:${s.toString().padStart(2, "0")}`;
  };

  const isExpired = timeLeft === 0;

  return (
    <div className="container-page grid min-h-[70vh] place-items-center py-16">
      <form action={loginForm} onSubmit={() => { setClosed(false); setResendInfo({}); setResendExpiresAt(0); }} className="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <span className="grid h-11 w-11 place-items-center rounded-xl bg-brand-tint text-brand-deep"><Lock size={20} aria-hidden /></span>
        <h1 className="mt-4 text-2xl font-extrabold">Masuk admin</h1>
        <p className="mt-1 text-sm text-ink-soft">Khusus pengelola situs Pramuka SMKN 49.</p>

        <label htmlFor="username" className="mt-6 block text-sm font-semibold">Username</label>
        <input id="username" name="username" autoComplete="username" required
          className="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-brand-deep" />
        <label htmlFor="password" className="mt-4 block text-sm font-semibold">Password</label>
        <input id="password" name="password" type="password" autoComplete="current-password" required
          className="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-brand-deep" />

        {login.error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{login.error}</p>}
        {otp.expired && otp.error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{otp.error}</p>}
        {closed && resendInfo.error && <p role="alert" className="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{resendInfo.error}</p>}

        <button disabled={loginPending} className="btn btn-primary mt-6 w-full disabled:opacity-60">
          {loginPending ? "Memeriksa…" : "Masuk"}
        </button>
      </form>

      {showOtp && (
        <div className="fixed inset-0 z-50 grid place-items-center bg-ink/50 p-4" role="dialog" aria-modal="true" aria-labelledby="otp-title">
          <form action={otpForm} className="w-full max-w-sm rounded-2xl bg-white p-8 shadow-xl">
            <span className="grid h-11 w-11 place-items-center rounded-xl bg-brand-tint text-brand-deep"><Mail size={20} aria-hidden /></span>
            <h2 id="otp-title" className="mt-4 text-xl font-extrabold">Masukkan token</h2>
            <p className="mt-1 text-sm text-ink-soft">Kode 6 angka sudah dikirim ke email {login.email}.</p>

            <div className={`mt-3 flex items-center justify-center gap-2 rounded-lg py-1.5 text-sm font-semibold ${isExpired ? "bg-red-50 text-red-600" : "bg-brand-tint/60 text-brand-deep"}`}>
              {isExpired ? "Token telah kedaluwarsa" : `Berlaku dalam: ${formatTime(timeLeft)}`}
            </div>

            <label htmlFor="code" className="sr-only">Token</label>
            <input ref={codeRef} id="code" name="code" inputMode="numeric" autoComplete="one-time-code" maxLength={6} required
              disabled={isExpired}
              className="mt-5 w-full rounded-xl border border-slate-300 px-4 py-3 text-center text-2xl font-bold tracking-[0.5em] focus:border-brand-deep disabled:bg-slate-50 disabled:text-slate-400" />

            {otp.error && !otp.expired && !isExpired && <p role="alert" className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{otp.error}</p>}
            {resendInfo.error && <p role="alert" className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{resendInfo.error}</p>}
            {resendInfo.message && <p role="status" className="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{resendInfo.message}</p>}

            <div className="mt-5 flex flex-col gap-2">
              <div className="flex gap-2">
                <button type="button" onClick={() => setClosed(true)} className="btn btn-soft flex-1">Batal</button>
                <button disabled={otpPending || isExpired} className="btn btn-primary flex-1 disabled:opacity-60">{otpPending ? "Memeriksa…" : "Verifikasi"}</button>
              </div>

              {isExpired && (
                <button
                  type="button"
                  onClick={handleResend}
                  disabled={resendPending}
                  className="mt-2 flex items-center justify-center gap-2 rounded-lg border border-brand-deep/20 bg-brand-tint/40 py-2.5 text-sm font-bold text-brand-deep hover:bg-brand-tint disabled:opacity-60"
                >
                  <RefreshCw size={16} className={resendPending ? "animate-spin" : ""} />
                  {resendPending ? "Mengirim ulang…" : "Kirim ulang kode"}
                </button>
              )}
            </div>
          </form>
        </div>
      )}
    </div>
  );
}
