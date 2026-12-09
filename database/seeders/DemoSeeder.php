<?php

namespace Database\Seeders;

use App\Enums\EstadoCheckIn;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\CheckIn;
use App\Models\Comuna;
use App\Models\DestinoDerivacion;
use App\Models\Identidad;
use App\Models\Motivo;
use App\Models\NotaClinica;
use App\Models\Rubro;
use App\Models\User;
use App\Services\CasoService;
use App\Services\ConsentimientoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Datos ficticios para probar el panel: usuarios de la app con su identidad,
 * check-ins de las últimas dos semanas y casos en distintos estados.
 * Requiere haber corrido CatalogosSeeder y UserSeeder.
 */
class DemoSeeder extends Seeder
{
    private const int USUARIOS = 12;

    private const int DIAS_DE_CHECKINS = 14;

    public function __construct(
        private CasoService $casos,
        private ConsentimientoService $consentimientos,
    ) {}

    /**
     * Crea los usuarios y sus casos. Si ya hay usuarios de la app, no hace nada
     * para no duplicar datos de prueba.
     */
    public function run(): void
    {
        if (AppUser::query()->exists()) {
            $this->command?->warn('DemoSeeder: ya existen usuarios de la app, se omite.');

            return;
        }

        $comunas = Comuna::query()->get();
        $rubros = Rubro::query()->get();
        $motivos = Motivo::query()->get();

        $usuarios = [];
        for ($i = 0; $i < self::USUARIOS; $i++) {
            $usuarios[] = $this->crearUsuario($comunas->random(), $rubros->random());
        }

        // Los primeros usuarios tendrán casos; el resto queda "en verde" (sin caso).
        $this->crearCasos(array_slice($usuarios, 0, 8), $motivos);
    }

    /**
     * Crea un usuario de la app con su identidad (unidos por `codigo_interno`),
     * consentimientos y sus check-ins recientes.
     */
    private function crearUsuario(Comuna $comuna, Rubro $rubro): AppUser
    {
        $appUser = AppUser::factory()->create([
            'comuna_id' => $comuna->id,
            'rubro_id' => $rubro->id,
        ]);

        // No hay relación Eloquent entre AppUser e Identidad: se unen solo por `codigo_interno`.
        Identidad::factory()->create(['codigo_interno' => $appUser->codigo_interno]);

        $this->consentimientos->otorgar($appUser, 'compartir_profesional');
        if (fake()->boolean(60)) {
            $this->consentimientos->otorgar($appUser, ConsentimientoService::IDENTIDAD_EMERGENCIA);
        }

        $this->crearCheckIns($appUser);

        return $appUser;
    }

    /**
     * Un check-in por día, con una mezcla de estados. Se crean directo con la factory
     * (sin pasar por CheckInService) para que el triaje no abra casos por su cuenta.
     */
    private function crearCheckIns(AppUser $appUser): void
    {
        for ($dia = self::DIAS_DE_CHECKINS; $dia >= 1; $dia--) {
            CheckIn::factory()->create([
                'app_user_id' => $appUser->id,
                'estado' => fake()->randomElement(EstadoCheckIn::cases()),
                'registrado_at' => now()->subDays($dia)->setTime(20, 0),
            ]);
        }
    }

    /**
     * Abre casos con CasoService (así quedan sus eventos) y los lleva a distintos estados
     * para que la bandeja muestre variedad: nuevo, en contacto, derivado, cerrado y reclasificado.
     *
     * @param  list<AppUser>  $usuarios
     * @param  Collection<int, Motivo>  $motivos
     */
    private function crearCasos(array $usuarios, $motivos): void
    {
        $profesional = User::query()->where('email', 'profesional1@example.com')->firstOrFail();
        $destino = DestinoDerivacion::query()->where('nombre', 'Mutual de Seguridad CChC')->firstOrFail();

        $niveles = [
            NivelCaso::Rojo, NivelCaso::Amarillo, NivelCaso::Amarillo, NivelCaso::Rojo,
            NivelCaso::Amarillo, NivelCaso::Amarillo, NivelCaso::Rojo, NivelCaso::Amarillo,
        ];

        $abiertos = [];
        foreach ($usuarios as $indice => $appUser) {
            $abiertos[] = $this->casos->abrir(
                $appUser,
                $niveles[$indice],
                $motivos->random(2),
            );
        }

        // 0 y 1: quedan nuevos y sin asignar (bandeja de entrada).
        // 2 y 3: tomados por el profesional, con una nota clínica.
        foreach ([2, 3] as $i) {
            $caso = $this->casos->tomar($abiertos[$i], $profesional);
            NotaClinica::query()->create([
                'caso_id' => $caso->id,
                'user_id' => $profesional->id,
                'contenido' => 'Nota ficticia de prueba: primer contacto realizado.',
            ]);
        }

        // 4: derivado a la Mutual.
        $caso = $this->casos->tomar($abiertos[4], $profesional);
        $this->casos->derivar($caso, $profesional, $destino, 'Derivación ficticia de prueba.');

        // 5: tomado y luego cerrado.
        $caso = $this->casos->tomar($abiertos[5], $profesional);
        $this->casos->cerrar($caso, $profesional, 'Cierre ficticio de prueba.');

        // 6: caso rojo reclasificado a amarillo por el sistema (autor null).
        $this->casos->reclasificar($abiertos[6], null, NivelCaso::Amarillo);
        // 7 queda nuevo, para tener tres casos sin asignar en la bandeja.
    }
}
