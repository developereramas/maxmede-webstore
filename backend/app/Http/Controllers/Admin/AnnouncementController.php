<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pesan promosi header webstore (pojok kiri atas). */
class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', ['announcements' => Announcement::ordered()->get()]);
    }

    public function create(): View
    {
        $announcement = new Announcement(['is_active' => true, 'sort_order' => (int) Announcement::max('sort_order') + 1]);

        return view('admin.announcements.form', compact('announcement'));
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::create($this->validated($request));

        return redirect()->route('admin.announcements.index')->with('success', 'Pesan promosi ditambahkan.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return redirect()->route('admin.announcements.index')->with('success', 'Pesan promosi diperbarui.');
    }

    public function toggle(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('success', $announcement->is_active ? 'Pesan diaktifkan.' : 'Pesan dinonaktifkan.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Pesan promosi dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'highlight' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:255'],
            // Halaman toko diawali "/" (mis. /shop?on_sale=1) atau URL lengkap https://...
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#i'],
            'link_text' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'message.required' => 'Isi pesan promosi wajib diisi.',
            'link_url.regex' => 'Link harus diawali "/" (halaman toko, mis. /shop) atau "https://".',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        if (empty($data['link_url'])) {
            $data['link_text'] = null;
        }

        return $data;
    }
}
