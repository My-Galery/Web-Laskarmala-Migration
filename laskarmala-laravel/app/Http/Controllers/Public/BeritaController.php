<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Galeri;
use App\Services\BeritaContent;
use App\Support\BeritaCategories;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class BeritaController extends Controller
{
    public function index(): View
    {
        $items = Berita::query()->published()->with('category')->orderByDesc('published_at')->orderByDesc('id')->get();
        $content = app(BeritaContent::class);
        $newsData = $items->map(function (Berita $item) use ($content): array {
            $plain = $content->plainText($item->content ?? []);

            return [
                'slug' => $item->slug,
                'title' => $item->title,
                'excerpt' => $item->excerpt,
                'category' => $item->category_name ?? 'Berita',
                'date' => $item->published_at?->format('Y-m-d'),
                'author' => $item->author_name,
                'readingMinutes' => max(1, (int) ceil(count(preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY) ?: []) / 200)),
            ];
        })->values();

        return view('public.berita.index', [
            'items' => $items,
            'newsData' => $newsData,
            'categories' => BeritaCategories::ALL,
            'galleryItems' => Galeri::query()->where(function ($query): void {
                $query->whereNull('album_id')->orWhereHas('album', fn ($albumQuery) => $albumQuery->where('is_published', true));
            })->orderByDesc('created_at')->get()
                ->map(fn (Galeri $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => $item->type,
                    'url' => $item->type === 'foto'
                        ? ($item->file_path ? Storage::disk('public')->url($item->file_path) : $item->legacy_url)
                        : $item->external_url,
                ])->filter(fn (array $item): bool => filled($item['url']))->values(),
        ]);
    }

    public function show(string $slug): View
    {
        $berita = Berita::query()->published()->with('category')->where('slug', $slug)->firstOrFail();
        $related = Berita::query()->published()->with('category')->where('category_id', $berita->category_id)
            ->whereKeyNot($berita->getKey())->orderByDesc('published_at')->limit(2)->get();
        $body = collect($berita->content ?? [])->map(fn (array $block) => implode(' ', $block['items'] ?? [$block['text'] ?? '']))->implode(' ');

        return view('public.berita.show', [
            'berita' => $berita,
            'related' => $related,
            'readingMinutes' => max(1, (int) ceil(str_word_count(strip_tags($body)) / 200)),
            'bodyText' => $body,
        ]);
    }
}
