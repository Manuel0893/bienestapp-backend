<?php

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Enums\TipoEventoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\DestinoDerivacion;
use App\Models\Motivo;
use App\Models\Profesional;
use App\Models\User;
use App\Services\CasoService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function profesionalConFicha(int $limite = 10): User
{
    $user = User::factory()->create();
    Profesional::factory()->create(['user_id' => $user->id, 'limite_casos' => $limite]);

    return $user;
}

test('abrir crea el caso nuevo con sus motivos y el evento creado', function () {
    $motivo = Motivo::create(['nombre' => 'Tendencia de ánimo']);

    $caso = app(CasoService::class)->abrir(AppUser::factory()->create(), NivelCaso::Amarillo, [$motivo]);

    expect($caso->estado)->toBe(EstadoCaso::Nuevo)
        ->and($caso->nivel)->toBe(NivelCaso::Amarillo)
        ->and($caso->motivos)->toHaveCount(1)
        ->and($caso->eventos->first()->tipo)->toBe(TipoEventoCaso::Creado)
        ->and($caso->eventos->first()->user_id)->toBeNull();
});

test('tomar asigna el caso, cambia el estado y registra el evento', function () {
    $profesional = profesionalConFicha();
    $caso = Caso::factory()->create();

    $caso = app(CasoService::class)->tomar($caso, $profesional);

    expect($caso->estado)->toBe(EstadoCaso::EnContacto)
        ->and($caso->asignado_a)->toBe($profesional->id)
        ->and($caso->eventos()->where('tipo', TipoEventoCaso::Tomado)->where('user_id', $profesional->id)->exists())->toBeTrue();
});

test('tomar rechaza un caso que ya fue tomado', function () {
    $caso = app(CasoService::class)->tomar(Caso::factory()->create(), profesionalConFicha());

    app(CasoService::class)->tomar($caso, profesionalConFicha());
})->throws(DomainException::class, 'nuevo y sin asignar');

test('tomar rechaza a un usuario sin ficha profesional', function () {
    app(CasoService::class)->tomar(Caso::factory()->create(), User::factory()->create());
})->throws(DomainException::class, 'ficha profesional');

test('tomar rechaza cuando el profesional alcanzó su límite de casos', function () {
    $profesional = profesionalConFicha(limite: 1);
    Caso::factory()->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnContacto]);

    app(CasoService::class)->tomar(Caso::factory()->create(), $profesional);
})->throws(DomainException::class, 'límite');

test('devolver libera el caso y lo deja nuevo', function () {
    $profesional = profesionalConFicha();
    $caso = app(CasoService::class)->tomar(Caso::factory()->create(), $profesional);

    $caso = app(CasoService::class)->devolver($caso, $profesional, 'Fuera de mi alcance');

    expect($caso->estado)->toBe(EstadoCaso::Nuevo)
        ->and($caso->asignado_a)->toBeNull()
        ->and($caso->eventos()->where('tipo', TipoEventoCaso::Devuelto)->exists())->toBeTrue();
});

test('devolver rechaza a un profesional que no tiene el caso', function () {
    $caso = app(CasoService::class)->tomar(Caso::factory()->create(), profesionalConFicha());

    app(CasoService::class)->devolver($caso, profesionalConFicha());
})->throws(DomainException::class, 'no está asignado');

test('reclasificar cambia el nivel y deja el detalle en el evento', function () {
    $caso = Caso::factory()->create(['nivel' => NivelCaso::Amarillo]);

    $caso = app(CasoService::class)->reclasificar($caso, null, NivelCaso::Rojo);

    expect($caso->nivel)->toBe(NivelCaso::Rojo)
        ->and($caso->eventos()->where('tipo', TipoEventoCaso::Reclasificado)->first()->detalle)->toBe('Amarillo → Rojo');
});

test('reclasificar al mismo nivel no crea evento', function () {
    $caso = Caso::factory()->create(['nivel' => NivelCaso::Rojo]);

    app(CasoService::class)->reclasificar($caso, null, NivelCaso::Rojo);

    expect($caso->eventos()->count())->toBe(0);
});

test('derivar marca el caso como derivado y guarda el destino en el evento', function () {
    $profesional = profesionalConFicha();
    $destino = DestinoDerivacion::create(['nombre' => 'Mutual', 'tipo' => 'mutual']);
    $caso = app(CasoService::class)->tomar(Caso::factory()->create(), $profesional);

    $caso = app(CasoService::class)->derivar($caso, $profesional, $destino);

    expect($caso->estado)->toBe(EstadoCaso::Derivado)
        ->and($caso->eventos()->where('tipo', TipoEventoCaso::Derivado)->first()->destino_id)->toBe($destino->id);
});

test('cerrar fija cerrado_at y después no se puede reclasificar', function () {
    $profesional = profesionalConFicha();
    $caso = app(CasoService::class)->tomar(Caso::factory()->create(), $profesional);

    $caso = app(CasoService::class)->cerrar($caso, $profesional);

    expect($caso->estado)->toBe(EstadoCaso::Cerrado)
        ->and($caso->cerrado_at)->not->toBeNull();

    app(CasoService::class)->reclasificar($caso, null, NivelCaso::Rojo);
})->throws(DomainException::class, 'cerrado');

test('iniciar seguimiento desde en contacto cambia el estado y registra el evento', function () {
    $profesional = profesionalConFicha();
    $caso = Caso::factory()->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnContacto]);

    $caso = app(CasoService::class)->iniciarSeguimiento($caso, $profesional, 'Control semanal');

    expect($caso->estado)->toBe(EstadoCaso::EnSeguimiento)
        ->and($caso->eventos()->latest('id')->first())
        ->tipo->toBe(TipoEventoCaso::SeguimientoIniciado)
        ->detalle->toBe('Control semanal');
});

test('un caso derivado tambien puede pasar a seguimiento', function () {
    $profesional = profesionalConFicha();
    $caso = Caso::factory()->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::Derivado]);

    $caso = app(CasoService::class)->iniciarSeguimiento($caso, $profesional);

    expect($caso->estado)->toBe(EstadoCaso::EnSeguimiento);
});

test('no se inicia seguimiento si el caso ya esta en seguimiento', function () {
    $profesional = profesionalConFicha();
    $caso = Caso::factory()->create(['asignado_a' => $profesional->id, 'estado' => EstadoCaso::EnSeguimiento]);

    app(CasoService::class)->iniciarSeguimiento($caso, $profesional);
})->throws(DomainException::class, 'en contacto o derivado');

test('no se inicia seguimiento en un caso de otro profesional ni cerrado', function () {
    $dueno = profesionalConFicha();
    $caso = Caso::factory()->create(['asignado_a' => $dueno->id, 'estado' => EstadoCaso::EnContacto]);

    expect(fn () => app(CasoService::class)->iniciarSeguimiento($caso, profesionalConFicha()))
        ->toThrow(DomainException::class);

    $cerrado = Caso::factory()->cerrado()->create(['asignado_a' => $dueno->id]);

    expect(fn () => app(CasoService::class)->iniciarSeguimiento($cerrado, $dueno))
        ->toThrow(DomainException::class);
});
