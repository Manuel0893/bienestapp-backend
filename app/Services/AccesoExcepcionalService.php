<?php

namespace App\Services;

use App\Enums\AccionCuenta;
use App\Models\AccesoExcepcional;
use App\Models\AuditoriaCuenta;
use App\Models\Caso;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Acceso de solo lectura de un administrador a los casos. Por defecto el administrador no ve casos:
 * debe abrir un acceso con un motivo, dura `panel.acceso_excepcional_minutos` y cada paso queda
 * en `auditoria_cuentas` (apertura, cada caso consultado y cierre).
 *
 * El acceso solo permite VER. Notas, llamadas, orientaciones e identidad siguen reservadas al
 * profesional asignado, y las acciones sobre un caso exigen ficha profesional.
 */
class AccesoExcepcionalService
{
    public function vigente(User $administrador): ?AccesoExcepcional
    {
        return AccesoExcepcional::query()
            ->vigentes()
            ->where('user_id', $administrador->id)
            ->latest('id')
            ->first();
    }

    public function abrir(User $administrador, string $motivo): AccesoExcepcional
    {
        if ($this->vigente($administrador) !== null) {
            throw new DomainException('Ya tienes un acceso vigente.');
        }

        return DB::transaction(function () use ($administrador, $motivo): AccesoExcepcional {
            $acceso = AccesoExcepcional::query()->create([
                'user_id' => $administrador->id,
                'motivo' => trim($motivo),
                'vence_at' => now()->addMinutes((int) config('panel.acceso_excepcional_minutos')),
            ]);

            $this->registrar($administrador, AccionCuenta::AccesoExcepcionalAbierto, trim($motivo));

            return $acceso;
        });
    }

    public function cerrar(User $administrador): void
    {
        $acceso = $this->vigente($administrador);

        if ($acceso === null) {
            return;
        }

        DB::transaction(function () use ($administrador, $acceso): void {
            $acceso->forceFill(['cerrado_at' => now()])->save();
            $this->registrar($administrador, AccionCuenta::AccesoExcepcionalCerrado);
        });
    }

    /**
     * Deja constancia de un caso consultado con el acceso excepcional (no guarda su contenido).
     */
    public function registrarConsulta(User $administrador, Caso $caso): void
    {
        $this->registrar($administrador, AccionCuenta::CasoConsultado, "Caso #{$caso->id} ({$caso->nivel->etiqueta()})");
    }

    private function registrar(User $administrador, AccionCuenta $accion, ?string $detalle = null): void
    {
        AuditoriaCuenta::query()->create([
            'actor_id' => $administrador->id,
            'objetivo_id' => null,
            'accion' => $accion,
            'detalle' => $detalle,
        ]);
    }
}
