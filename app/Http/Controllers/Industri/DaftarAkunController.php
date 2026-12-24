<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Controller;
use App\Models\Industri;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Wilayah;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use App\Models\Institusi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class DaftarAkunController extends Controller
{
    /**
     * 🔍 Tampilkan semua institusi
     */
    public function index()
    {
        // $institusi = Institusi::with('user')->latest()->get();
        // return view('institusi.index', compact('institusi'));
    }

    /**
     * 📝 Form tambah institusiDaftarInstitusiController
     */
    public function create()
    {
        return view('industri.register_akun');
    }

    /**
     * Simpan akun industri + data kantornya sekaligus. Setiap kantor industri
     * adalah tenant sendiri, jadi tenant langsung dibuat saat mendaftar.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_admin' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],

            'nama_industri' => ['required', 'string', 'max:255'],
            'jenis_lembaga' => ['required', Rule::in(['pemerintah', 'swasta'])],
            'bidang_industri' => ['required', 'string', 'max:255'],
            'alamat_industri' => ['required', 'string', 'max:1000'],
            'provinsi' => Wilayah::aturanProvinsi(),
            'kota_kabupaten' => Wilayah::aturanKota($request->input('provinsi')),
            'email_industri' => ['required', 'email', 'max:255'],
            'nomor_telepon_industri' => ['required', 'string', 'max:20'],
            'nib' => ['nullable', 'string', 'max:255'],
            'zona_waktu' => ['required', Rule::in(array_keys(Tenant::ZONA_WAKTU))],
        ], [
            'required' => ':Attribute wajib diisi.',
            'email' => ':Attribute harus berupa alamat email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar, silakan login atau gunakan email lain.',
            'confirmed' => 'Konfirmasi password tidak sama.',
            'in' => ':Attribute yang dipilih tidak valid.',
            'max' => ':Attribute maksimal :max karakter.',
        ], [
            'email' => 'email login',
            'password' => 'password',
            'nama_admin' => 'nama penanggung jawab',
            'nama_industri' => 'nama kantor/industri',
            'bidang_industri' => 'bidang',
            'alamat_industri' => 'alamat kantor',
            'provinsi' => 'provinsi',
            'kota_kabupaten' => 'kota/kabupaten',
            'email_industri' => 'email kantor',
            'nomor_telepon_industri' => 'nomor telepon kantor',
            'zona_waktu' => 'zona waktu',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::forceCreate([
                'name' => $validated['nama_admin'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'industri',
            ]);
            // Akses halaman industri dicek lewat role Spatie, bukan kolom users.role.
            $user->assignRole(Role::findOrCreate('industri', 'web'));

            $industri = Industri::create([
                'user_id' => $user->id,
                'nama_industri' => $validated['nama_industri'],
                'jenis_lembaga' => $validated['jenis_lembaga'],
                'bidang_industri' => $validated['bidang_industri'],
                'alamat_industri' => $validated['alamat_industri'],
                'kota_kabupaten' => $validated['kota_kabupaten'],
                'email_industri' => $validated['email_industri'],
                'nomor_telepon_industri' => $validated['nomor_telepon_industri'],
                'nib' => $validated['nib'] ?? null,
                'status' => 'draf', // aktif setelah profil lengkap, diajukan, dan disetujui admin
                'is_active' => true,
            ]);

            Tenant::untukIndustri($industri)->update(['zona_waktu' => $validated['zona_waktu']]);
        });

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil. Silakan login, lengkapi profil, lalu ajukan verifikasi supaya akun diaktifkan admin.');
    }

    /**
     * 👁️ Detail institusi
     */
    public function show($id)
    {
        // $institusi = Institusi::with('user')->findOrFail($id);
        // return view('institusi.show', compact('institusi'));
    }

    /**
     * ✏️ Form edit
     */
    public function edit($id)
    {
        // $institusi = Institusi::with('user')->findOrFail($id);
        // return view('institusi.edit', compact('institusi'));
    }

    /**
     * 🔄 Update data
     */
    public function update(Request $request, $id)
    {
        // $institusi = Institusi::with('user')->findOrFail($id);

        // $validated = $request->validate([
        //     'nama_admin' => ['required', 'string', 'max:255'],
        //     'email' => ['required', 'email', 'unique:users,email,' . $institusi->user->id],
        //     'password' => ['nullable', 'confirmed'],

        //     'nama_institusi' => ['required', 'string', 'max:255'],
        //     'jenis_institusi' => ['required', 'in:sekolah,kampus'],
        //     'nomor_identitas' => ['nullable', 'string'],
        //     'no_hp' => ['required', 'string'],
        // ]);

        // // update user
        // $institusi->user->update([
        //     'name' => $validated['nama_admin'],
        //     'email' => $validated['email'],
        //     'password' => $validated['password']
        //         ? Hash::make($validated['password'])
        //         : $institusi->user->password,
        // ]);

        // // update institusi
        // $institusi->update([
        //     'nama_institusi' => $validated['nama_institusi'],
        //     'jenis_institusi' => $validated['jenis_institusi'],
        //     'nomor_identitas' => $validated['nomor_identitas'],
        //     'no_hp' => $validated['no_hp'],
        // ]);

        // return redirect()->route('institusi.index')
        //     ->with('success', 'Data berhasil diupdate');
    }

    /**
     * 🗑️ Hapus data
     */
    // public function destroy($id)
    // {
    //     $institusi = Institusi::findOrFail($id);

    //     // hapus user otomatis karena cascade
    //     $institusi->delete();

    //     return redirect()->route('institusi.index')
    //         ->with('success', 'Data berhasil dihapus');
    // }
}