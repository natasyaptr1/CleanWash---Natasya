<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'peran', 'aktif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PERAN = [
        'SUPERADMIN' => 'Superadmin',
        'FO'         => 'Petugas Kasir',
        'PRODUKSI'   => 'Petugas Produksi',
        'KURIR'      => 'Petugas Pengantaran',
    ];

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
        ];
    }

    public function adalah(string ...$peran): bool
    {
        if (strtoupper((string) $this->peran) === 'SUPERADMIN') {
            return true;
        }

        $peran = array_map('strtoupper', $peran);

        return in_array(strtoupper((string) $this->peran), $peran, true);
    }

    public function labelPeran(): string
    {
        return self::PERAN[$this->peran] ?? $this->peran;
    }
}

