<?php

use App\Models\AppUser;
use App\Services\JornadaLaboral;
use Illuminate\Support\Carbon;

/** Fecha de prueba en la zona de la app. Noviembre de 2026: 16 = lunes, 20 = viernes, 21 = sábado. */
function jornadaFecha(int $dia, string $hora): Carbon
{
    return Carbon::create(2026, 11, $dia, (int) substr($hora, 0, 2), (int) substr($hora, 3, 2));
}

test('esta en horario solo en dias laborales y entre inicio (incluido) y fin (excluido)', function () {
    $jornada = new JornadaLaboral;

    expect($jornada->estaEnHorario(jornadaFecha(18, '10:00')))->toBeTrue()
        ->and($jornada->estaEnHorario(jornadaFecha(18, '08:00')))->toBeTrue()
        ->and($jornada->estaEnHorario(jornadaFecha(18, '18:00')))->toBeFalse()
        ->and($jornada->estaEnHorario(jornadaFecha(18, '07:59')))->toBeFalse()
        ->and($jornada->estaEnHorario(jornadaFecha(21, '10:00')))->toBeFalse();
});

test('los minutos laborales dejan fuera noches y fines de semana', function () {
    $jornada = new JornadaLaboral;

    expect($jornada->minutosLaboralesEntre(jornadaFecha(18, '09:00'), jornadaFecha(18, '09:45')))->toBe(45)
        // Viernes 17:50 a lunes 08:10: 10 minutos del viernes + 10 del lunes.
        ->and($jornada->minutosLaboralesEntre(jornadaFecha(20, '17:50'), jornadaFecha(23, '08:10')))->toBe(20)
        // Un día completo de jornada.
        ->and($jornada->minutosLaboralesEntre(jornadaFecha(18, '00:00'), jornadaFecha(19, '00:00')))->toBe(600)
        // Todo un fin de semana: nada.
        ->and($jornada->minutosLaboralesEntre(jornadaFecha(20, '19:00'), jornadaFecha(23, '07:00')))->toBe(0)
        // Fechas al revés o iguales.
        ->and($jornada->minutosLaboralesEntre(jornadaFecha(19, '10:00'), jornadaFecha(18, '10:00')))->toBe(0);
});

test('la jornada se lee de la persona con valores por defecto y su duracion', function () {
    $persona = AppUser::factory()->create(['jornada_dias' => [2, 4], 'jornada_inicio' => '09:30:00', 'jornada_fin' => '13:30:00']);
    $jornada = JornadaLaboral::de($persona);

    expect($jornada->dias)->toBe([2, 4])
        ->and($jornada->inicio)->toBe('09:30')
        ->and($jornada->minutosPorDia())->toBe(240)
        ->and($jornada->horaDeCheckInPorDefecto())->toBe('12:30')
        ->and(JornadaLaboral::de(new AppUser)->dias)->toBe([1, 2, 3, 4, 5]);
});

test('valida la duracion minima y la hora del check-in', function () {
    expect(JornadaLaboral::errores([1], '09:00', '09:30', null))->toHaveKey('jornada_fin')
        ->and(JornadaLaboral::errores([1], '18:00', '08:00', null))->toHaveKey('jornada_fin')
        ->and(JornadaLaboral::errores([1], '08:00', '18:00', '19:00'))->toHaveKey('hora_checkin')
        ->and(JornadaLaboral::errores([1], '08:00', '18:00', '17:59'))->toBeEmpty();
});
