<?php

namespace App\Services;

use App\Models\AppUser;
use App\Models\Consentimiento;
use App\Models\TipoConsentimiento;

/**
 * Otorgar, revocar y consultar consentimientos. La tabla guarda historial:
 * revocar no borra, solo marca `revocado_at`; volver a otorgar crea una fila nueva.
 */
class ConsentimientoService
{
    // Constantes de clase con los códigos de `tipos_consentimiento` (ver CatalogosSeeder).
    // Se usan como `ConsentimientoService::COMPARTIR_PROFESIONAL`, como un `static readonly` de TS.
    public const string COMPARTIR_PROFESIONAL = 'compartir_profesional';

    public const string IDENTIDAD_EMERGENCIA = 'identidad_emergencia';

    public const string USAR_ASISTENTE_IA = 'usar_asistente_ia';

    /**
     * Otorga el consentimiento. Si ya hay uno vigente, lo devuelve sin duplicarlo.
     */
    public function otorgar(AppUser $appUser, string $codigo): Consentimiento
    {
        $tipo = TipoConsentimiento::query()->disponibles()->where('codigo', $codigo)->firstOrFail();

        $vigente = $appUser->consentimientos()
            ->activos()
            ->where('tipo_consentimiento_id', $tipo->id)
            ->first();

        return $vigente ?? $appUser->consentimientos()->create([
            'tipo_consentimiento_id' => $tipo->id,
            'otorgado_at' => now(),
        ]);
    }

    /**
     * Revoca el consentimiento vigente. No hace nada si no había ninguno.
     */
    public function revocar(AppUser $appUser, string $codigo): void
    {
        $appUser->consentimientos()
            ->activos()
            ->whereHas('tipoConsentimiento', fn ($tipo) => $tipo->where('codigo', $codigo))
            ->update(['revocado_at' => now()]);
    }

    public function tiene(AppUser $appUser, string $codigo): bool
    {
        return $appUser->consentimientos()
            ->activos()
            ->whereHas('tipoConsentimiento', fn ($tipo) => $tipo->where('codigo', $codigo))
            ->exists();
    }
}
