<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    protected $fillable = ['user_id', 'content_id', 'option_ids', 'answered_at', 'is_correct'];
    protected $casts = [
        'option_ids'  => 'array',
        'answered_at' => 'datetime',
        'is_correct'  => 'boolean',
    ];

    // Relasi ke tabel users (peserta quiz)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke tabel contents (media yang menjadi jawaban benar)
    public function content()
    {
        return $this->belongsTo(Content::class);
    }
}
