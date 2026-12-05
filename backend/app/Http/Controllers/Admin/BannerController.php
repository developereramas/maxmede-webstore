<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Banner slider beranda: Main Slider (kiri) dan Special Promotion (kanan). */
class BannerController extends Controller
{
    public function index(string $type): View
    {
        $banners = Banner::ofType($type)->ordered()->get();

        return view('admin.banners.index', compact('banners', 'type'));
    }

    public function create(string $type): View
    {
        $nextOrder = (int) Banner::ofType($type)->max('sort_order') + 1;
        $banner = new Banner(['type' => $type, 'is_active' => true, 'text_theme' => 'dark', 'sort_order' => $nextOrder]);

        return view('admin.banners.form', compact('banner', 'type'));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $data = $this->validated($request, $type, true);
        $data['type'] = $type;
        Banner::create($data);

        return redirect()->route('admin.banners.index', $type)->with('success', 'Slide berhasil ditambahkan.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', ['banner' => $banner, 'type' => $banner->type]);
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $this->validated($request, $banner->type, false);
        if (isset($data['image']) && $banner->image) {
            Storage::disk('public')->delete($banner->image);
        }
        $banner->update($data);

        return redirect()->route('admin.banners.index', $banner->type)->with('success', 'Slide berhasil diperbarui.');
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', $banner->is_active ? 'Slide diaktifkan.' : 'Slide dinonaktifkan.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }
        $banner->delete();

        return back()->with('success', 'Slide berhasil dihapus.');
    }

    private function validated(Request $request, string $type, bool $creating): array
    {
        $data = $request->validate([
            'tag' => ['nullable', 'string', 'max:100'],
            'badge' => ['nullable', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'highlight' => ['nullable', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'button_text' => ['nullable', 'string', 'max:50'],
            // Link di dalam toko diawali "/" (mis. /shop?category=mede) atau URL lengkap https://...
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#i'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'text_theme' => ['required', Rule::in(array_keys(Banner::TEXT_THEMES))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'link_url.regex' => 'Link harus diawali "/" (halaman toko, mis. /shop) atau "https://".',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        // Kolom yang tidak dipakai dikosongkan. Main Slider hanya menampilkan gambar dan tombol (pojok kiri bawah);
        // judulnya dipakai sebagai nama slide (tidak tampil). Teks kecil, label, kata disorot, dan deskripsi tidak dipakai.
        $unused = $type === 'main'
            ? ['subtitle', 'tag', 'badge', 'highlight', 'description']
            : ['tag', 'badge', 'highlight'];
        foreach ($unused as $field) {
            $data[$field] = null;
        }

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('banners', 'public');
        } else {
            unset($data['image']);
        }

        return $data;
    }
}
