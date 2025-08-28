<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

// 👇 modelos externos
use App\Models\SocioDistritec; // asegúrate de crearlo con la conexión correcta
use App\Models\Asesor;
use App\Models\AaPrin;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $guard_name = 'web';
    protected $guarded = [];

    /**
     * Controla quién puede entrar al panel "admin" de Filament.
     * 1) Debe tener un rol permitido.
     * 2) Debe pasar el chequeo externo por cédula (socios_distritec y asesores/aa_prin).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin') {
            return true;
        }

        $super = config('filament-shield.super_admin.name', 'super_admin');

        // Roles que sí pueden intentar entrar al panel
        $allowedRoles = [
            'admin',
            $super,
            'asesor comercial',
            'asesor_agente',
            'gestor cartera',
            'socio'
        ];

        if (! $this->hasAnyRole($allowedRoles)) {
            return false;
        }

        // 👇 Chequeo externo obligatorio
        return $this->passesExternalStatusCheck();
    }

    /**
     * Retorna true si el usuario NO está “bloqueado” externamente.
     * Reglas:
     *  - Primero consulta en `socios_distritec` por Cedula: si ID_Estado == 3 → BLOQUEA.
     *  - Luego (si no bloqueó) busca en `asesores` por Cedula, toma ID_Asesor y revisa en `aa_prin`:
     *      si existe algún registro con ID_Estado == 3 → BLOQUEA.
     */
    public function passesExternalStatusCheck(): bool
    {
        $cedula = $this->cedula ?? null;

        // Si no hay cédula en users, decide tu política. Aquí BLOQUEAMOS.
        if (! $cedula) {
            return false;
        }

        // 👉 Si deseas que admin/super_admin pasen siempre, descomenta:
        // $super = config('filament-shield.super_admin.name', 'super_admin');
        // if ($this->hasAnyRole(['admin', $super])) {
        //     return true;
        // }

        // 1) PRIORIDAD: socios_distritec
        $socio = SocioDistritec::query()
            ->where('Cedula', $cedula)
            ->select(['ID_Socio', 'Cedula', 'ID_Estado'])
            ->first();

        if ($socio && (int) $socio->ID_Estado === 3) {
            return false;
        }

        // 2) asesores / aa_prin
        $asesor = Asesor::query()
            ->where('Cedula', $cedula)
            ->select(['ID_Asesor', 'Cedula'])
            ->first();

        if ($asesor) {
            $tieneEstado3 = AaPrin::query()
                ->where('ID_Asesor', $asesor->ID_Asesor)
                ->where('ID_Estado', 3)
                ->exists();

            if ($tieneEstado3) {
                return false;
            }
        }

        return true;
    }

    public function getFilamentName(): string
    {
        return $this->name ?? $this->email;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return null;
    }

    public function chats()
    {
        return $this->hasMany(Chat::class);
    }
}
