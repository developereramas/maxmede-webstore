<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/**
 * Server email (SMTP) dari admin > Pengaturan Toko. Bila host SMTP belum diisi,
 * dipakai konfigurasi MAIL_* di .env (default "log" = email hanya ditulis ke log).
 */
class MailSettings
{
    public const ENCRYPTIONS = ['tls' => 'TLS / STARTTLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'Tanpa enkripsi'];

    public function configured(): bool
    {
        return (bool) Setting::get('smtp_host');
    }

    /** Nama mailer aktif, mis. "smtp" atau "log". */
    public function mailer(): string
    {
        return $this->configured() ? 'smtp' : (string) config('mail.default');
    }

    /** Terapkan pengaturan SMTP dari admin ke konfigurasi mail (dipanggil sebelum mengirim). */
    public function apply(): void
    {
        $fromAddress = Setting::get('mail_from_address') ?: Setting::get('store_email');
        $fromName = Setting::get('mail_from_name') ?: Setting::get('store_name');
        if ($fromAddress) {
            config(['mail.from.address' => $fromAddress]);
        }
        if ($fromName) {
            config(['mail.from.name' => $fromName]);
        }

        if (! $this->configured()) {
            return;
        }

        $password = null;
        if ($stored = Setting::get('smtp_password')) {
            try {
                $password = Crypt::decryptString($stored);
            } catch (DecryptException) {
                $password = null;
            }
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => Setting::get('smtp_encryption') === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => Setting::get('smtp_host'),
            'mail.mailers.smtp.port' => (int) Setting::get('smtp_port', 587),
            'mail.mailers.smtp.username' => Setting::get('smtp_username'),
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.timeout' => 15,
            // "none" = tanpa enkripsi; selain itu STARTTLS dipakai otomatis bila server mendukung
            'mail.mailers.smtp.auto_tls' => Setting::get('smtp_encryption') !== 'none',
        ]);
        Mail::purge('smtp'); // buat ulang transport dengan konfigurasi baru
    }
}
