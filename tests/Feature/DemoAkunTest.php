<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoAkunTest extends TestCase
{
    use RefreshDatabase;

    private function lokal(): void
    {
        // Mengganti env mematikan pengecualian CSRF khusus test, jadi kirim token sendiri.
        $this->withSession(['_token' => 'token-demo'])->withHeader('X-CSRF-TOKEN', 'token-demo');
        $this->app['env'] = 'local';
    }

    public function test_halaman_tidak_tersedia_di_luar_lingkungan_lokal(): void
    {
        $user = User::factory()->create(['email' => 'demo@kantor.test', 'peran' => 'teknisi']);

        $this->get('/demo-akun')->assertNotFound();
        $this->post("/demo-akun/{$user->id}")->assertNotFound();
        $this->assertGuest();
    }

    public function test_halaman_menampilkan_akun_demo_lokal(): void
    {
        $this->lokal();

        User::factory()->create(['name' => 'Admin Kantor', 'email' => 'admin@kantor.test', 'peran' => 'admin']);
        User::factory()->create(['name' => 'Tim HD', 'email' => 'hd@kantor.test', 'peran' => 'operator']);
        User::factory()->create(['name' => 'Bayu Setiawan', 'email' => 'bayu@kantor.test', 'peran' => 'teknisi']);
        User::factory()->create(['name' => 'Orang Luar', 'email' => 'orang@contoh.id', 'peran' => 'teknisi']);

        $response = $this->get('/demo-akun');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/DemoAkun')
            ->has('akun', 3)
            ->where('akun.0.email', 'admin@kantor.test')
            ->where('akun.0.label_peran', 'Admin kantor')
            ->where('akun.1.label_peran', 'Tim HD')
            ->where('akun.2.email', 'bayu@kantor.test')
            ->where('akun.2.label_peran', 'Teknisi lapangan')
        );
    }

    public function test_masuk_sekali_klik_sebagai_teknisi(): void
    {
        $this->lokal();

        $teknisi = User::factory()->create([
            'name' => 'Bayu Setiawan',
            'email' => 'bayu@kantor.test',
            'peran' => 'teknisi',
            'aktif' => true,
        ]);

        $response = $this->post("/demo-akun/{$teknisi->id}");

        $this->assertAuthenticatedAs($teknisi, 'teknisi');
        $this->assertGuest('kantor');
        $response->assertRedirect('/lapangan/order');
    }

    public function test_akun_di_luar_domain_demo_atau_nonaktif_ditolak(): void
    {
        $this->lokal();

        $luar = User::factory()->create(['email' => 'orang@contoh.id', 'peran' => 'admin', 'aktif' => true]);
        $nonaktif = User::factory()->create(['email' => 'lama@kantor.test', 'peran' => 'teknisi', 'aktif' => false]);

        $this->post("/demo-akun/{$luar->id}")->assertNotFound();
        $this->post("/demo-akun/{$nonaktif->id}")->assertNotFound();
        $this->assertGuest();
    }

    public function test_halaman_masuk_menampilkan_pintasan_hanya_saat_lokal(): void
    {
        // Mode demo kini di kedua portal masuk dan pemilih portal.
        $this->get('/masuk-teknisi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modeDemo', false));

        $this->get('/masuk-kantor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modeDemo', false));

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modeDemo', false));

        $this->lokal();

        $this->get('/masuk-teknisi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modeDemo', true));

        $this->get('/masuk-kantor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modeDemo', true));

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modeDemo', true));
    }
}
