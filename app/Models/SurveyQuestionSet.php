<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Set soal (dan urutan pilihan) yang dikunci untuk satu peserta pada satu percobaan. */
class SurveyQuestionSet extends Model
{
    use HasUuids;

    protected $fillable = ['course_lesson_id', 'user_id', 'attempt_number', 'question_ids', 'option_order'];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'question_ids' => 'array',
            'option_order' => 'array',
        ];
    }
}
