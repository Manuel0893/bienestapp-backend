<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organizacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Verifica un código de invitación antes de registrarse: devuelve el nombre y el tipo de la organización
 * para que la app muestre la lista de cargos que corresponde. Con límite de intentos (ruta pública).
 */
class OrganizacionController extends Controller
{
    public function verificar(Request $request): JsonResponse
    {
        $codigo = $request->validate(['codigo' => ['required', 'string', 'max:20']])['codigo'];
        $organizacion = Organizacion::activaPorCodigo($codigo);

        if ($organizacion === null) {
            return response()->json(['mensaje' => 'No encontramos ese código. Revísalo o pídelo a tu organización.'], 404);
        }

        return response()->json(['nombre' => $organizacion->nombre, 'tipo' => $organizacion->tipo->value]);
    }
}
