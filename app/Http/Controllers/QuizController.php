<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Quiz "Guess the Title": tebak judul media dari sinopsisnya.
 *
 * Aturan bisnis yang ditegakkan di sini (backend):
 * - Respon soal TIDAK pernah memuat/menandai jawaban benar dan TIDAK memuat cover.
 * - Kebenaran jawaban dinilai backend (bandingkan option_id vs content_id).
 * - Satu soal hanya bisa dijawab sekali (409 jika sudah dijawab).
 * - Soal & skor hanya milik user yang sedang login (403 untuk user lain).
 * - user_id selalu diambil dari user terautentikasi (JWT), bukan dari request.
 */
class QuizController extends Controller
{
    // POST /api/quiz/question — buat 1 soal baru (sinopsis + 4 opsi judul)
    public function createQuestion(Request $request)
    {
        $userId = auth('api')->id(); // dari JWT, bukan dari body

        $contents = Content::query()
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->inRandomOrder()
            ->limit(4)
            ->get(['id', 'title', 'description']);

        if ($contents->count() < 4) {
            return response()->json([
                'error' => 'Not enough media with a synopsis in the catalog (need at least 4).',
            ], 422);
        }

        $correct = $contents->first();
        $options = $contents->shuffle()->values()
            ->map(fn ($c) => ['id' => $c->id, 'title' => $c->title]);

        $question = QuizQuestion::create([
            'user_id'    => $userId,
            'content_id' => $correct->id,
            'option_ids' => $options->pluck('id')->all(),
        ]);

        // PENTING: tidak mengirim content_id, is_correct, apalagi cover image
        return response()->json([
            'question_id' => $question->id,
            'synopsis'    => $correct->description,
            'options'     => $options,
        ], 201);
    }

    // POST /api/quiz/question/{id}/answer — jawab soal (dinilai backend)
    public function answer(Request $request, int $id)
    {
        $data = $request->validate([
            'option_id' => 'required|integer|exists:contents,id',
        ]);

        $question = QuizQuestion::find($id);

        // Soal milik orang lain diperlakukan tidak ada (rule: hanya boleh akses milik sendiri)
        if (! $question || $question->user_id !== auth('api')->id()) {
            return response()->json(['error' => 'Question not found'], 404);
        }

        if ($question->answered_at !== null) {
            return response()->json([
                'error' => 'This question has already been answered',
            ], 409);
        }

        $option = Content::find($data['option_id']);
        $isCorrect = $option->id === $question->content_id;

        $question->update([
            'is_correct'  => $isCorrect,
            'answered_at' => now(),
        ]);

        return response()->json([
            'question_id'   => $question->id,
            'correct'       => $isCorrect,           // dinilai backend
            'chosen_title'  => $option->title,
            // Setelah dijawab, boleh ungkap judul yang benar
            'correct_title' => Content::find($question->content_id)->title,
        ]);
    }

    // GET /api/quiz/score — skor user yang sedang login
    public function score()
    {
        $userId = auth('api')->id();

        $agg = QuizQuestion::where('user_id', $userId)
            ->selectRaw('COUNT(*) as answered, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as score')
            ->first();

        return response()->json([
            'user_id'  => $userId,
            'score'    => (int) ($agg->score ?? 0),
            'answered' => (int) ($agg->answered ?? 0),
        ]);
    }

    // GET /api/quiz/questions/{id} — lihat soal milik sendiri (status, tanpa kunci jawaban)
    public function show(int $id)
    {
        $question = QuizQuestion::with('content:id,title')
            ->where('user_id', auth('api')->id())
            ->find($id);

        if (! $question) {
            return response()->json(['error' => 'Question not found'], 404);
        }

        $options = Content::whereIn('id', $question->option_ids)->get(['id', 'title']);

        return response()->json([
            'question_id' => $question->id,
            'synopsis'    => $question->content->description,
            'options'     => $options,
            'answered'    => $question->answered_at !== null,
            'is_correct'  => $question->is_correct, // null jika belum dijawab
        ]);
    }
}
