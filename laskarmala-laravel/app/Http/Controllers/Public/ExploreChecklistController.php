<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ExploreModule;
use App\Services\ExploreDailyChallengeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ExploreChecklistController extends Controller
{
    public function retired(): Response
    {
        abort(410);
    }

    public function index(Request $request, ExploreDailyChallengeService $challenges): View
    {
        $module = ExploreModule::query()->active()->where('type', 'checklist')->first();
        $release = null;
        if ($module) {
            $releaseQuery = $module->releases()->publiclyAvailable()->whereHas('checklistItems');
            if ($request->query('release') !== null) {
                $releaseId = $request->query('release');
                if ((! is_string($releaseId) && ! is_int($releaseId)) || ! ctype_digit((string) $releaseId)) abort(404);
                $releaseQuery->whereKey((int) $releaseId);
            } else {
                $releaseQuery->orderByDesc('version_major')->orderByDesc('version_minor');
            }
            $release = $releaseQuery->select(['id', 'explore_module_id', 'title', 'version_major', 'version_minor', 'status'])->first();
        }

        $items = $release
            ? $release->checklistItems()
                ->with('category:id,name,slug,sort_order')
                ->orderBy('explore_category_id')->orderBy('sort_order')->orderBy('title')
                ->get(['id', 'explore_release_id', 'explore_category_id', 'content_key', 'title', 'description', 'learning_objective', 'instruction', 'mastery_criteria', 'sort_order'])
            : collect();

        $groups = $this->groupItems($items);

        $daily = $challenges->current();
        $challengeKey = $daily && $daily['type'] === 'checklist' && $release
            && (int) $daily['release_id'] === (int) $release->id ? $daily['content_key'] : null;
        $challengeDate = $challengeKey ? $challenges->today() : null;
        return view('public.checklist.index', compact('module', 'release', 'items', 'groups', 'challengeKey', 'challengeDate'));
    }

    /** @param Collection<int, \App\Models\ExploreChecklistItem> $items */
    private function groupItems(Collection $items): Collection
    {
        return $items->groupBy(fn ($item): string => $item->category?->id === null ? 'uncategorized' : (string) $item->category->id)
            ->map(function (Collection $categoryItems, string $key): array {
                $category = $categoryItems->first()->category;
                return [
                    'key' => $key,
                    'name' => $category?->name ?? 'Keterampilan lainnya',
                    'items' => $categoryItems,
                ];
            })->sortBy(fn (array $group): int => $group['items']->first()->category?->sort_order ?? PHP_INT_MAX)
            ->values();
    }
}
