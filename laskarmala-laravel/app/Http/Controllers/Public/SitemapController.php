<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Support\PublicSiteUrl;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $baseUrl = PublicSiteUrl::base();
        $pages = collect(['', '/tentang', '/hacks', '/galeri', '/jelajahi', '/jelajahi/kuis', '/jelajahi/semaphore', '/jelajahi/tantangan', '/jelajahi/pencapaian', '/dewan', '/kontak'])
            ->map(fn (string $path): array => [
                'loc' => $baseUrl.$path,
                'changeFrequency' => 'weekly',
                'priority' => in_array($path, ['/hacks', '/galeri', '/jelajahi', '/jelajahi/kuis', '/jelajahi/semaphore', '/jelajahi/tantangan', '/jelajahi/pencapaian'], true) ? '0.9' : '0.6',
                'lastModified' => null,
            ]);

        $posts = Berita::query()->published()->orderByDesc('published_at')->get(['slug', 'published_at'])
            ->map(fn (Berita $berita): array => [
                'loc' => $baseUrl.'/galeri/'.rawurlencode($berita->slug),
                'changeFrequency' => null,
                'priority' => '0.8',
                'lastModified' => $berita->published_at?->format('Y-m-d'),
            ]);

        return response()->view('public.sitemap', [
            'entries' => $pages->concat($posts),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
