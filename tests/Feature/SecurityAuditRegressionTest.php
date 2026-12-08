<?php

namespace Tests\Feature;

use App\Models\AksesKelas;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Modul;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sec01_student_without_course_access_cannot_save_progress_or_mark_complete(): void
    {
        $student = User::factory()->student()->create();
        $kelas = Kelas::factory()->published()->create();
        $modul = Modul::factory()->create(['kelas_id' => $kelas->id]);
        $materi = Materi::factory()->create(['modul_id' => $modul->id]);

        $this->actingAs($student)
            ->postJson(route('student.materi.progress', $materi), ['seconds' => 120])
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('student.materi.complete', $materi))
            ->assertForbidden();

        $this->assertDatabaseMissing('progres_materis', [
            'user_id' => $student->id,
            'materi_id' => $materi->id,
        ]);
    }

    public function test_sec02_active_student_cannot_create_duplicate_online_checkout_transaction(): void
    {
        $student = User::factory()->student()->create();
        $onlineKelas = Kelas::factory()->published()->create(['jenis_kelas' => 'online']);

        AksesKelas::factory()->create([
            'user_id' => $student->id,
            'kelas_id' => $onlineKelas->id,
            'status_akses' => 'aktif',
            'tanggal_kedaluwarsa' => now()->addDays(30),
        ]);

        $this->actingAs($student)
            ->post(route('checkout.store', $onlineKelas->slug))
            ->assertRedirect(route('student.classroom', $onlineKelas->slug));

        $this->assertDatabaseCount('transaksis', 1);
    }

    public function test_sec03_payment_proof_is_private_and_accessible_only_to_owner_and_admin(): void
    {
        Storage::fake('local');

        $owner = User::factory()->student()->create();
        $intruder = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $kelas = Kelas::factory()->published()->create();

        $transaksi = Transaksi::factory()->create([
            'user_id' => $owner->id,
            'kelas_id' => $kelas->id,
            'status_pembayaran' => 'menunggu_pembayaran',
        ]);

        $file = UploadedFile::fake()->create('bukti.jpg', 200, 'image/jpeg');
        $this->actingAs($owner)->post(route('transaksi.upload', $transaksi->nomor_invoice), [
            'bukti_transfer' => $file,
        ])->assertRedirect();

        $transaksi->refresh();
        Storage::disk('local')->assertExists($transaksi->bukti_pembayaran);

        // Intruder blocked with 403
        $this->actingAs($intruder)
            ->get(route('transaksi.bukti', $transaksi->nomor_invoice))
            ->assertForbidden();

        // Owner & Admin allowed
        $this->actingAs($owner)
            ->get(route('transaksi.bukti', $transaksi->nomor_invoice))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('transaksi.bukti', $transaksi->nomor_invoice))
            ->assertOk();
    }

    public function test_sec05_draft_course_preview_video_is_forbidden(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/draft-preview.mp4', 'video-content');

        $draftKelas = Kelas::factory()->draft()->create();
        $modul = Modul::factory()->create(['kelas_id' => $draftKelas->id]);
        $materi = Materi::factory()->preview()->create([
            'modul_id' => $modul->id,
            'path_video' => 'videos/draft-preview.mp4',
        ]);

        $this->get(route('preview.video', $materi))
            ->assertForbidden();
    }

    public function test_sec06_admin_promo_rejects_javascript_scheme_in_cta_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.promo.update'), [
                'promo_badge' => 'PROMO',
                'promo_judul' => 'Diskon',
                'promo_subjudul' => 'Terbatas',
                'promo_harga_coret' => 500000,
                'promo_harga_diskon' => 250000,
                'promo_label_hemat' => '50%',
                'promo_batas_waktu' => now()->addDays(5)->toDateString(),
                'promo_cta_text' => 'Daftar',
                'promo_cta_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('promo_cta_url');
    }

    public function test_sec07_admin_cannot_overwrite_admin_profile_via_student_store(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'boss@studio.id',
            'name' => 'Asrul Asli',
        ]);
        $kelas = Kelas::factory()->published()->create();

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'name' => 'Nama Diubah',
                'email' => 'boss@studio.id',
                'nomor_whatsapp' => '081234567890',
                'kelas_id' => $kelas->id,
                'tipe_kelas' => 'offline',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('Asrul Asli', $admin->fresh()->name);
    }

    public function test_sec08_role_cannot_be_mass_assigned_via_register_or_fill(): void
    {
        $user = new User([
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'role' => 'admin',
        ]);

        $this->assertNull($user->role);
    }
}
