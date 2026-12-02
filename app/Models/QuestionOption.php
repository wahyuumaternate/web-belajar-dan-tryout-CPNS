<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionOption extends Model
{
    use HasFactory;

    /** Kunci jawaban dan poin TKP tidak pernah ikut terserialisasi ke browser. */
    protected $fillable = ['question_id', 'option_text', 'is_correct', 'points', 'order'];

    protected $hidden = ['is_correct', 'points'];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'points' => 'integer',
            'order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
