<?php

use App\Models\Profesional;
use App\Services\PeriodoPiloto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('sin fecha de inicio el periodo son los ultimos dias configurados hasta hoy', function () {
    $this->travelTo('2027-03-20 10:00:00');
    config(['piloto.inicio' => null, 'piloto.dias' => 14]);

    $periodo = PeriodoPiloto::actual();

    expect($periodo['configurado'])->toBeFalse()
        ->and($periodo['desde']->toDateString())->toBe('2027-03-07')
        ->and($periodo['hasta']->toDateString())->toBe('2027-03-20')
        ->and($periodo['dias'])->toBe(14);
});

test('con fecha de inicio el periodo va hasta hoy y se detiene al cumplir los dias', function () {
    config(['piloto.inicio' => '2027-03-01', 'piloto.dias' => 28]);

    $this->travelTo('2027-03-10 10:00:00');
    expect(PeriodoPiloto::actual()['hasta']->toDateString())->toBe('2027-03-10');

    $this->travelTo('2027-05-10 10:00:00');
    $periodo = PeriodoPiloto::actual();
    expect($periodo['desde']->toDateString())->toBe('2027-03-01')
        ->and($periodo['hasta']->toDateString())->toBe('2027-03-28');

    // Si el piloto aún no empieza, el rango es el primer día.
    $this->travelTo('2027-02-01 10:00:00');
    expect(PeriodoPiloto::actual()['hasta']->toDateString())->toBe('2027-03-01');
});

test('el periodo nunca dura menos de una semana y una fecha invalida se ignora', function () {
    config(['piloto.dias' => 2, 'piloto.inicio' => 'pronto']);

    expect(PeriodoPiloto::dias())->toBe(7)
        ->and(PeriodoPiloto::inicio())->toBeNull();
});

test('las metricas usan el periodo configurado por defecto y se puede cambiar a mano', function () {
    $this->travelTo('2027-04-15 10:00:00');
    config(['piloto.inicio' => '2027-03-01', 'piloto.dias' => 14]);
    $supervisor = Profesional::factory()->create(['es_supervisor' => true])->user;

    $this->actingAs($supervisor)->get(route('panel.metricas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filtros.desde', '2027-03-01')
            ->where('filtros.hasta', '2027-03-14')
            ->where('periodo_piloto.configurado', true)
            ->where('periodo_piloto.dias', 14));

    $this->actingAs($supervisor)->get(route('panel.metricas.index', ['desde' => '2027-03-05', 'hasta' => '2027-03-08']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filtros.desde', '2027-03-05')
            ->where('filtros.hasta', '2027-03-08'));
});
