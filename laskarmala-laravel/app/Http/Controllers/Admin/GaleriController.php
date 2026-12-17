<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use App\Models\GalleryAlbum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class GaleriController extends Controller
{
    public function index(): View
    {
        $masterAssets = collect([
            ['label' => 'Logo Utama Ambalan', 'path' => '/master/logo.png', 'note' => 'Navbar & halaman Tentang Kami'],
            ['label' => 'Gambar Share (OpenGraph)', 'path' => '/master/og-share.jpg', 'note' => 'Pratinjau tautan WhatsApp/sosmed (1200×630)'],
            ['label' => 'Favicon Situs', 'path' => '/master/favicon.ico', 'note' => 'Ikon tab browser'],
            ['label' => 'Ikon Aplikasi', 'path' => '/master/icon.png', 'note' => 'Ikon standar situs'],
            ['label' => 'Ikon Apple Touch', 'path' => '/master/apple-icon.png', 'note' => 'Ikon layar utama iOS/iPadOS'],
            ['label' => 'Foto Anggota Beranda', 'path' => '/master/anggota.jpeg', 'note' => 'Foto bersama anggota di beranda (opsional)'],
        ])->filter(fn (array $asset): bool => is_file(public_path(ltrim($asset['path'], '/'))))->values();

        return view('admin.galeri.index', [
            'items' => Galeri::query()->with('album')->orderByDesc('created_at')->get(),
            'albums' => GalleryAlbum::query()->withCount('items')->orderBy('sort_order')->orderBy('name')->get(),
            'masterAssets' => $masterAssets,
        ]);
    }

    public function createAlbum(): View
    {
        return view('admin.galeri.album-form', ['album' => null]);
    }

    public function storeAlbum(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['is_published'] = $request->boolean('is_published');
        GalleryAlbum::query()->create($data);

        return to_route('admin.dashboard.galeri.index')->with('status', 'Album berhasil ditambahkan.');
    }

    public function editAlbum(GalleryAlbum $album): View
    {
        return view('admin.galeri.album-form', ['album' => $album]);
    }

    public function updateAlbum(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        if ($album->name !== $data['name']) {
            $data['slug'] = $this->uniqueSlug($data['name'], $album->getKey());
        }
        $data['is_published'] = $request->boolean('is_published');
        $album->update($data);

        return to_route('admin.dashboard.galeri.index')->with('status', 'Album berhasil diperbarui.');
    }

    public function destroyAlbum(GalleryAlbum $album): RedirectResponse
    {
        // Existing photos are retained and become unassigned through the schema's nullOnDelete FK.
        $album->delete();

        return to_route('admin.dashboard.galeri.index')->with('status', 'Album dihapus; dokumentasi tetap tersimpan.');
    }

    public function createItem(): View
    {
        return view('admin.galeri.item-form', ['item' => null, 'albums' => $this->albums()]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $this->validatedItem($request, false);
        $path = null;
        if ($data['type'] === 'foto') {
            $path = $request->file('file')->store('galeri/'.now()->year, 'public');
            if (! is_string($path)) return back()->withInput()->withErrors(['file' => 'Gagal menyimpan foto. Silakan coba kembali.']);
            $data['file_path'] = $path;
            $data['external_url'] = null;
        } else {
            $data['external_url'] = $data['video_url'];
            $data['file_path'] = null;
        }
        unset($data['file'], $data['video_url']);

        try {
            Galeri::query()->create($data);
        } catch (Throwable $exception) {
            if ($path) Storage::disk('public')->delete($path);
            throw $exception;
        }

        return to_route('admin.dashboard.galeri.index')->with('status', 'Dokumentasi berhasil ditambahkan.');
    }

    public function editItem(Galeri $item): View
    {
        return view('admin.galeri.item-form', ['item' => $item, 'albums' => $this->albums()]);
    }

    public function updateItem(Request $request, Galeri $item): RedirectResponse
    {
        $oldPath = $item->file_path;
        $request->merge(['type' => $item->type]); // The legacy form does not allow changing media type during edit.
        $data = $this->validatedItem($request, true);
        $newPath = null;
        if ($item->type === 'foto' && $request->hasFile('file')) {
            $newPath = $request->file('file')->store('galeri/'.now()->year, 'public');
            if (! is_string($newPath)) return back()->withInput()->withErrors(['file' => 'Gagal menyimpan foto. Silakan coba kembali.']);
            $data['file_path'] = $newPath;
        } elseif ($item->type === 'video') {
            $data['external_url'] = $data['video_url'];
        }
        unset($data['file'], $data['video_url'], $data['type']);

        try {
            DB::transaction(fn () => $item->update($data));
        } catch (Throwable $exception) {
            if ($newPath) Storage::disk('public')->delete($newPath);
            throw $exception;
        }
        $cleaned = ! $newPath || ! $this->managedPath($oldPath) || Storage::disk('public')->delete($oldPath);

        return to_route('admin.dashboard.galeri.index')->with('status', $cleaned
            ? 'Dokumentasi berhasil diperbarui.'
            : 'Dokumentasi berhasil diperbarui, tetapi berkas lama belum dapat dihapus.');
    }

    public function destroyItem(Galeri $item): RedirectResponse
    {
        $path = $item->file_path;
        DB::transaction(fn () => $item->delete());
        $cleaned = ! $this->managedPath($path) || Storage::disk('public')->delete($path);

        return to_route('admin.dashboard.galeri.index')->with('status', $cleaned
            ? 'Dokumentasi berhasil dihapus.'
            : 'Data dokumentasi dihapus, tetapi berkas media belum dapat dihapus.');
    }

    private function validatedItem(Request $request, bool $updating): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:220'],
            'type' => [$updating ? 'sometimes' : 'required', Rule::in(['foto', 'video'])],
            'album_id' => ['nullable', 'integer', 'exists:gallery_albums,id'],
            'caption' => ['nullable', 'string', 'max:10000'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'file' => [$updating ? 'nullable' : 'required_if:type,foto', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'video_url' => ['required_if:type,video', 'nullable', 'url', 'max:1000', function (string $attribute, mixed $value, $fail): void {
                if (! is_string($value) || parse_url($value, PHP_URL_SCHEME) !== 'https' || str_starts_with((string) parse_url($value, PHP_URL_PATH), '/master/')) {
                    $fail('Tautan video harus menggunakan HTTPS dan bukan aset master.');
                }
            }],
        ]);

        return $data;
    }

    private function albums()
    {
        return GalleryAlbum::query()->orderBy('sort_order')->orderBy('name')->get();
    }

    private function uniqueSlug(string $name, int|string|null $ignoreId = null): string
    {
        $base = trim(Str::limit(Str::slug($name), 170, ''), '-') ?: 'album';
        for ($suffix = 1; $suffix <= 20; $suffix++) {
            $candidate = $suffix === 1 ? $base : Str::limit($base, 175, '').'-'.$suffix;
            if (! GalleryAlbum::query()->where('slug', $candidate)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) return $candidate;
        }
        abort(409, 'Tidak dapat membuat slug album yang unik.');
    }

    private function managedPath(?string $path): bool
    {
        return is_string($path) && preg_match('#^galeri/[0-9]{4}/[A-Za-z0-9._-]+$#D', $path) === 1;
    }
}
