<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActualizarPerfilRequest;
use App\Http\Resources\PerfilResource;
use Illuminate\Http\Request;

/**
 * Perfil seudónimo del usuario autenticado.
 */
class PerfilController extends Controller
{
    public function show(Request $request): PerfilResource
    {
        return new PerfilResource($request->user('app'));
    }

    public function update(ActualizarPerfilRequest $request): PerfilResource
    {
        $usuario = $request->user('app');
        $usuario->update($request->validated());

        return new PerfilResource($usuario);
    }
}
