<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\HariLibur;
use App\Models\Tenant;
use App\Services\HolidayService;
use App\Services\TimeService;
use App\Support\KantorDilihat;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan hari libur kantor. Dipakai akun industri (kantornya sendiri) dan admin
 * (BBLSDM, atau kantor yang dipilih super admin; diatur middleware tenant-pusat).
 */
class HariLiburController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $this->kantor();
        $tahunIni = TimeService::now()->year;
        $pilihanTahun = [$tahunIni - 1, $tahunIni, $tahunIni + 1];
        $tahun = in_array($request->integer('tahun'), $pilihanTahun, true) ? $request->integer('tahun') : $tahunIni;

        $resmi = HolidayService::liburResmi($tahun);
        $kantor = HariLibur::where('tenant_id', $tenant->id)->whereYear('tanggal', $tahun)->get()
            ->keyBy(fn ($h) => $h->tanggal->toDateString());

        $daftar = collect($resmi)->keys()->merge($kantor->keys())->unique()->sort()->map(fn ($tgl) => [
            'tanggal' => Carbon::parse($tgl),
            'nama' => $resmi[$tgl] ?? $kantor[$tgl]->keterangan,
            'resmi' => isset($resmi[$tgl]),
            'masuk' => $kantor->get($tgl)?->jenis === HariLibur::MASUK,
        ])->values();

        return view('hari-libur.index', [
            'tenant' => $tenant,
            'tahun' => $tahun,
            'pilihanTahun' => $pilihanTahun,
            'daftar' => $daftar,
            'adaResmi' => $resmi !== [],
            'rute' => $this->rute(),
            'kantorTujuan' => $this->kantorTujuan(),
        ]);
    }

    /** Tambah libur khusus kantor. */
    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->kantor();
        $tahunIni = TimeService::now()->year;

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . ($tahunIni - 1) . '-01-01', 'before_or_equal:' . ($tahunIni + 1) . '-12-31'],
            'keterangan' => ['required', 'string', 'max:150'],
        ], [
            'tanggal.required' => 'Isi tanggal libur.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal terlalu lama.',
            'tanggal.before_or_equal' => 'Tanggal paling jauh sampai akhir tahun depan.',
            'keterangan.required' => 'Isi keterangan libur.',
            'keterangan.max' => 'Keterangan maksimal 150 karakter.',
        ]);

        $tanggal = Carbon::parse($data['tanggal']);

        if (HolidayService::isWeekend($tanggal)) {
            throw ValidationException::withMessages(['tanggal' => 'Sabtu dan Minggu sudah otomatis libur.']);
        }
        if ($nama = HolidayService::getHolidayName($tanggal, $tenant->id)) {
            throw ValidationException::withMessages(['tanggal' => "Tanggal ini sudah ditandai libur: {$nama}."]);
        }

        $dihapus = DB::transaction(function () use ($tenant, $tanggal, $data) {
            // Libur resmi yang sebelumnya dijadikan "tetap masuk" ikut tertimpa.
            HariLibur::updateOrCreate(
                ['tenant_id' => $tenant->id, 'tanggal' => $tanggal->toDateString()],
                ['jenis' => HariLibur::LIBUR, 'keterangan' => $data['keterangan'], 'created_by' => auth()->id()],
            );

            return $this->hapusAlfa($tenant, $tanggal);
        });

        return $this->kembali($tanggal, 'Hari libur ditambahkan.', $dihapus);
    }

    /** Libur resmi yang tetap masuk di kantor ini. */
    public function masuk(string $tanggal): RedirectResponse
    {
        $tenant = $this->kantor();
        $tgl = $this->tanggal($tanggal);
        abort_unless(isset(HolidayService::liburResmi($tgl->year)[$tanggal]), 404);

        HariLibur::updateOrCreate(
            ['tenant_id' => $tenant->id, 'tanggal' => $tanggal],
            ['jenis' => HariLibur::MASUK, 'keterangan' => null, 'created_by' => auth()->id()],
        );

        return $this->kembali($tgl, 'Tanggal ini menjadi hari kerja di kantor Anda. Peserta perlu absensi.');
    }

    /** Hapus pengaturan kantor pada tanggal ini, sehingga kembali mengikuti daftar resmi. */
    public function destroy(string $tanggal): RedirectResponse
    {
        $tenant = $this->kantor();
        $tgl = $this->tanggal($tanggal);

        $dihapus = DB::transaction(function () use ($tenant, $tgl, $tanggal) {
            HariLibur::where('tenant_id', $tenant->id)->where('tanggal', $tanggal)->firstOrFail()->delete();

            return HolidayService::isHoliday($tgl, $tenant->id) ? $this->hapusAlfa($tenant, $tgl) : 0;
        });

        $pesan = HolidayService::isHoliday($tgl, $tenant->id)
            ? 'Tanggal ini kembali menjadi hari libur.'
            : 'Hari libur dihapus. Tanggal ini kembali menjadi hari kerja.';

        return $this->kembali($tgl, $pesan, $dihapus);
    }

    /** Alfa hanya dibuat otomatis oleh attendance:mark-alfa; hadir, izin, dan sakit tidak disentuh. */
    private function hapusAlfa(Tenant $tenant, Carbon $tanggal): int
    {
        return Attendance::where('tenant_id', $tenant->id)
            ->whereDate('date', $tanggal->toDateString())
            ->where('status', 'alfa')
            ->delete();
    }

    private function kembali(Carbon $tanggal, string $pesan, int $alfaDihapus = 0): RedirectResponse
    {
        if ($alfaDihapus > 0) {
            $pesan .= " {$alfaDihapus} catatan Tidak Hadir pada tanggal itu dihapus.";
        }

        return redirect()->route($this->rute() . '.index', ['tahun' => $tanggal->year] + $this->kantorTujuan())->with('success', $pesan);
    }

    private function tanggal(string $tanggal): Carbon
    {
        abort_unless(Carbon::hasFormat($tanggal, 'Y-m-d'), 404);

        return Carbon::parse($tanggal);
    }

    /** Super admin di "Semua kantor" memilih kantornya di halaman ini, jadi pilihannya dibawa di setiap tautan. */
    private function kantorTujuan(): array
    {
        return KantorDilihat::perluTujuan() ? ['kantor_tujuan' => $this->kantor()->id] : [];
    }

    private function rute(): string
    {
        return request()->routeIs('admin.*') ? 'admin.hari-libur' : 'industri.hari-libur';
    }

    private function kantor(): Tenant
    {
        return Tenant::current() ?? abort(404);
    }
}
