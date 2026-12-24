# API Mobile SIMAGANG

Endpoint untuk aplikasi mobile (Flutter). Semua route ada di `routes/api.php`.

- Base URL: `{APP_URL}/api`
- Auth: `Authorization: Bearer <token>` dari `POST /api/login` (Laravel Sanctum).
- Kirim `Accept: application/json` supaya error validasi dibalas JSON `422`.
- Respons umum: `{ "success": true|false, "message": "...", "data": ..., "meta": {...} }`.
- Hak akses: endpoint intern ditolak `403` untuk mentor, dan sebaliknya. Data milik orang lain dibalas `404`/`403`.

Tanda **[BARU]** = ditambahkan pada pembaruan Desember 2026.

## Bersama (Intern & Mentor)

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/login` | `email`, `password` → token + role (`intern`/`mentor`) |
| POST | `/logout` | Hapus token aktif |
| GET | `/profile` | Profil + ringkasan sesuai role |
| POST | `/profile/update` | Ubah nama/telepon |
| POST | `/profile/update-photo` | Multipart `photo` |
| POST | `/profile/fcm-token` | Simpan token push notification |
| GET | `/sharing-sessions` · `/sharing-sessions/{id}` | Jadwal sharing session |
| POST | `/sharing-sessions/{id}/update-materi` | Isi materi (narasumber) / dokumentasi (moderator) |
| GET/POST | `/public-chat/messages` · `POST/DELETE /public-chat/messages/{id}/pin` | Chat publik ruang kantor user. Channel realtime: pakai `channel` dari respons `GET` (tambahkan awalan `private-`) |
| * | `/workspace/...` | Kelompok, tugas, sprint, channel, pesan (sama dengan web) |
| GET | `/realtime/config` · POST `/broadcasting/auth` | Realtime (Reverb) |
| GET | `/notifications` **[BARU]** | Notifikasi in-app. Query: `per_page` (maks 50), `page`, `filter=unread`, `category=task\|sprint\|group\|mention\|announcement\|intern`. Balasan: `unread_count`, `data[]` (`id, type, title, body, url, actor, read_at, created_at`), `meta` |
| POST | `/notifications/{id}/read` **[BARU]** | Tandai satu dibaca → `{ unread_count }` |
| POST | `/notifications/read-all` **[BARU]** | Tandai semua dibaca |
| GET/PUT | `/notifications/preferences` **[BARU]** | Pengaturan notifikasi. PUT body: `{ types: { "<jenis>": { in_app: bool, email: bool } } }` |
| POST | `/chatbot` **[BARU]** | Body `{ message }` (maks 500 karakter) → `{ answer, sources, ... }`. Dibatasi 15 request/menit |
| GET | `/holiday/check` **[BARU]** | `?date=YYYY-MM-DD` (default hari ini menurut zona kantor) → `is_holiday, is_weekend, is_national_holiday, holiday_name`. Mengikuti pengaturan libur kantor pengguna; `is_national_holiday` juga `true` untuk cuti bersama dan libur khusus kantor |

## Intern

### Dashboard
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/dashboard` **[BARU]** | Ringkasan beranda: `intern`, `today_attendance`, `attendance_summary` (hadir/izin/sakit/alfa), `micro_skill` (total/approved), `final_report`, `certificate`, `latest_approved_logbook`, `top_micro_skills` (10 besar), `today_sharing_sessions`, `alerts` (pengingat isi materi narasumber & upload dokumentasi moderator) |

### Absensi
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/attendance/today` | Absensi hari ini + status libur + waktu server |
| GET | `/attendance/history` | Riwayat (paginasi 15) + rekap |
| POST | `/attendance/check-in` | Multipart: `status` (hadir/izin/sakit), `photo` atau `photo_data` (base64), `note` (wajib untuk izin/sakit), `document` **[BARU]** (opsional, surat izin/sakit: pdf/doc/docx/jpg/png, maks 5 MB) |
| POST | `/attendance/check-out` | `photo` atau `photo_data` |
| GET | `/attendance/photo/{filename}` | File foto absensi sendiri |
| GET | `/attendance/document/{filename}` **[BARU]** | Unduh dokumen izin/sakit sendiri (`basename` dari `document_path`) |

### Logbook
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/logbooks` | Daftar (paginasi 15). Tiap item membawa `task` **[BARU]** (tugas Workspace tertaut atau `null`) |
| GET | `/logbooks/tasks` **[BARU]** | Pilihan "Tugas terkait" dari Workspace: tugas yang ditugaskan ke peserta, belum selesai atau selesai ≤ 14 hari terakhir. `?logbook_id=` saat edit agar tugas yang sudah tertaut tetap muncul. Item: `id, code, title, workspace_id, status, status_label, due_at` |
| GET | `/logbooks/{id}` **[BARU]** | Detail + `task` + `comments` (komentar mentor) + `approver` + `photo_url` |
| POST | `/logbooks` | `date`, `activity`, `photo` (opsional), `task_id` **[BARU]** (opsional, harus dari `/logbooks/tasks`) |
| PUT | `/logbooks/{id}` · DELETE `/logbooks/{id}` | Ubah / hapus. Pada PUT, `task_id` **[BARU]**: tidak dikirim = tautan lama tetap, `null`/kosong = lepas tautan |
| GET | `/logbooks/photo/{filename}` | File foto |

### Micro Skill
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/micro-skills` | Submission sendiri + rekomendasi |
| GET | `/micro-skills/leaderboard` **[BARU]** | `?status=active\|inactive`, `?search=nama`, paginasi 20. Tiap baris: `rank, intern_id, name, institution, photo_path, is_active, total, is_me`. Plus `me.total` |
| POST | `/micro-skills` · POST `/micro-skills/{id}` · DELETE `/micro-skills/{id}` | Tambah / ubah (multipart) / hapus |
| GET | `/micro-skills/photo/{filename}` | File foto |

### Laporan Akhir & Testimoni **[BARU]**
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/report` | Laporan sendiri (`data` null bila belum ada) + `can_submit`, `can_update`, `allowed_link_domains`. `data` memuat `status, score, grade, needs_revision, mentor_note, file, project_files[], project_links[], activities, testimonial` dengan `download_url` per berkas |
| POST | `/report` | Multipart: `file` (wajib, pdf/doc/docx maks 10 MB), `project_files[]` (maks 3, zip/rar/7z/tar/gz maks 100 MB), `project_links[]` (maks 3, hanya github/drive.google/youtube/canva/tableau), `activities[][description]`, `include_task_recap` (bool). Hanya sekali |
| POST | `/report/{id}` | Revisi (multipart, field sama, `file` opsional). Ditolak bila sudah `approved` tanpa permintaan revisi. Status kembali `pending` |
| DELETE | `/report/{id}/project-file` | Body `{ path }`: hapus satu berkas project |
| GET | `/report/{id}/download` | `?path=` berkas laporan/proyek (default: berkas laporan utama) |
| POST | `/report/{id}/testimonial` | `{ testimony }` 20–1000 karakter. Membuat atau memperbarui |

### Sertifikat **[BARU]**
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/certificate` | Sertifikat sendiri (`data` null bila belum dibuat mentor). Nilai dan `download_url` baru muncul setelah `issue_date` (`is_released: true`) |
| GET | `/certificate/{id}/download` | PDF sertifikat. `403` sebelum tanggal terbit |

## Mentor (prefix `/mentor`)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/mentor/dashboard` | Ringkasan |
| GET | `/mentor/interns` · `/mentor/interns/{id}` | Daftar & detail anak bimbingan |
| GET | `/mentor/interns/search-suggest` **[BARU]** | `?q=nama` → `data.active[]`, `data.alumni[]` (maks 6 masing-masing) |
| GET | `/mentor/attendances` · `/mentor/attendance/photo/{filename}` | Rekap absensi |
| GET | `/mentor/logbooks` · `/mentor/logbooks/{id}` | Logbook anak bimbingan, termasuk `task` **[BARU]** (tugas Workspace tertaut) |
| POST | `/mentor/logbooks/{id}/comment` · `/mentor/logbooks/{id}/approve` | Komentar & persetujuan |
| GET | `/mentor/micro-skills` · `/mentor/micro-skills/{id}` · `/mentor/micro-skills/leaderboard` | Micro skill |
| GET | `/mentor/reports` · `/mentor/reports/{id}` · `/mentor/reports/{id}/download` | Laporan akhir |
| POST | `/mentor/reports/{id}/grade` | `score` 0–100, `mentor_note` |

### Sertifikat & Nilai Akhir **[BARU]**
| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/mentor/certificates` | Sertifikat anak bimbingan (paginasi 20, `?intern_id=`) + `interns_without_certificate` |
| GET | `/mentor/certificates/form?intern_id=` | Data form: `mode` (create/edit), `attendance_percentage`, `micro_skill_completed`, `micro_skill_total`, `certificate` yang sudah ada |
| POST | `/mentor/certificates` | `intern_id`, `issue_date`, nilai 0–100: `discipline_attendance, responsibility, teamwork_communication, technical_skill, work_ethic, initiative_creativity`. Nilai micro skill dihitung otomatis. Satu sertifikat per peserta |
| GET | `/mentor/certificates/{id}` | Detail + nilai + `average` |
| PUT | `/mentor/certificates/{id}` | `issue_date` + 6 nilai. Ditolak `422` mulai tanggal terbit |
| GET | `/mentor/certificates/{id}/download` | PDF sertifikat |

## Pengujian

`tests/Feature/MobileApiTest.php` mencakup semua endpoint **[BARU]**, termasuk pembatasan akses antar intern dan antar mentor.

```
php artisan test tests/Feature/MobileApiTest.php
```
