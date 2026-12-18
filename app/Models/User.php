<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'peran', 'aktif', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Peran yang dikenal beserta menunya; hanya teknisi dibatasi ke menu lapangan. */
    public const PERAN = ['admin', 'operator', 'hd_psb', 'hd_daman', 'viewer', 'teknisi'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'login_terakhir_at' => 'datetime',
        ];
    }

    /** Profil teknisi milik akun ini, bila peran pengguna adalah teknisi. */
    public function technician(): HasOne
    {
        return $this->hasOne(Technician::class);
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    /** Peran Teknisi hanya boleh membuka menu Teknisi. */
    public function hanyaMenuTeknisi(): bool
    {
        return $this->peran === 'teknisi';
    }

    /** Tim HD PSB hanya memegang antrean PSB/LOGIC/ASSURANCE, bukan DAMAN. */
    public function isTimPsb(): bool
    {
        return $this->peran === 'hd_psb';
    }

    /** Tim HD DAMAN hanya memegang antrean pelurusan / revoke ODP. */
    public function isTimDaman(): bool
    {
        return $this->peran === 'hd_daman';
    }

    public function isTimHd(): bool
    {
        return in_array($this->peran, ['hd_psb', 'hd_daman'], true);
    }
}
