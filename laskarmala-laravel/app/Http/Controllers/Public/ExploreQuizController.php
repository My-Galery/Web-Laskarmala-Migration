<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ExploreModule;
use App\Models\ExploreQuizQuestion;
use App\Models\ExploreRelease;
use App\Services\ExploreDailyChallengeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExploreQuizController extends Controller
{
    public function index(): View
    {
        $modules = ExploreModule::query()
            ->active()
            ->where('type', 'quiz')
            ->with(['releases' => fn ($query) => $query->publiclyAvailable()
                ->select(['id', 'explore_module_id', 'title', 'version_major', 'version_minor', 'status'])
                ->whereHas('quizQuestions')
                ->withCount('quizQuestions')
                ->orderByDesc('version_major')
                ->orderByDesc('version_minor')])
            ->get();

        $quizzes = $modules->map(function (ExploreModule $module): ?array {
            $release = $module->releases->first();
            if (! $release) {
                return null;
            }

            $categories = ExploreQuizQuestion::query()
                ->where('explore_release_id', $release->id)
                ->whereNotNull('explore_category_id')
                ->with('category:id,name')
                ->get(['explore_category_id'])
                ->pluck('category.name')
                ->filter()
                ->unique()
                ->values();

            return [
                'release' => $release,
                'module' => $module,
                'question_count' => $release->quiz_questions_count,
                'categories' => $categories,
            ];
        })->filter()->values();

        return view('public.quiz.index', ['quizzes' => $quizzes]);
    }

    public function start(int $release): View
    {
        $quiz = $this->publishedQuiz($release, withAnswers: false);

        return view('public.quiz.play', ['quiz' => $quiz]);
    }

    public function submit(Request $request, int $release, ExploreDailyChallengeService $challenges): View
    {
        $quiz = $this->publishedQuiz($release, withAnswers: true);
        $questionIds = $quiz->quizQuestions->modelKeys();

        $validator = Validator::make($request->all(), [
            'answers' => ['sometimes', 'array', 'max:'.count($questionIds)],
            'answers.*' => ['required', 'integer', 'min:1'],
        ]);

        $validator->after(function ($validator) use ($request, $questionIds, $quiz): void {
            $submittedAnswers = $request->input('answers', []);
            if (! is_array($submittedAnswers)) {
                return;
            }

            foreach (array_keys($submittedAnswers) as $questionId) {
                if (! ctype_digit((string) $questionId)
                    || (string) (int) $questionId !== (string) $questionId
                    || ! in_array((int) $questionId, $questionIds, true)) {
                    $validator->errors()->add('answers', 'Ada soal yang tidak termasuk dalam versi kuis ini.');
                    return;
                }
            }

            foreach ($submittedAnswers as $questionId => $optionId) {
                if (! is_scalar($optionId) || ! ctype_digit((string) $optionId)) {
                    continue;
                }
                $question = $quiz->quizQuestions->firstWhere('id', (int) $questionId);
                if (! $question || ! $question->options->contains('id', (int) $optionId)) {
                    $validator->errors()->add('answers.'.$questionId, 'Pilihan jawaban tidak cocok dengan soal ini.');
                }
            }
        });

        $data = $validator->validate();
        $answers = collect($data['answers'] ?? [])->mapWithKeys(
            fn ($optionId, $questionId): array => [(int) $questionId => (int) $optionId],
        );

        $details = $quiz->quizQuestions->map(function (ExploreQuizQuestion $question) use ($answers): array {
            $selectedId = $answers->get($question->id);
            $selected = $selectedId ? $question->options->firstWhere('id', $selectedId) : null;
            $correct = $question->options->firstWhere('is_correct', true);

            return [
                'question' => $question,
                'selected' => $selected,
                'correct' => $correct,
                'is_correct' => $selected !== null && $selected->is_correct,
            ];
        });

        $correctCount = $details->where('is_correct', true)->count();
        $questionCount = $details->count();

        $daily = $challenges->current();
        $dailyDate = $daily && $daily['type'] === 'quiz' && (int) $daily['release_id'] === (int) $quiz->id ? $daily['date'] : null;

        return view('public.quiz.result', [
            'quiz' => $quiz,
            'details' => $details,
            'correct_count' => $correctCount,
            'incorrect_count' => $questionCount - $correctCount,
            'unanswered_count' => $questionCount - $answers->count(),
            'score' => $questionCount > 0 ? (int) round($correctCount / $questionCount * 100) : 0,
            'dailyDate' => $dailyDate,
        ]);
    }

    private function publishedQuiz(int $releaseId, bool $withAnswers): ExploreRelease
    {
        $optionColumns = ['id', 'explore_quiz_question_id', 'label', 'sort_order'];
        if ($withAnswers) {
            $optionColumns[] = 'is_correct';
        }

        return ExploreRelease::query()
            ->publiclyAvailable()
            ->whereKey($releaseId)
            ->select(['id', 'explore_module_id', 'title', 'version_major', 'version_minor', 'status'])
            ->whereHas('module', fn ($query) => $query->active()->where('type', 'quiz'))
            ->whereHas('quizQuestions')
            ->with([
                'module:id,name,type',
                'quizQuestions' => fn ($query) => $query
                    ->select(['id', 'explore_release_id', 'explore_category_id', 'prompt', 'explanation', 'sort_order'])
                    ->orderBy('sort_order'),
                'quizQuestions.options' => fn ($query) => $query
                    ->select($optionColumns)
                    ->orderBy('sort_order'),
            ])
            ->firstOrFail();
    }
}
