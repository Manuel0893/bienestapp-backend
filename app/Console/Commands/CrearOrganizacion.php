<?php

namespace App\Console\Commands;

use App\Enums\TipoOrganizacion;
use App\Models\Organizacion;
use Illuminate\Console\Command;

/**
 * Crea una organización (empresa o escuela) y muestra su código de invitación, que se entrega a las
 * personas para que lo ingresen al registrarse en la app.
 */
class CrearOrganizacion extends Command
{
    protected $signature = 'organizacion:crear
        {nombre : Nombre de la empresa o escuela}
        {tipo : empresa o escuela}';

    protected $description = 'Crea una organización y genera su código de invitación';

    public function handle(): int
    {
        // `tryFrom` devuelve null si el texto no es un caso del enum (en TS: un lookup que puede dar undefined).
        $tipo = TipoOrganizacion::tryFrom((string) $this->argument('tipo'));

        if ($tipo === null) {
            $this->error('El tipo debe ser «empresa» o «escuela».');

            return self::FAILURE;
        }

        $organizacion = Organizacion::create([
            'nombre' => $this->argument('nombre'),
            'tipo' => $tipo,
            'codigo_invitacion' => Organizacion::generarCodigo(),
        ]);

        $this->info("Organización creada: {$organizacion->nombre} ({$tipo->etiqueta()}).");
        $this->line("Código de invitación: {$organizacion->codigo_invitacion}");

        return self::SUCCESS;
    }
}
