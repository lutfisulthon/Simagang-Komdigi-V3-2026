"""Menyusun panduan-mentor.html dari isi di bawah. Jalankan: python build.py (lalu render.py untuk PDF)."""
import os, re, html

HERE = os.path.dirname(os.path.abspath(__file__))
LOGO = "img/logo_komdigi.png"
ROMAN = {1: "I", 2: "II", 3: "III", 4: "IV", 5: "V", 6: "VI", 7: "VII", 8: "VIII", 9: "IX"}

pages = []


def P(kind, inner):
    pages.append({"kind": kind, "inner": inner})


def chap(no, title):
    return f'<div class="chap" data-toc="1" data-no="{ROMAN[no]}" data-title="{html.escape(title)}"><div class="no">{ROMAN[no]}</div><h1>{title}</h1></div>'


def h2(letter, title):
    return f'<h2 data-toc="2" data-title="{letter}. {html.escape(title)}">{letter}. {title}</h2>'


def steps(*items):
    return '<ol class="steps">' + "".join(f"<li>{i}</li>" for i in items) + "</ol>"


def hasil(text):
    return f'<div class="hasil"><b>Hasil:</b> {text}</div>'


def img(name, caption, h=50):
    return f'<figure><img src="img/{name}.png" alt="" style="height:{h}mm"><figcaption class="cap">{caption}</figcaption></figure>'


def table(head, rows, cls=""):
    th = "".join(f"<th>{c}</th>" for c in head)
    body = "".join("<tr>" + "".join(f"<td>{c}</td>" for c in r) + "</tr>" for r in rows)
    return f'<table class="t {cls}"><thead><tr>{th}</tr></thead><tbody>{body}</tbody></table>'


# ======================================================================
# SAMPUL, HALAMAN JUDUL, DAFTAR ISI
# ======================================================================
P("cover", f'''
<div class="blk"></div><div class="blk2"></div>
<div class="logowrap"><img src="{LOGO}" alt="Komdigi"><div class="cap">BBLSDM Komdigi Makassar</div></div>
<div class="t1">BUKU PANDUAN MENTOR</div>
<div class="band"><div class="a">Penggunaan Sistem Manajemen Magang (SIMAGANG)</div>
<div class="b">Panduan lengkap bagi Mentor: membimbing, memantau, dan menilai anak magang</div></div>
<div class="who"><b>Untuk:</b> Mentor Pembimbing Anak Magang</div>
<div class="foot">BBLSDM Komdigi Makassar<br><span>Kementerian Komunikasi dan Digital · Edisi 1 · Desember 2026</span></div>
''')

P("inner", f'''
<div class="geo"></div><div class="geo2"></div>
<div class="h"><div class="k">Buku Panduan Mentor</div>
<div class="j">Penggunaan Sistem Manajemen Magang (SIMAGANG)</div>
<div class="s">Dokumen ini menjelaskan langkah demi langkah seluruh menu yang tersedia bagi Mentor di aplikasi SIMAGANG, dari membimbing kelompok kerja hingga menerbitkan sertifikat anak magang.</div></div>
<div class="lg"><img src="{LOGO}" alt="Komdigi"><div>BBLSDM Komdigi Makassar<small>Kementerian Komunikasi dan Digital<br>Makassar, Desember 2026 · Edisi 1</small></div></div>
''')

P("front", "@@TOC@@")

# ======================================================================
# BAB I PENDAHULUAN
# ======================================================================
P("body", f'''
{chap(1, "Pendahuluan")}
{h2("A", "Tentang SIMAGANG")}
<p class="dc">Sistem Manajemen Magang (SIMAGANG) adalah aplikasi web milik BBLSDM Komdigi Makassar yang menyatukan seluruh proses pemagangan dalam satu tempat: pendaftaran, pengajuan, absensi, logbook, penugasan di Workspace, laporan akhir, hingga penilaian dan sertifikat. Buku Panduan ini membahas aplikasi khusus dari sudut pandang <b>Mentor</b>.</p>
{h2("B", "Peran dan Tanggung Jawab Mentor")}
<p>Mentor adalah pegawai pembimbing yang ditugaskan mendampingi sejumlah anak magang. Tugas utama Mentor di SIMAGANG:</p>
<ul class="tight"><li>Membuat kelompok kerja dan membagikan tugas lewat <b>Workspace</b>;</li><li>Memantau kehadiran (<b>Absensi</b>) dan aktivitas harian (<b>Logbook</b>) anak bimbingan;</li><li>Menilai tugas yang dikirim anak bimbingan (<b>Review</b>) di Workspace;</li><li>Menilai <b>Laporan Akhir</b> dan menerbitkan <b>Sertifikat</b> saat anak bimbingan menyelesaikan magang.</li></ul>
{h2("C", "Cara Masuk dan Mengelola Profil")}
{steps("Buka alamat SIMAGANG di peramban, masuk dengan <b>email</b> dan <b>kata sandi</b> yang diberikan admin. Lupa kata sandi? Klik <b>Lupa Password?</b>.", "Aplikasi membuka <b>Dashboard Mentor</b>. Untuk mengubah foto, nomor telepon, atau kata sandi, klik nama Anda di pojok kanan atas atau di dasar menu kiri, lalu <b>Edit Profil</b>.", "Setelah selesai bekerja, klik <b>Logout</b>. Sesi masuk berakhir otomatis bila lama tidak aktif (saat ini 120 menit).")}
<div class="note"><b>Panduan dalam aplikasi.</b> Di setiap halaman, klik <b>Panduan</b> di dasar menu kiri untuk tutorial langkah demi langkah halaman tersebut, atau <b>Manual</b> untuk membaca/mengunduh Buku Manual lengkap seluruh peran.</div>
''')

P("body", f'''
{h2("D", "Struktur Menu Mentor")}
<p class="dc">Menu Mentor berada di sisi kiri layar, terbagi tiga kelompok:</p>
{table(["Kelompok", "Menu", "Kegunaan"], [
    ["Utama", "Dashboard Mentor", "Ringkasan tugas, tenggat, dan absensi hari ini."],
    ["Utama", "Chat Publik", "Obrolan bersama seluruh pengguna; Mentor dapat menyematkan pengumuman."],
    ["Utama", "Workspace", "Kelompok kerja: Backlog, Board, Timeline, Deadline, Laporan, Channel, Aktivitas."],
    ["Bimbingan", "Anak Bimbingan", "Daftar anak magang yang dibimbing, dipisah Aktif dan Alumni, lengkap filter dan grafik."],
    ["Bimbingan", "Absensi", "Memantau kehadiran harian anak bimbingan."],
    ["Bimbingan", "Logbook", "Memeriksa dan menyetujui aktivitas harian anak bimbingan."],
    ["Evaluasi", "Laporan Akhir", "Menilai laporan akhir dan menerbitkan sertifikat."],
    ["Evaluasi", "Mikro Skill", "Memantau progres kursus Digitalent anak bimbingan dan papan peringkat."],
], "sm")}
<p style="font-size:8.2pt;color:#5b6070"><i>Tangkapan layar dalam dokumen ini memakai akun contoh; nama dan angka di aplikasi sebenarnya dapat berbeda.</i></p>
''')

# ======================================================================
# BAB II DASHBOARD MENTOR
# ======================================================================
P("body", f'''
{chap(2, "Dashboard Mentor")}
<p class="dc">Dashboard adalah halaman pertama setelah masuk. Dashboard Mentor merangkum lima hal sekaligus, supaya Anda tahu apa yang perlu dikerjakan hari itu tanpa membuka tiap menu satu per satu:</p>
<ul class="tight"><li><b>Perlu Review</b> &mdash; tugas yang sudah dikirim anak bimbingan dan menunggu dinilai;</li><li><b>Tugas Terlambat</b> &mdash; tugas yang melewati tenggat tapi belum Selesai;</li><li><b>Tenggat 7 Hari</b> &mdash; tugas yang akan jatuh tempo dalam seminggu ke depan;</li><li><b>Progres Kelompok</b> &mdash; ringkasan status tugas tiap kelompok bimbingan;</li><li><b>Absensi Hari Ini</b> &mdash; siapa saja anak bimbingan yang sudah dan belum mengisi absen.</li></ul>
{img("mentor-dashboard", "Gambar 1. Dashboard Mentor")}
<div class="note"><b>Tips.</b> Jadikan Dashboard titik awal rutinitas harian: cek kartu <b>Perlu Review</b> dan <b>Absensi Hari Ini</b> lebih dulu, baru masuk ke menu lain sesuai kebutuhan.</div>
''')

# ======================================================================
# BAB III WORKSPACE
# ======================================================================
P("body", f'''
{chap(3, "Workspace: Kelompok dan Tugas")}
{h2("A", "Membuat Kelompok")}
{steps("Buka menu <b>Workspace</b>, klik <b>Buat kelompok</b>.", "Isi nama kelompok, pilih warna penanda, lalu pilih anak bimbingan sebagai anggota.", "Klik <b>Simpan</b>.")}
{hasil("kelompok baru tampil di daftar Workspace dan di halaman Anak Bimbingan tiap anggotanya.")}
{h2("B", "Membuat dan Mengelola Tugas")}
{steps("Masuk ke kelompok yang dituju, klik <b>Buat tugas</b>.", "Isi judul, deskripsi, anak bimbingan yang ditugaskan, dan tenggat waktu, lalu <b>Simpan</b>.", "Pantau periode kerja pada bilah <b>Sprint</b> di bagian atas papan; klik ikon <b>?</b> bila perlu penjelasan istilah Backlog/Sprint/Board.")}
{hasil("tugas tampil di papan <b>Board</b> anggota, berstatus To Do.")}
''')

P("body", f'''
{img("workspace-detail", "Gambar 2. Workspace: papan tugas satu kelompok", 44)}
{h2("C", "Menilai Tugas (Review)")}
{steps("Pada Dashboard, buka kartu <b>Perlu Review</b>, lalu klik <b>Review</b> pada tugas yang masuk (atau dari papan Board kelompok, kolom Review).", "Baca hasil kerja anak bimbingan pada detail tugas.", "Pilih <b>Setujui</b> (boleh disertai nilai), atau <b>Minta Revisi</b> (catatan wajib diisi).")}
{hasil("tugas berstatus Selesai, atau kembali ke anak bimbingan berstatus Revisi disertai pemberitahuan.")}
<div class="note"><b>Tab lain di Workspace:</b> <i>Backlog</i> (daftar rencana tugas), <i>Timeline</i>/<i>Deadline</i> (jadwal dan tenggat seluruh anggota), <i>Laporan</i> (grafik progres kelompok), <i>Channel</i> (obrolan khusus kelompok), <i>Aktivitas</i> (riwayat perubahan).</div>
''')

# ======================================================================
# BAB IV ANAK BIMBINGAN
# ======================================================================
P("body", f'''
{chap(4, "Mengelola Anak Bimbingan")}
<p class="dc">Menu <b>Anak Bimbingan</b> menampilkan seluruh anak magang yang Anda bimbing, dipisah tegas antara yang masih <b>Aktif</b> dan yang sudah menjadi <b>Alumni</b>, dilengkapi grafik komposisi dan pencarian langsung.</p>
{img("mentor-intern-chart", "Gambar 3. Halaman Anak Bimbingan: grafik Komposisi dan filter pencarian", 46)}
{h2("A", "Melihat Komposisi Anak Magang")}
<p>Di bagian paling atas halaman, grafik donat <b>Komposisi Anak Magang</b> menunjukkan perbandingan jumlah Aktif dan Alumni beserta persentasenya. Di sampingnya tersedia tiga <b>Wawasan</b>: rasio Aktif berbanding Alumni, rata-rata lama magang alumni, dan institusi asal dengan alumni terbanyak. Grafik ini otomatis menyesuaikan diri mengikuti pencarian atau filter yang sedang Anda pakai.</p>
''')

P("body", f'''
{h2("B", "Mencari dan Menyaring Data")}
{steps("Ketik nama di kotak <b>Cari nama anak magang</b>. Daftar saran nama akan muncul langsung sambil Anda mengetik, dipisah kelompok Aktif dan Alumni; klik salah satu untuk langsung menerapkannya, atau tekan Enter.", "Gunakan dropdown <b>Semua Kampus</b> untuk menyaring menurut institusi asal.", "Gunakan dropdown <b>Urutkan</b> untuk mengubah urutan tampilan: Nama A-Z/Z-A, atau Tanggal Mulai Terbaru/Terlama.")}
{hasil("tabel Aktif dan tabel Alumni diperbarui seketika tanpa memuat ulang seluruh halaman, sehingga menu di sisi kiri tidak ikut berkedip/hilang.")}
<div class="note"><b>Catatan.</b> Pencarian dan filter pada tabel Aktif tidak pernah tercampur dengan tabel Alumni &mdash; keduanya memang dua tabel yang terpisah sejak awal.</div>
{h2("C", "Membuka Detail dan Masuk ke Kelompok")}
{steps("Klik nama anak bimbingan pada tabel untuk membuka detail: riwayat absensi, logbook, dan laporan akhirnya.", "Pada tabel Aktif, centang satu atau beberapa anak bimbingan yang belum berkelompok, lalu klik <b>Buat kelompok</b> yang muncul di bagian bawah layar untuk langsung membuatkan Workspace mereka.")}
{hasil("anak bimbingan yang sudah tergabung ke suatu kelompok ditandai dengan label nama kelompoknya pada kolom Kelompok.")}
''')

# ======================================================================
# BAB V ABSENSI DAN LOGBOOK
# ======================================================================
P("body", f'''
{chap(5, "Absensi dan Logbook")}
{h2("A", "Memantau Absensi")}
{steps("Buka menu <b>Absensi</b>; saring menurut nama anak magang, tanggal, atau status (Hadir/Izin/Sakit/Tidak Hadir). Baris <i>Belum Absen</i> menandai yang belum mengisi absen hari itu.", "Klik baris untuk melihat foto bukti kehadiran atau dokumen izin/sakit yang dilampirkan.")}
{hasil("riwayat absensi tiap anak bimbingan terlihat lengkap dengan jam check in dan check out.")}
<div class="note"><b>Catatan.</b> Absensi masuk hanya bisa diisi anak magang sendiri pukul 08.00&ndash;12.00 WITA; Mentor berperan memantau, bukan mengisikan absen untuk anak bimbingan.</div>
{h2("B", "Memeriksa dan Menyetujui Logbook")}
{steps("Buka menu <b>Logbook</b>; saring menurut nama atau tanggal bila perlu.", "Klik <b>Lihat</b> untuk membaca uraian aktivitas dan foto dokumentasi (bila ada).", "Klik <b>tombol centang</b> untuk menyetujui logbook yang sesuai, atau tulis catatan lewat kolom <b>komentar</b> bila ada yang perlu diperbaiki/ditanyakan.")}
{hasil("logbook yang disetujui bertanda <i>Approved</i>; komentar Mentor tampil di bawah logbook terkait.")}
''')

# ======================================================================
# BAB VI LAPORAN AKHIR DAN SERTIFIKAT
# ======================================================================
P("body", f'''
{chap(6, "Laporan Akhir dan Sertifikat")}
{h2("A", "Menilai Laporan Akhir")}
{steps("Buka menu <b>Laporan Akhir</b>; saring menurut nama anak bimbingan atau status.", "Klik <b>Detail</b>, baca laporan melalui kolom <b>File</b> (dan berkas/tautan proyek bila disertakan).", "Isi <b>Nilai</b> 0 sampai 100 dan catatan (opsional), klik <b>Simpan Nilai</b>, lalu konfirmasi. Predikat otomatis: A = 85&ndash;100, B = 70&ndash;84, C = 0&ndash;69.")}
{hasil("laporan berstatus Disetujui dengan nilai dan predikat tampil. Nilai hanya diberikan satu kali; perubahan status laporan selanjutnya (Revisi/Ditolak) menjadi kewenangan Admin.")}
{h2("B", "Menerbitkan Sertifikat")}
{steps("Pada daftar <b>Laporan Akhir</b>, klik ikon <b>Penilaian sertifikat</b> pada anak bimbingan yang sudah dinilai laporannya.", "Isi tanggal terbit dan nilai 0 sampai 100 untuk enam aspek: disiplin dan kehadiran, tanggung jawab, kerja sama dan komunikasi, kemampuan teknis, etika kerja, serta inisiatif dan kreativitas.", "Klik <b>Simpan</b>.")}
{hasil("sertifikat dapat dicetak oleh anak bimbingan; nomor sertifikat dibuat otomatis (format CERT-tahun-urutan). Sejak tanggal terbit tiba, nilai tidak dapat diubah lagi.")}
<div class="note"><b>Catatan.</b> Jumlah mikro skill yang disetujui pada anak bimbingan ikut terhitung otomatis ke sertifikat &mdash; tidak perlu diisi manual.</div>
''')

# ======================================================================
# BAB VII MIKRO SKILL
# ======================================================================
P("body", f'''
{chap(7, "Memantau Mikro Skill")}
<p class="dc">Mikro Skill adalah kursus singkat Digitalent Komdigi yang dikerjakan anak magang secara mandiri. Peran Mentor di sini adalah memantau, bukan menugaskan atau menilai langsung.</p>
{steps("Buka menu <b>Mikro Skill</b> untuk melihat daftar kursus yang sudah diselesaikan tiap anak bimbingan beserta bukti unggahannya.", "Klik <b>leaderboard</b>/papan peringkat untuk melihat perbandingan jumlah mikro skill antar anak bimbingan.")}
{hasil("progres mikro skill seluruh anak bimbingan terlihat dalam satu tempat, dan ikut terhitung otomatis ke Sertifikat (Bab VI).")}
''')

# ======================================================================
# BAB VIII KETENTUAN, TIPS, BANTUAN
# ======================================================================
P("body", f'''
{chap(8, "Ketentuan, Tips, dan Bantuan")}
{h2("A", "Ketentuan yang Perlu Diketahui Mentor")}
{table(["Hal", "Ketentuan"], [
    ["Jam kerja absensi", "Masuk 08.00&ndash;12.00 WITA, check out mulai 16.00 WITA; diisi sendiri oleh anak magang."],
    ["Review tugas", "Hanya Mentor yang dapat menandai tugas Selesai atau Revisi."],
    ["Nilai laporan akhir", "Diberikan satu kali oleh Mentor; perubahan status berikutnya oleh Admin."],
    ["Nilai sertifikat", "Enam aspek 0&ndash;100; terkunci sejak tanggal terbit tiba."],
    ["Pengumuman Chat Publik", "Hanya Mentor yang dapat menyematkan pengumuman (maks 3 aktif, masa 7 atau 30 hari)."],
], "sm")}
{h2("B", "Pertanyaan yang Sering Diajukan")}
{table(["Pertanyaan", "Jawaban"], [
    ["Anak bimbingan baru tidak muncul di daftar Anak Bimbingan.", "Pastikan Admin sudah mendaftarkan anak magang tersebut dan menautkannya ke akun Mentor Anda."],
    ["Tombol Review tidak muncul pada suatu tugas.", "Tugas hanya bisa direview setelah anak magang menggesernya ke kolom Review di Board."],
    ["Pencarian nama di Anak Bimbingan tidak menampilkan hasil.", "Pastikan ejaan nama benar; pencarian mencocokkan nama persis seperti terdaftar, bukan singkatan."],
    ["Nilai sertifikat salah ketik setelah disimpan.", "Perbaikan hanya dapat dilakukan sebelum tanggal terbit tiba; setelah itu hubungi Admin."],
], "sm")}
{h2("C", "Bantuan")}
<ul class="tight"><li><b>Di dalam aplikasi:</b> klik <b>Panduan</b> di dasar menu kiri untuk tutorial tiap halaman, atau asisten <b>SIMA</b> untuk tanya jawab cepat.</li><li><b>Admin BBLSDM Komdigi Makassar:</b> untuk kendala akun, data anak magang, atau aplikasi; dapat dihubungi lewat <b>Chat Publik</b>.</li></ul>
''')

# ======================================================================
# BAB IX PENUTUP
# ======================================================================
P("body", f'''
{chap(9, "Penutup")}
<p class="dc">Buku Panduan ini diharapkan membantu Mentor membimbing anak magang secara tertib dan efisien lewat SIMAGANG. Karena aplikasi terus dikembangkan, tutorial di dalam aplikasi (tombol <b>Panduan</b>) selalu menjadi rujukan paling baru untuk tiap halaman.</p>
{h2("A", "Rangkuman Tugas Harian Mentor")}
{table(["Frekuensi", "Yang perlu dicek"], [
    ["Setiap hari", "Kartu Perlu Review di Dashboard · Absensi Hari Ini · Logbook masuk"],
    ["Setiap minggu", "Progres kelompok di Workspace · tenggat tugas 7 hari ke depan"],
    ["Saat magang berakhir", "Nilai Laporan Akhir · terbitkan Sertifikat anak bimbingan"],
], "sm")}
{h2("B", "Riwayat Dokumen")}
{table(["Edisi", "Tanggal", "Keterangan"], [["1", "Desember 2026", "Penerbitan pertama."]], "sm")}
''')

P("back", f'''
<div class="card"><img src="{LOGO}" alt="Komdigi"></div>
<div class="tx">Buku Panduan Mentor SIMAGANG<small>BBLSDM Komdigi Makassar<br>Kementerian Komunikasi dan Digital · Edisi 1 · Desember 2026</small></div>
<div class="blk"></div>
''')

# ======================================================================
# PENOMORAN, DAFTAR ISI, RENDER
# ======================================================================
FRONT_ROMAN = {2: "iii"}
label = []
body_n = 0
for idx, pg in enumerate(pages):
    if pg["kind"] == "body":
        body_n += 1
        label.append(str(body_n))
    else:
        label.append(FRONT_ROMAN.get(idx, ""))
    pg["label"] = label[-1]

entries = []
for pg in pages:
    if pg["kind"] != "body":
        continue
    for m in re.finditer(r'<(div class="chap"|h2)([^>]*)data-toc="(\d)"([^>]*)>', pg["inner"]):
        tag, a, lvl, b = m.groups()
        attrs = a + b
        title = re.search(r'data-title="([^"]*)"', attrs).group(1)
        key = re.search(r'data-key="([^"]*)"', attrs)
        no = re.search(r'data-no="([^"]*)"', attrs)
        entries.append({"lvl": int(lvl), "title": title, "no": no.group(1) if no else "", "page": pg["label"], "key": key.group(1) if key else None})

keymap = {}
for e in entries:
    if e["key"]:
        keymap[e["key"]] = e["page"]
    if e["lvl"] == 1:
        keymap[e["no"]] = e["page"]

toc_items = []
for e in entries:
    if e["lvl"] == 1:
        toc_items.append(f'<li class="c1"><span class="l"><span class="r">{e["no"]}</span>{e["title"].upper()}</span><span class="d"></span><span class="n">{e["page"]}</span></li>')
    else:
        toc_items.append(f'<li class="c2"><span class="l">{e["title"]}</span><span class="d"></span><span class="n">{e["page"]}</span></li>')
toc_html = '<div class="chap" style="margin-bottom:3mm"><div class="no" style="font-size:11pt">iii</div><h1 style="font-size:13pt">Daftar Isi</h1></div><ul class="toc">' + "".join(toc_items) + "</ul>"

out = []
for idx, pg in enumerate(pages):
    inner = pg["inner"].replace("@@TOC@@", toc_html)
    inner = re.sub(r"@@([A-Za-z.]+)@@", lambda m: keymap.get(m.group(1), "?"), inner)
    parity = "odd" if (idx + 1) % 2 == 1 else "even"
    k = pg["kind"]
    if k in ("cover", "inner", "back"):
        cls = {"cover": "cover", "inner": "inner", "back": "back"}[k]
        out.append(f'<section class="pg {cls} {parity}">{inner}</section>')
    else:
        run = "Buku Panduan Mentor SIMAGANG"
        out.append(f'<section class="pg {parity}"><div class="run">{run}</div><div class="body">{inner}</div><div class="tab">{pg["label"]}</div></section>')

doc = f'''<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Buku Panduan Mentor SIMAGANG</title>
<link rel="stylesheet" href="panduan-mentor.css"></head><body>
{"".join(out)}
</body></html>'''
open(os.path.join(HERE, "panduan-mentor.html"), "w", encoding="utf-8").write(doc)
print("halaman:", len(pages), "| bab/subbab di daftar isi:", len(entries))
