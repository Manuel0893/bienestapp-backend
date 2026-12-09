<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Enums\RangoEdad;
use App\Http\Controllers\Controller;
use App\Models\Cargo;
use App\Models\Comuna;
use App\Models\Rubro;
use App\Models\TipoConsentimiento;
use Illuminate\Http\JsonResponse;

/**
 * Listas de apoyo para los formularios de la app (registro y perfil). Son públicas:
 * no contienen datos de personas y la pantalla de registro las necesita antes de tener sesión.
 */
class CatalogoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'comunas' => Comuna::query()->orderBy('nombre')->get(['id', 'nombre', 'region_id']),
            'rubros' => Rubro::query()->orderBy('nombre')->get(['id', 'nombre']),
            // Cargos por tipo de organización: la app muestra los del tipo de la organización cuyo código ingresó la persona.
            'cargos' => Cargo::query()->orderBy('id')->get(['id', 'tipo_organizacion', 'nombre'])
                ->map(fn (Cargo $cargo): array => ['id' => $cargo->id, 'tipo' => $cargo->tipo_organizacion->value, 'nombre' => $cargo->nombre])
                ->values(),
            'rangos_edad' => array_map(fn (RangoEdad $rango): string => $rango->value, RangoEdad::cases()),
            'tipos_consentimiento' => TipoConsentimiento::query()->disponibles()->orderBy('id')->get(['codigo', 'descripcion']),
            // Solo los estados que la app ofrece: sin "omitido" (lo registra el sistema) ni "cansado" (retirado).
            'estados_checkin' => collect(EstadoCheckIn::ofrecidos())
                ->map(fn (EstadoCheckIn $estado): array => ['valor' => $estado->value, 'etiqueta' => $estado->etiqueta()])
                ->values(),
            // Motivos que se eligen al enviar un estado que no es «bien».
            'motivos_checkin' => array_map(
                fn (MotivoCheckIn $motivo): array => [
                    'valor' => $motivo->value,
                    'etiqueta' => $motivo->etiqueta(),
                    'subopciones' => collect($motivo->subopciones())->map(fn (string $etiqueta, string $valor): array => ['valor' => $valor, 'etiqueta' => $etiqueta])->values(),
                ],
                MotivoCheckIn::cases(),
            ),
        ]);
    }
}
