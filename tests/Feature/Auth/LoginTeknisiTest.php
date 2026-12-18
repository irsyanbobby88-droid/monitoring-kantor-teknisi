<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoginTeknisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_masuk_teknisi_memakai_komponen_kaca(): void
    {
        $this->get('/masuk-teknisi')->assertInertia(
            fn (Assert $page) => $page
                ->component('Auth/LoginTeknisi')
                ->where('canResetPassword', true),
        );
    }

    public function test_halaman_pilih_portal_memakai_komponen_pilih_masuk(): void
    {
        $this->get('/login')->assertInertia(
            fn (Assert $page) => $page->component('Auth/PilihMasuk'),
        );
    }

    public function test_halaman_masuk_kantor_memakai_komponen_kantor(): void
    {
        $this->get('/masuk-kantor')->assertInertia(
            fn (Assert $page) => $page
                ->component('Auth/LoginKantor')
                ->where('canResetPassword', true),
        );
    }

    public function test_galat_masuk_memakai_bahasa_indonesia(): void
    {
        $user = User::factory()->create(['peran' => 'teknisi']);

        $this->post('/masuk-teknisi', [
            'email' => $user->email,
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors([
            'email' => 'Email atau kata sandi tidak cocok.',
        ]);

        $this->assertGuest('teknisi');
        $this->assertGuest('kantor');
    }

    public function test_kolom_kosong_diberi_pesan_yang_jelas(): void
    {
        $this->post('/masuk-teknisi', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Email wajib diisi.',
                'password' => 'Kata sandi wajib diisi.',
            ]);
    }

    public function test_halaman_lupa_kata_sandi_memakai_komponen_yang_sama(): void
    {
        $this->get('/forgot-password')->assertInertia(
            fn (Assert $page) => $page->component('Auth/ForgotPassword'),
        );
    }
}
