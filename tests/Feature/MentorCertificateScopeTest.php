<?php

namespace Tests\Feature;

use App\Models\Certificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorkspaceScenario;
use Tests\TestCase;

/** Mentor hanya boleh membuat, mengubah, dan mencetak sertifikat intern bimbingannya sendiri. */
class MentorCertificateScopeTest extends TestCase
{
    use RefreshDatabase, WorkspaceScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpScenario();
    }

    private function scores(array $extra = []): array
    {
        return $extra + [
            'issue_date' => now()->addDays(10)->toDateString(),
            'discipline_attendance' => 90,
            'responsibility' => 90,
            'teamwork_communication' => 90,
            'technical_skill' => 90,
            'work_ethic' => 90,
            'initiative_creativity' => 90,
        ];
    }

    private function certificateFor($intern): Certificate
    {
        return Certificate::create([
            'intern_id' => $intern->id,
            'certificate_number' => 'CERT-UJI-' . $intern->id,
            'issue_date' => now()->addDays(10),
        ]);
    }

    public function test_form_hanya_menampilkan_intern_bimbingan_sendiri(): void
    {
        $interns = $this->actingAs($this->rudy->user)->get('/mentor/certificates/create')->assertOk()->viewData('interns');

        $this->assertSame([$this->ahmad->id], $interns->pluck('id')->all());
    }

    public function test_form_intern_milik_mentor_lain_ditolak(): void
    {
        $this->actingAs($this->rudy->user)->get('/mentor/certificates/create?intern_id=' . $this->siti->id)->assertForbidden();
        $this->actingAs($this->rudy->user)->get('/mentor/certificates/create?intern_id=' . $this->ahmad->id)->assertOk();
    }

    public function test_menerbitkan_sertifikat_untuk_intern_mentor_lain_ditolak(): void
    {
        $this->actingAs($this->rudy->user)
            ->post('/mentor/certificates', $this->scores(['intern_id' => $this->siti->id]))
            ->assertForbidden();
        $this->assertSame(0, Certificate::count());

        $this->actingAs($this->rudy->user)
            ->post('/mentor/certificates', $this->scores(['intern_id' => $this->ahmad->id]))
            ->assertRedirect();
        $this->assertSame([$this->ahmad->id], Certificate::pluck('intern_id')->all());
    }

    public function test_menu_sertifikat_menampilkan_status_bimbingan_sendiri(): void
    {
        $this->actingAs($this->rudy->user);
        $this->get('/mentor/dashboard')->assertOk()->assertSee('/mentor/certificates"', false);

        $daftar = fn (string $q = '') => $this->get('/mentor/certificates' . $q)->assertOk()->viewData('interns')->pluck('id')->all();
        $this->assertSame([$this->ahmad->id], $daftar());
        $this->assertSame([$this->ahmad->id], $daftar('?status=belum'));
        $this->get('/mentor/certificates')->assertSee('Isi Nilai')->assertDontSee($this->siti->name);

        // Terbit nanti: masih bisa diubah.
        $this->post('/mentor/certificates', $this->scores(['intern_id' => $this->ahmad->id]))->assertRedirect('/mentor/certificates');
        $this->assertSame([$this->ahmad->id], $daftar('?status=menunggu'));
        $this->assertSame([], $daftar('?status=belum'));
        $this->get('/mentor/certificates')->assertSee('Ubah Nilai');
        $this->get('/mentor/certificates/create?intern_id=' . $this->ahmad->id)->assertOk()->assertSee('Update Nilai');

        // Kirim ulang tidak membuat sertifikat kedua.
        $this->post('/mentor/certificates', $this->scores(['intern_id' => $this->ahmad->id]))->assertSessionHas('error');
        $this->assertSame(1, Certificate::count());

        // Sudah terbit: terkunci. Alumni tetap tampil.
        Certificate::query()->update(['issue_date' => now()->toDateString()]);
        $this->ahmad->update(['is_active' => false]);
        $this->assertSame([$this->ahmad->id], $daftar('?status=terbit&search=' . urlencode($this->ahmad->name)));
        $this->assertSame([], $daftar('?search=tidakada'));
        $this->get('/mentor/certificates')->assertSee('Lihat Nilai')->assertDontSee('Ubah Nilai');
        $this->get('/mentor/certificates/create?intern_id=' . $this->ahmad->id)->assertOk()->assertDontSee('Update Nilai')->assertSee('sudah terbit');
    }

    public function test_mengubah_dan_mencetak_sertifikat_intern_mentor_lain_ditolak(): void
    {
        $milikSiti = $this->certificateFor($this->siti);

        $this->actingAs($this->rudy->user)->put('/mentor/certificates/' . $milikSiti->id, $this->scores())->assertForbidden();
        $this->actingAs($this->rudy->user)->get('/mentor/certificates/' . $milikSiti->id . '/print')->assertForbidden();
    }
}
