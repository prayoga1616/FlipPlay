# Quiz "Guess the Title" — API & Fitur

Fitur quiz untuk mempelajari media di katalog: menebak **judul** sebuah media berdasarkan **sinopsis**-nya.

## Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/api/quiz/question` | JWT Bearer | user & creator | Buat 1 soal baru: backend memilih acak 1 media sebagai jawaban benar, mengambil 3 media lain sebagai distraktor, mengembalikan `question_id`, `synopsis`, dan `options` (4 judul, diacak). **Respons tidak memuat/menandai jawaban benar dan tidak memuat cover.** |
| POST | `/api/quiz/question/{id}/answer` | JWT Bearer | user & creator | Jawab soal: body `{"option_id": <id>}`. Kebenaran dinilai **backend**. Respon berisi `correct`, `chosen_title`, `correct_title`. `409` jika soal sudah pernah dijawab; `404` jika soal bukan milik user login. |
| GET | `/api/quiz/questions/{id}` | JWT Bearer | user & creator | Lihat soal milik sendiri (sinopsis, opsi, status `answered`, `is_correct`). |
| GET | `/api/quiz/score` | JWT Bearer | user & creator | Skor user yang sedang login: `{"score": <jawaban benar>, "answered": <total soal dijawab>}`. |

## Database

Tabel baru `quiz_questions` (relasi ke `users` dan `contents`):

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT PK | question id |
| user_id | FK → users.id | pemilik soal, diambil dari user terautentikasi (JWT) |
| content_id | FK → contents.id | media yang menjadi **jawaban benar** (tidak pernah dikirim ke frontend) |
| option_ids | JSON | 4 id content opsi judul, diacak saat soal dibuat |
| answered_at | TIMESTAMP null | penanda soal sudah dijawab (sekali saja) |
| is_correct | BOOLEAN null | hasil penilaian backend |

## Aturan bisnis (implementasi)

1. Media jawaban benar dipilih **acak oleh backend** (`inRandomOrder`).
2. Respons fetch soal hanya berisi `question_id`, `synopsis`, `options` — tanpa `content_id`, `is_correct`, atau cover.
3. Kebenaran jawaban dibandingkan di backend (`option_id === content_id`).
4. Satu soal hanya bisa dijawab sekali (`answered_at` dicek → `409 Conflict`).
5. Soal & skor hanya milik user sendiri (query selalu di-scope ke `auth('api')->id()`; soal user lain → `404`).
6–7. Satu tabel baru `quiz_questions` dengan relasi `user()` dan `content()`.
8. `user_id` selalu dari user terautentikasi, bukan dari request body.
9. Semua operasi quiz lewat API (`/api/quiz/*`), terhubung ke frontend `quiz.html`.
10. Sebelum dijawab, frontend hanya menampilkan sinopsis + 4 opsi judul **tanpa cover**.

## Frontend

`frontend/quiz.html` (link "Quiz" di navbar): tombol **Next question**, 4 tombol judul, hasil benar/salah setelah menjawab, dan kartu skor yang diperbarui otomatis.

## Cara menjalankan

```bash
php artisan migrate          # membuat tabel quiz_questions
php artisan serve            # backend di http://localhost:8000
# frontend: buka frontend/quiz.html (static server) atau salin ke public/
```

Import `FlipPlay.postman_collection.json` → folder **Quiz - Guess the Title**. Urutan eksekusi demo:
1. Auth → Login (user biasa, menyimpan `userToken`)
2. Auth → Login (user kedua, salin token-nya ke variabel koleksi `otherToken`)
3. Quiz 1 → Fetch question (201: cek ada 4 opsi & tidak ada kebocoran jawaban)
4. Quiz 2 → Answer question (200: verdict dari backend)
5. Quiz 3 → Answer again (**409**: satu soal sekali jawab)
6. Quiz 4 → View score (skor milik sendiri)
7. Quiz 5 → Other user's question (**404**: ownership)
8. Quiz 6 → No token (**401**)
