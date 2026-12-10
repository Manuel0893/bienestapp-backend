<?php

namespace App\Policies;

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Models\Caso;
use App\Models\User;

/**
 * Reglas de acceso de los profesionales del panel a los casos.
 *
 * Solo los usuarios con ficha en `profesionales` operan sobre casos. Un caso sin asignar
 * es visible para todos ellos (bandeja de entrada); uno asignado, solo para su profesional.
 * Los casos nacen del triaje (CasoService::abrir) y nunca se eliminan.
 *
 * Laravel descubre esta política sola por el nombre (Caso → CasoPolicy) y se usa con
 * `$user->can('view', $caso)` o `Gate::authorize(...)`.
 */
class CasoPolicy
{
    /**
     * Ver el listado de casos (bandeja): requiere ficha profesional.
     */
    public function viewAny(User $user): bool
    {
        return $this->esProfesional($user) || $user->tieneAccesoExcepcional();
    }

    /**
     * Ver un caso: si está sin asignar lo ve cualquier profesional; si no, solo el asignado
     * y los supervisores (que necesitan verlo para reasignarlo; las notas clínicas siguen siendo solo del asignado).
     */
    public function view(User $user, Caso $caso): bool
    {
        // Un administrador con acceso excepcional vigente ve cualquier caso, solo en lectura.
        if ($user->tieneAccesoExcepcional()) {
            return true;
        }

        return $this->esProfesional($user)
            && ($caso->asignado_a === null || $this->estaAsignadoA($user, $caso) || $this->esSupervisor($user));
    }

    /**
     * Los casos los abre el sistema, no las personas del panel.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Tomar un caso: solo si es nuevo y sin asignar.
     * El cupo del profesional lo valida CasoService::tomar.
     */
    public function tomar(User $user, Caso $caso): bool
    {
        return $this->esProfesional($user)
            && $caso->estado === EstadoCaso::Nuevo
            && $caso->asignado_a === null;
    }

    /**
     * Gestionar un caso abierto (devolver, reclasificar, derivar, cerrar, escribir notas):
     * solo su profesional asignado y mientras no esté cerrado.
     */
    public function update(User $user, Caso $caso): bool
    {
        return $this->estaAsignadoA($user, $caso)
            && $caso->estado !== EstadoCaso::Cerrado;
    }

    /**
     * Iniciar el seguimiento: el profesional asignado, con el caso en contacto o derivado.
     */
    public function iniciarSeguimiento(User $user, Caso $caso): bool
    {
        return $this->update($user, $caso) && $caso->estado->permiteSeguimiento();
    }

    /**
     * Ver la identidad real (protocolo de emergencia): solo el profesional asignado,
     * con el caso abierto y en un nivel que lo permita (rojo; amarillo según configuración). El consentimiento del usuario lo valida el servicio.
     */
    public function verIdentidadEmergencia(User $user, Caso $caso): bool
    {
        return $this->update($user, $caso) && $caso->nivel->permiteVerIdentidad();
    }

    /**
     * Habilitar el botón de ayuda de la persona fuera de su jornada: el profesional asignado, con el caso abierto.
     */
    public function habilitarAyuda(User $user, Caso $caso): bool
    {
        return $this->update($user, $caso);
    }

    /**
     * Registrar una llamada (a emergencias, a la persona, etc.): solo el profesional asignado
     * y solo en casos rojos abiertos.
     */
    public function registrarLlamada(User $user, Caso $caso): bool
    {
        return $this->update($user, $caso) && $caso->nivel === NivelCaso::Rojo;
    }

    /**
     * Los casos clínicos no se eliminan: su historial es parte del registro.
     */
    public function delete(User $user, Caso $caso): bool
    {
        return false;
    }

    /**
     * Indica si el usuario tiene ficha profesional.
     */
    private function esProfesional(User $user): bool
    {
        return $user->profesional !== null;
    }

    /**
     * Reabrir un caso cerrado: solo supervisores.
     */
    public function reabrir(User $user, Caso $caso): bool
    {
        return $this->esSupervisor($user) && $caso->estado === EstadoCaso::Cerrado;
    }

    /**
     * Pasar un caso abierto a otro profesional: solo supervisores.
     */
    public function reasignar(User $user, Caso $caso): bool
    {
        return $this->esSupervisor($user) && $caso->estado !== EstadoCaso::Cerrado;
    }

    /**
     * Ver la carga del equipo y las estadísticas globales: solo supervisores.
     * Se usa como `$user->can('verEquipo', Caso::class)`.
     */
    public function verEquipo(User $user): bool
    {
        return $this->esSupervisor($user);
    }

    private function esSupervisor(User $user): bool
    {
        return $user->profesional?->es_supervisor === true;
    }

    /**
     * Indica si el caso está asignado a este usuario (que además debe ser profesional).
     */
    private function estaAsignadoA(User $user, Caso $caso): bool
    {
        return $this->esProfesional($user) && $caso->asignado_a === $user->id;
    }
}
