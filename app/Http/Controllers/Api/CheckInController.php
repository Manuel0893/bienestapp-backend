<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegistrarCheckInRequest;
use App\Http\Resources\CheckInResource;
use App\Services\CheckInService;
use App\Services\ReconocimientoService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Check-in diario del usuario. El triaje corre en el servidor y su resultado nunca se devuelve.
 */
class CheckInController extends Controller
{
    /**
     * Registra el check-in de hoy. Si ya respondió, 422.
     */
    public function store(RegistrarCheckInRequest $request, CheckInService $checkIns, ReconocimientoService $reconocimiento): JsonResponse
    {
        try {
            $checkIn = $checkIns->registrar(
                $request->user('app'),
                $request->enum('estado', EstadoCheckIn::class),
                $request->validated('nota'),
                $request->enum('motivo', MotivoCheckIn::class),
                $request->validated('submotivo'),
            );
        } catch (DomainException $error) {
            return response()->json(['mensaje' => $error->getMessage()], 422);
        }

        // `additional` agrega claves al mismo nivel que `data`. El reconocimiento es null casi siempre.
        return (new CheckInResource($checkIn))
            ->additional(['reconocimiento' => $reconocimiento->deHoy($request->user('app'))])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Estado del check-in de hoy: `data` es null si aún no responde (un "omitido" del sistema cuenta como no respondido).
     */
    public function hoy(Request $request, ReconocimientoService $reconocimiento): JsonResponse
    {
        $checkIn = $request->user('app')->checkIns()
            ->whereDate('registrado_at', today())
            ->where('estado', '!=', EstadoCheckIn::Omitido)
            ->latest('registrado_at')
            ->first();

        return response()->json([
            'data' => $checkIn === null ? null : (new CheckInResource($checkIn))->resolve($request),
            // Si hoy cumplió un período de días seguidos bien, la app lo celebra; si no, es null.
            'reconocimiento' => $checkIn === null ? null : $reconocimiento->deHoy($request->user('app')),
        ]);
    }

    /**
     * Historial de los últimos 30 días (para el gráfico de ánimo), del más reciente al más antiguo.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return CheckInResource::collection(
            $request->user('app')->checkIns()->ultimosDias(30)->latest('registrado_at')->get(),
        );
    }
}
