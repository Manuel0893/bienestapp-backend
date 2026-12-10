<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AuditoriaCuenta;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Historial de lo que han hecho los administradores con las cuentas (solo administradores).
 */
class AuditoriaController extends Controller
{
    public function index(): Response
    {
        $registros = AuditoriaCuenta::query()
            ->with(['actor:id,name', 'objetivo:id,name'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(40)
            ->through(fn (AuditoriaCuenta $a): array => [
                'id' => $a->id,
                'accion' => $a->accion->value,
                'accion_etiqueta' => $a->accion->etiqueta(),
                'actor' => $a->actor?->name,
                'objetivo' => $a->objetivo?->name,
                'detalle' => $a->detalle,
                'creado_at' => $a->created_at->toIso8601String(),
            ]);

        return Inertia::render('panel/auditoria/index', ['registros' => $registros]);
    }
}
