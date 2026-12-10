<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TipoConsentimiento;
use App\Services\ConsentimientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Consentimientos del usuario: ver cuáles tiene, otorgar y revocar.
 */
class ConsentimientoController extends Controller
{
    public function index(Request $request, ConsentimientoService $consentimientos): JsonResponse
    {
        $vigentes = $request->user('app')->consentimientos()->activos()->with('tipoConsentimiento')->get()
            ->pluck('tipoConsentimiento.codigo');

        return response()->json(['data' => TipoConsentimiento::query()->disponibles()->orderBy('id')->get()->map(fn (TipoConsentimiento $tipo): array => [
            'codigo' => $tipo->codigo,
            'descripcion' => $tipo->descripcion,
            'otorgado' => $vigentes->contains($tipo->codigo),
        ])]);
    }

    /**
     * Otorga el consentimiento (idempotente). Un código inexistente da 404.
     */
    public function update(Request $request, string $codigo, ConsentimientoService $consentimientos): JsonResponse
    {
        $consentimientos->otorgar($request->user('app'), $codigo);

        return response()->json(['codigo' => $codigo, 'otorgado' => true]);
    }

    /**
     * Revoca el consentimiento. No borra el historial.
     */
    public function destroy(Request $request, string $codigo, ConsentimientoService $consentimientos): JsonResponse
    {
        abort_unless(TipoConsentimiento::query()->where('codigo', $codigo)->exists(), 404);

        $consentimientos->revocar($request->user('app'), $codigo);

        return response()->json(['codigo' => $codigo, 'otorgado' => false]);
    }
}
