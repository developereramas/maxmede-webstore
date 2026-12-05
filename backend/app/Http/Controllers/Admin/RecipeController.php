<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Menu "Receipt": upload video resep yang tampil di posisi Special Promotion beranda. */
class RecipeController extends Controller
{
    public function index(): View
    {
        $recipes = Recipe::ordered()->get();

        return view('admin.recipes.index', compact('recipes'));
    }

    public function create(): View
    {
        $recipe = new Recipe(['is_active' => true, 'sort_order' => (int) Recipe::max('sort_order') + 1]);

        return view('admin.recipes.form', compact('recipe'));
    }

    public function store(Request $request): RedirectResponse
    {
        Recipe::create($this->validated($request, true));

        return redirect()->route('admin.recipes.index')->with('success', 'Video resep berhasil ditambahkan.');
    }

    public function edit(Recipe $recipe): View
    {
        return view('admin.recipes.form', compact('recipe'));
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $this->validated($request, false);
        $disk = Storage::disk('public');

        foreach (['video', 'poster'] as $field) {
            if (isset($data[$field]) && $recipe->{$field}) {
                $disk->delete($recipe->{$field});
            }
        }
        if ($request->boolean('remove_poster') && ! isset($data['poster']) && $recipe->poster) {
            $disk->delete($recipe->poster);
            $data['poster'] = null;
        }
        $recipe->update($data);

        return redirect()->route('admin.recipes.index')->with('success', 'Video resep berhasil diperbarui.');
    }

    public function toggle(Recipe $recipe): RedirectResponse
    {
        $recipe->update(['is_active' => ! $recipe->is_active]);

        return back()->with('success', $recipe->is_active ? 'Video resep diaktifkan.' : 'Video resep dinonaktifkan.');
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        Storage::disk('public')->delete(array_filter([$recipe->video, $recipe->poster]));
        $recipe->delete();

        return back()->with('success', 'Video resep berhasil dihapus.');
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'video' => [$creating ? 'required' : 'nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.Recipe::MAX_VIDEO_KB],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'button_text' => ['nullable', 'string', 'max:50'],
            'link_url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#i'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'video.required' => 'Pilih file video resep.',
            'video.mimetypes' => 'Video harus berformat MP4, WEBM, atau MOV.',
            'video.max' => 'Ukuran video maksimal '.intdiv(Recipe::MAX_VIDEO_KB, 1024).' MB.',
            'video.uploaded' => 'Video gagal diunggah, kemungkinan melebihi batas ukuran server.',
            'link_url.regex' => 'Link harus diawali "/" (halaman toko, mis. /shop) atau "https://".',
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        foreach (['video' => 'recipes/videos', 'poster' => 'recipes/posters'] as $field => $dir) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store($dir, 'public');
            } else {
                unset($data[$field]);
            }
        }

        return $data;
    }
}
