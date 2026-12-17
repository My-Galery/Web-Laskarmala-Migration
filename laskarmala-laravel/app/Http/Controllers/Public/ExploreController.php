<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\ExploreModule;
use App\Models\Hack;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function index(): View
    {
        $modules = ExploreModule::query()
            ->active()
            ->whereIn('type', ['quiz', 'semaphore'])
            ->with(['releases' => fn ($query) => $query->publiclyAvailable()
                ->select(['id', 'explore_module_id', 'version_major', 'version_minor', 'status', 'released_at'])
                ->orderByDesc('version_major')
                ->orderByDesc('version_minor')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $moduleCards = $modules->map(function (ExploreModule $module): array {
            $release = $module->releases->first();
            $isQuiz = $module->type === 'quiz';

            return [
                'name' => $module->name,
                'description' => match ($module->type) {
                    'quiz' => 'Uji pengetahuan kepramukaan melalui soal yang disusun oleh ambalan.',
                    default => 'Kenali cara menyampaikan pesan menggunakan isyarat semaphore.',
                },
                'label' => $isQuiz ? 'Kuis Pramuka' : 'Simulator Semaphore',
                'version' => $release?->version_label,
                'is_ready' => $release !== null,
                'href' => match ($module->type) {
                    'quiz' => route('explore.quiz.index'),
                    default => route('explore.semaphore.index'),
                },
            ];
        });

        $news = Berita::query()
            ->published()
            ->with('category')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get(['id', 'category_id', 'slug', 'title', 'excerpt', 'category_label', 'published_at']);

        $hacks = Hack::query()
            ->where('status', 'published')
            ->with('category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get(['id', 'category_id', 'slug', 'title', 'category_label', 'summary']);

        return view('public.explore.index', [
            'modules' => $moduleCards,
            'news' => $news,
            'hacks' => $hacks,
        ]);
    }
}
