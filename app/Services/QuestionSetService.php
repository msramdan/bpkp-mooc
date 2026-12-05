<?php

namespace App\Services;

use App\Models\CourseLesson;
use App\Models\SurveyQuestion;
use App\Models\SurveyQuestionSet;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;

/**
 * Soal acak dari bank soal.
 *
 * - Jumlah soal per aktivitas (question_count) tidak pernah melebihi isi bank soal.
 * - Set soal + urutan pilihan dibuat sekali per peserta per percobaan dan DIKUNCI di
 *   survey_question_sets: refresh / buka di tab lain menampilkan set yang sama.
 * - Percobaan berikutnya (Kerjakan lagi / setelah reset admin) mendapat set acak baru.
 * - Penilaian & rekap memakai salinan set di survey_responses, bukan seluruh bank soal.
 */
class QuestionSetService
{
    public function isRandomized(CourseLesson $lesson): bool
    {
        return (int) $lesson->question_count > 0 || $lesson->shuffle_questions || $lesson->shuffle_options;
    }

    /** Nomor percobaan berikutnya; rumus sama dengan SurveyAttemptService::submit (termasuk yang di-reset). */
    public function nextAttemptNumber(User $user, CourseLesson $lesson): int
    {
        return ((int) SurveyResponse::query()
            ->where('user_id', $user->id)
            ->where('course_lesson_id', $lesson->id)
            ->max('attempt_number')) + 1;
    }

    /**
     * Set soal untuk satu percobaan. $create = false hanya membaca (dipakai saat kirim jawaban,
     * agar peserta tidak bisa mengirim untuk set yang tidak pernah ditampilkan).
     */
    public function forAttempt(User $user, CourseLesson $lesson, int $attempt, bool $create = true): ?SurveyQuestionSet
    {
        $lesson->loadMissing('survey.questions.options');
        $bank = $lesson->survey?->questions ?? collect();

        $existing = $this->find($user, $lesson, $attempt);
        if ($existing) {
            // Bank soal diganti total sejak set dibuat: set lama tidak lagi berlaku.
            if (self::arrange($bank, $existing->question_ids, null)->isNotEmpty() || ! $create) {
                return $existing;
            }
            $existing->delete();
        }

        if (! $create || $bank->isEmpty()) {
            return null;
        }

        [$ids, $optionOrder] = $this->build($lesson, $bank);

        try {
            return SurveyQuestionSet::query()->create([
                'course_lesson_id' => $lesson->id,
                'user_id' => $user->id,
                'attempt_number' => $attempt,
                'question_ids' => $ids,
                'option_order' => $optionOrder ?: null,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Dua tab membuka bersamaan: pakai set yang lebih dulu tersimpan.
            return $this->find($user, $lesson, $attempt);
        }
    }

    /** Jumlah soal yang benar-benar dipakai (tidak melebihi isi bank). */
    public static function effectiveCount(CourseLesson $lesson, int $bankSize): int
    {
        $n = (int) $lesson->question_count;

        return $n > 0 ? min($n, $bankSize) : $bankSize;
    }

    /**
     * Susun soal sesuai set. $ids null = semua soal urut bank (perilaku lama).
     * Soal yang sudah dihapus dari bank dilewati; pilihan baru (ditambah setelah set dibuat) ditaruh di akhir.
     *
     * @param  Collection<int, SurveyQuestion>  $questions
     * @return Collection<int, SurveyQuestion>
     */
    public static function arrange(Collection $questions, ?array $ids, ?array $optionOrder): Collection
    {
        if ($ids === null) {
            return $questions->values();
        }

        $byId = $questions->keyBy(fn ($q) => (string) $q->id);
        $out = collect();
        foreach ($ids as $id) {
            $q = $byId->get((string) $id);
            if (! $q) {
                continue;
            }
            $order = $optionOrder[(string) $id] ?? null;
            if (is_array($order) && $q->relationLoaded('options')) {
                $pos = array_flip(array_map('strval', $order));
                $q = clone $q;
                $q->setRelation('options', $q->options
                    ->sortBy(fn ($o) => $pos[(string) $o->id] ?? (PHP_INT_MAX - 1000 + (int) $o->urutan))
                    ->values());
            }
            $out->push($q);
        }

        return $out;
    }

    /** @return array{0: list<string>, 1: array<string, list<string>>} */
    private function build(CourseLesson $lesson, Collection $bank): array
    {
        $count = self::effectiveCount($lesson, $bank->count());

        $picked = $count < $bank->count() ? $bank->shuffle()->take($count) : $bank;
        $picked = $lesson->shuffle_questions
            ? $picked->shuffle()
            : $picked->sortBy(fn ($q) => [(int) $q->urutan, (string) $q->id]); // urutan bank

        $optionOrder = [];
        if ($lesson->shuffle_options) {
            foreach ($picked as $q) {
                if (in_array($q->type, ['radio', 'checkbox'], true) && $q->options->count() > 1) {
                    $optionOrder[(string) $q->id] = $q->options->pluck('id')->map(fn ($id) => (string) $id)->shuffle()->values()->all();
                }
            }
        }

        return [$picked->pluck('id')->map(fn ($id) => (string) $id)->values()->all(), $optionOrder];
    }

    private function find(User $user, CourseLesson $lesson, int $attempt): ?SurveyQuestionSet
    {
        return SurveyQuestionSet::query()
            ->where('course_lesson_id', $lesson->id)
            ->where('user_id', $user->id)
            ->where('attempt_number', $attempt)
            ->first();
    }

    /** Hapus set yang belum dikerjakan (dipanggil saat admin mengubah bank / aturan acak aktivitas). */
    public static function discardUnsubmitted(CourseLesson $lesson): int
    {
        return SurveyQuestionSet::query()
            ->where('course_lesson_id', $lesson->id)
            ->whereNotExists(function ($q): void {
                $q->selectRaw('1')->from('survey_responses as r')
                    ->whereColumn('r.course_lesson_id', 'survey_question_sets.course_lesson_id')
                    ->whereColumn('r.user_id', 'survey_question_sets.user_id')
                    ->whereColumn('r.attempt_number', 'survey_question_sets.attempt_number');
            })
            ->delete();
    }
}
