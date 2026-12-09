<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\MetricasPilotoRequest;
use App\Services\MetricasPilotoService;
use App\Services\PeriodoPiloto;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Métricas del piloto con gráficos y versión para imprimir. Solo cifras agregadas (sin personas).
 */
class MetricasPilotoController extends Controller
{
    public function index(MetricasPilotoRequest $request, MetricasPilotoService $metricas): Response
    {
        return Inertia::render('panel/metricas/index', $this->datos($request, $metricas));
    }

    /** Informe de datos: las mismas cifras en tablas, con numerador y denominador, para leer o imprimir. */
    public function datosCrudos(MetricasPilotoRequest $request, MetricasPilotoService $metricas): Response
    {
        return Inertia::render('panel/metricas/datos', $this->datos($request, $metricas));
    }

    /** Descarga el informe de datos en CSV (abre en Excel). */
    public function csv(MetricasPilotoRequest $request, MetricasPilotoService $metricas): HttpResponse
    {
        $datos = $this->datos($request, $metricas);
        $nombre = 'informe-datos-piloto-'.$datos['informe']['periodo']['desde'].'_'.$datos['informe']['periodo']['hasta'].'.csv';

        return response($metricas->aCsv($datos['informe']), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nombre.'"',
        ]);
    }

    /**
     * Calcula el informe con el período pedido. Por defecto usa el período del piloto configurado
     * (`config/piloto.php`: PILOTO_INICIO y PILOTO_DIAS).
     *
     * @return array{informe: array<string, mixed>, filtros: array<string, mixed>, periodo_piloto: array<string, mixed>, generado_at: string}
     */
    private function datos(MetricasPilotoRequest $request, MetricasPilotoService $metricas): array
    {
        $periodo = PeriodoPiloto::actual();
        $desde = Carbon::parse($request->validated('desde') ?? $periodo['desde']);
        $hasta = Carbon::parse($request->validated('hasta') ?? $periodo['hasta']);
        $invitados = $request->validated('invitados');

        return [
            'informe' => $metricas->calcular($desde, $hasta, $invitados === null ? null : (int) $invitados),
            'filtros' => ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'invitados' => $invitados],
            // Lo que dice la configuración, para que la pantalla muestre de dónde sale el período por defecto.
            'periodo_piloto' => [
                'desde' => $periodo['desde']->toDateString(),
                'hasta' => $periodo['hasta']->toDateString(),
                'dias' => $periodo['dias'],
                'configurado' => $periodo['configurado'],
            ],
            'generado_at' => now()->toIso8601String(),
        ];
    }
}
