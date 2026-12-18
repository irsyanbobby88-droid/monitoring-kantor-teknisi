<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        // /login kini pemilih portal; halaman masuk sungguhan terpisah per portal.
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/PilihMasuk'));

        $this->get('/masuk-kantor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/LoginKantor'));

        $this->get('/masuk-teknisi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/LoginTeknisi'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['peran' => 'admin']);

        $response = $this->post('/masuk-kantor', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/masuk-kantor', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'kantor')->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/masuk-kantor');
    }

    public function test_akun_teknisi_ditolak_di_portal_kantor_dengan_pesan_jelas(): void
    {
        $user = User::factory()->create(['peran' => 'teknisi']);

        $response = $this->post('/masuk-kantor', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'email' => 'Akun teknisi tidak bisa masuk dashboard kantor. Gunakan portal masuk teknisi.',
        ]);
    }

    public function test_akun_kantor_ditolak_di_portal_teknisi_dengan_pesan_jelas(): void
    {
        $user = User::factory()->create(['peran' => 'admin']);

        $response = $this->post('/masuk-teknisi', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'email' => 'Akun ini bukan akun teknisi. Gunakan portal masuk dashboard kantor.',
        ]);
    }

    public function test_teknisi_masuk_lewat_portalnya_ke_lapangan_order(): void
    {
        $user = User::factory()->create(['peran' => 'teknisi']);

        $response = $this->post('/masuk-teknisi', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user, 'teknisi');
        $this->assertGuest('kantor');
        $response->assertRedirect('/lapangan/order');
    }

    public function test_portal_kantor_dan_teknisi_bisa_masuk_bersamaan(): void
    {
        $kantor = User::factory()->create(['peran' => 'admin']);
        $teknisi = User::factory()->create(['peran' => 'teknisi']);

        $this->post('/masuk-kantor', [
            'email' => $kantor->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        // Sesi kantor tetap aktif saat teknisi masuk lewat portalnya sendiri.
        $this->post('/masuk-teknisi', [
            'email' => $teknisi->email,
            'password' => 'password',
        ])->assertRedirect('/lapangan/order');

        $this->assertAuthenticatedAs($kantor, 'kantor');
        $this->assertAuthenticatedAs($teknisi, 'teknisi');

        \App\Models\Technician::create([
            'user_id' => $teknisi->id,
            'kode' => 'CREW-01',
            'nama' => $teknisi->name,
            'status' => 'bertugas',
        ]);

        $this->get('/dashboard')->assertOk();
        $this->get('/lapangan/order')->assertOk();
    }

    public function test_logout_teknisi_tidak_mengeluarkan_sesi_kantor(): void
    {
        $kantor = User::factory()->create(['peran' => 'admin']);
        $teknisi = User::factory()->create(['peran' => 'teknisi']);

        $this->actingAs($kantor, 'kantor')->actingAs($teknisi, 'teknisi');

        $this->post('/logout', ['portal' => 'teknisi'])
            ->assertRedirect('/masuk-teknisi');

        $this->assertGuest('teknisi');
        $this->assertAuthenticatedAs($kantor, 'kantor');
    }

    public function test_logout_kantor_tidak_mengeluarkan_sesi_teknisi(): void
    {
        $kantor = User::factory()->create(['peran' => 'admin']);
        $teknisi = User::factory()->create(['peran' => 'teknisi']);

        $this->actingAs($kantor, 'kantor')->actingAs($teknisi, 'teknisi');

        $this->post('/logout', ['portal' => 'kantor'])
            ->assertRedirect('/masuk-kantor');

        $this->assertGuest('kantor');
        $this->assertAuthenticatedAs($teknisi, 'teknisi');
    }

    public function test_teknisi_tidak_bisa_membuka_halaman_kantor(): void
    {
        $teknisi = User::factory()->create(['peran' => 'teknisi']);

        $this->actingAs($teknisi, 'teknisi')
            ->get('/monitoring')
            ->assertRedirect('/masuk-kantor');
    }

    public function test_akun_kantor_tidak_bisa_membuka_halaman_teknisi(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin, 'kantor')
            ->get('/lapangan/order')
            ->assertRedirect('/masuk-teknisi');
    }

    public function test_gagal_masuk_portal_teknisi_tidak_menghapus_sesi_kantor(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin, 'kantor');

        $this->post('/masuk-teknisi', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertAuthenticatedAs($admin, 'kantor');
        $this->assertGuest('teknisi');
    }

    public function test_tamu_yang_menuju_dashboard_dialihkan_ke_masuk_kantor(): void
    {
        $this->get('/dashboard')->assertRedirect('/masuk-kantor');
    }

    public function test_tamu_yang_menuju_lapangan_dialihkan_ke_masuk_teknisi(): void
    {
        $this->get('/lapangan/order')->assertRedirect('/masuk-teknisi');
    }
}
