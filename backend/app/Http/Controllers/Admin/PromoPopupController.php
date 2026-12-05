<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoPopup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Popup promosi webstore: gambar atau video, musik latar opsional. */
class PromoPopupController extends Controller
{
    private const FILES = [
        'image' => 'popups/images',
        'video' => 'popups/videos',
        'poster' => 'popups/posters',
        'music' => 'popups/music',
    ];

    public function index(): View
    {
        $popups = PromoPopup::ordered()->get();
        $liveId = PromoPopup::live()->ordered()->value('id');

        return view('admin.popups.index', compact('popups', 'liveId'));
    }

    public function create(): View
    {
        $popup = new PromoPopup([
            'is_active' => true, 'media_type' => 'image', 'display_on' => 'home', 'frequency' => 'session',
            'delay_seconds' => 2, 'music_volume' => 60, 'background_effect' => 'none', 'effect_density' => 'normal', 'sort_order' => (int) PromoPopup::max('sort_order') + 1,
        ]);

        return view('admin.popups.form', compact('popup'));
    }

    public function store(Request $request): RedirectResponse
    {
        $popup = new PromoPopup;
        $popup->fill($this->validated($request, $popup))->save();

        return redirect()->route('admin.popups.index')->with('success', 'Popup promosi ditambahkan.');
    }

    public function edit(PromoPopup $popup): View
    {
        return view('admin.popups.form', compact('popup'));
    }

    public function update(Request $request, PromoPopup $popup): RedirectResponse
    {
        $popup->update($this->validated($request, $popup));

        return redirect()->route('admin.popups.index')->with('success', 'Popup promosi diperbarui.');
    }

    public function toggle(PromoPopup $popup): RedirectResponse
    {
        $popup->update(['is_active' => ! $popup->is_active]);

        return back()->with('success', $popup->is_active ? 'Popup diaktifkan.' : 'Popup dinonaktifkan.');
    }

    public function destroy(PromoPopup $popup): RedirectResponse
    {
        Storage::disk('public')->delete(array_values(array_filter($popup->only(array_keys(self::FILES)))));
        $popup->delete();

        return back()->with('success', 'Popup promosi dihapus.');
    }

    private function validated(Request $request, PromoPopup $popup): array
    {
        $isVideo = $request->input('media_type') === 'video';

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'media_type' => ['required', Rule::in(['image', 'video'])],
            'image' => [! $isVideo && ! $popup->image ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.PromoPopup::MAX_IMAGE_KB],
            'video' => [$isVideo && ! $popup->video ? 'required' : 'nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.PromoPopup::MAX_VIDEO_KB],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.PromoPopup::MAX_IMAGE_KB],
            'music' => ['nullable', 'file', 'mimes:mp3,m4a,ogg,wav,aac', 'max:'.PromoPopup::MAX_MUSIC_KB],
            'music_volume' => ['nullable', 'integer', 'min:0', 'max:100'],
            'background_effect' => ['required', Rule::in(array_keys(PromoPopup::EFFECTS))],
            'effect_density' => ['required', Rule::in(array_keys(PromoPopup::DENSITIES))],
            'button_text' => ['nullable', 'string', 'max:50'],
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#i'],
            'display_on' => ['required', Rule::in(array_keys(PromoPopup::DISPLAY_ON))],
            'frequency' => ['required', Rule::in(array_keys(PromoPopup::FREQUENCIES))],
            'delay_seconds' => ['nullable', 'integer', 'min:0', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'image.required' => 'Pilih gambar popup.',
            'video.required' => 'Pilih file video popup.',
            'image.max' => 'Ukuran gambar maksimal '.intdiv(PromoPopup::MAX_IMAGE_KB, 1024).' MB.',
            'video.mimetypes' => 'Video harus berformat MP4, WEBM, atau MOV.',
            'video.max' => 'Ukuran video maksimal '.intdiv(PromoPopup::MAX_VIDEO_KB, 1024).' MB.',
            'video.uploaded' => 'Video gagal diunggah, kemungkinan melebihi batas ukuran server.',
            'music.mimes' => 'Musik harus berformat MP3, M4A, AAC, OGG, atau WAV.',
            'music.max' => 'Ukuran musik maksimal '.intdiv(PromoPopup::MAX_MUSIC_KB, 1024).' MB.',
            'music.uploaded' => 'Musik gagal diunggah, kemungkinan melebihi batas ukuran server.',
            'link_url.regex' => 'Link harus diawali "/" (halaman toko, mis. /shop) atau "https://".',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $data['show_title'] = $request->boolean('show_title');
        $data['is_active'] = $request->boolean('is_active');
        $data['music_volume'] = (int) ($data['music_volume'] ?? 60);
        $data['delay_seconds'] = (int) ($data['delay_seconds'] ?? 0);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if (empty($data['link_url'])) {
            $data['button_text'] = null;
        }

        $disk = Storage::disk('public');
        foreach (self::FILES as $field => $dir) {
            if ($request->hasFile($field)) {
                if ($popup->{$field}) {
                    $disk->delete($popup->{$field});
                }
                $data[$field] = $request->file($field)->store($dir, 'public');
            } elseif ($request->boolean('remove_'.$field) && $popup->{$field}) {
                $disk->delete($popup->{$field});
                $data[$field] = null;
            } else {
                unset($data[$field]);
            }
        }

        return $data;
    }
}
