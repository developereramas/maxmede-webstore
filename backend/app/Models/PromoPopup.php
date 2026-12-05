<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Popup promosi webstore: gambar / video + musik latar opsional. Yang tayang = popup live dengan urutan terkecil. */
#[Fillable(['title', 'show_title', 'media_type', 'image', 'video', 'poster', 'music', 'music_volume', 'background_effect', 'effect_density', 'button_text', 'link_url',
    'display_on', 'frequency', 'delay_seconds', 'is_active', 'starts_at', 'ends_at', 'sort_order'])]
class PromoPopup extends Model
{
    /**
     * Batas ukuran (KB). Video + musik + sampul diunggah dalam satu form, jadi totalnya
     * (25 + 8 + 4 = 37 MB) harus tetap di bawah post_max_size di php.ini (40M).
     */
    public const MAX_VIDEO_KB = 25600; // 25 MB

    public const MAX_MUSIC_KB = 8192;  // 8 MB

    public const MAX_IMAGE_KB = 4096;  // 4 MB

    public const FREQUENCIES = [
        'session' => 'Sekali per kunjungan (sampai tab/browser ditutup)',
        'daily' => 'Sekali per hari',
        'once' => 'Sekali saja per pengunjung',
        'always' => 'Setiap kali halaman dibuka',
    ];

    /** Animasi latar di belakang popup (digambar di webstore, lihat PopupEffect.jsx). */
    public const EFFECTS = [
        'none' => 'Tanpa animasi',
        'christmas' => '🎄 Natal (salju, pohon, kado)',
        'snow' => '❄️ Salju',
        'newyear' => '🎆 Tahun Baru (kembang api)',
        'confetti' => '🎉 Konfeti',
        'ramadan' => '🌙 Ramadan / Lebaran',
        'imlek' => '🧧 Imlek',
        'valentine' => '💕 Valentine',
        'merdeka' => '❤️🤍 17 Agustus (merah putih)',
        'balloons' => '🎈 Balon (ulang tahun / anniversary)',
        'sakura' => '🌸 Kelopak bunga',
        'stars' => '✨ Bintang berkelip',
    ];

    public const DENSITIES = [
        'light' => 'Sedikit',
        'normal' => 'Sedang',
        'heavy' => 'Banyak',
    ];

    public const DISPLAY_ON = [
        'home' => 'Beranda saja',
        'all' => 'Semua halaman',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_title' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'music_volume' => 'integer',
            'delay_seconds' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Aktif dan sedang dalam periode tayang. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** Status untuk admin: Tayang, Terjadwal, Berakhir, Nonaktif. */
    public function statusLabel(): array
    {
        if (! $this->is_active) {
            return ['Nonaktif', 'badge-light-danger'];
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return ['Terjadwal', 'badge-light-warning'];
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return ['Berakhir', 'badge-light-secondary'];
        }

        return ['Tayang', 'badge-light-success'];
    }

    public function fileUrl(string $field): ?string
    {
        return $this->{$field} ? asset('storage/'.$this->{$field}) : null;
    }

    /** Data untuk webstore. */
    public function toApi(): array
    {
        $video = $this->media_type === 'video';

        return [
            'id' => $this->id,
            // Versi berubah tiap popup diedit, agar pengunjung yang sudah menutupnya melihat versi baru
            'version' => $this->id.'-'.optional($this->updated_at)->timestamp,
            'title' => $this->title,
            'show_title' => $this->show_title,
            'media_type' => $video ? 'video' : 'image',
            'image' => $video ? null : $this->fileUrl('image'),
            'video' => $video ? $this->fileUrl('video') : null,
            'poster' => $video ? $this->fileUrl('poster') : null,
            'music' => $this->fileUrl('music'),
            'music_volume' => $this->music_volume,
            'background_effect' => $this->background_effect ?: 'none',
            'effect_density' => $this->effect_density ?: 'normal',
            'button_text' => $this->button_text,
            'link_url' => $this->link_url,
            'display_on' => $this->display_on,
            'frequency' => $this->frequency,
            'delay_seconds' => $this->delay_seconds,
        ];
    }
}
