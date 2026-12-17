<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBeritaRequest;
use App\Http\Requests\UpdateBeritaRequest;
use App\Models\Berita;
use App\Models\Category;
use App\Services\BeritaContent;
use App\Services\ContentQualityChecker;
use App\Support\BeritaCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BeritaController extends Controller
{
    public function index(): View
    {
        return view('admin.berita.index', [
            'berita' => Berita::query()->orderByDesc('published_at')->orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.berita.create', ['date' => now()->toDateString()]);
    }

    public function store(StoreBeritaRequest $request, BeritaContent $content, ContentQualityChecker $checker): RedirectResponse
    {
        return $this->persist($request, null, $content, $checker);
    }

    public function edit(Berita $berita): View
    {
        return view('admin.berita.edit', [
            'berita' => $berita,
            'date' => $berita->published_at?->format('Y-m-d') ?? now()->toDateString(),
            'body' => $this->content()->blocksToText($berita->content ?? []),
        ]);
    }

    public function update(UpdateBeritaRequest $request, Berita $berita, BeritaContent $content, ContentQualityChecker $checker): RedirectResponse
    {
        return $this->persist($request, $berita, $content, $checker);
    }

    public function destroy(Berita $berita): RedirectResponse
    {
        $berita->delete();

        return to_route('admin.dashboard.berita.index')->with('status', 'Berita berhasil dihapus.');
    }

    private function persist(StoreBeritaRequest $request, ?Berita $berita, BeritaContent $content, ContentQualityChecker $checker): RedirectResponse
    {
        $data = $request->validated();
        $tags = $content->parseTags($data['tags'] ?? null);
        $blocks = $content->parseBody($data['body']);
        $others = Berita::query()->when($berita, fn ($query) => $query->whereKeyNot($berita->getKey()))
            ->limit(300)->get(['id', 'title', 'content'])->map(fn (Berita $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'text' => $content->plainText($item->content ?? []),
            ])->all();
        $report = $checker->check($data['title'], $data['excerpt'], $data['body'], $tags, $others);

        if ($data['intent'] === 'check') {
            return back()->withInput()->with('quality_report', $report)->with('status', 'Pemeriksaan selesai; perubahan belum disimpan.');
        }

        if ($report['blockers'] !== []) {
            return back()->withInput()->with('quality_report', $report)->withErrors(['quality' => 'Perbaiki penghambat sebelum menerbitkan.']);
        }

        if ($report['warnings'] !== [] && ! $request->boolean('confirm_warnings')) {
            return back()->withInput()->with('quality_report', $report)->withErrors(['confirm_warnings' => 'Konfirmasi bahwa peringatan sudah dibaca.']);
        }

        DB::transaction(function () use ($data, $berita, $tags, $blocks, $content): void {
            $category = Category::query()->firstOrCreate([
                'type' => 'berita',
                'slug' => Str::slug($data['category']),
            ], ['name' => $data['category']]);

            $item = $berita ?? new Berita;
            $item->fill([
                'category_id' => $category->id,
                'category_label' => $data['category'],
                'title' => $data['title'],
                'excerpt' => $data['excerpt'],
                'published_at' => Carbon::createFromFormat('!Y-m-d', $data['date'], config('app.timezone')),
                'author_name' => $data['author'],
                'tags' => $tags,
                'content' => $blocks,
                'status' => 'published',
            ]);

            if (! $item->exists) {
                $item->slug = $this->uniqueSlug($data['title']);
            }

            $item->save();
        });

        return to_route('admin.dashboard.berita.index')->with('status', $berita ? 'Berita berhasil diperbarui.' : 'Berita berhasil diterbitkan.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 80, '');
        $base = trim($base, '-') ?: 'berita';

        for ($suffix = 1; $suffix <= 5; $suffix++) {
            $candidate = $suffix === 1 ? $base : Str::limit($base, 77, '').'-'.$suffix;

            if (! Berita::query()->where('slug', $candidate)->exists()) {
                return $candidate;
            }
        }

        abort(409, 'Tidak dapat membuat slug unik untuk berita ini.');
    }

    private function content(): BeritaContent
    {
        return app(BeritaContent::class);
    }
}
