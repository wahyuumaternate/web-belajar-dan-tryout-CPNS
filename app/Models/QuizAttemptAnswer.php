<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttemptAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'quiz_attempt_id', 'question_id', 'question_option_id', 'is_correct', 'points', 'is_flagged', 'answered_at',
        'answer_seq', 'flag_seq',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'points' => 'integer',
            'is_flagged' => 'boolean',
            'answered_at' => 'datetime',
            'answer_seq' => 'integer',
            'flag_seq' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<QuizAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * @return BelongsTo<QuestionOption, $this>
     */
    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }
}
