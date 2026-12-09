<?php

namespace App\Policies;

use App\Models\Turno;
use App\Models\User;

/**
 * Quién ve y quién planifica la guardia.
 *
 * Ver los turnos: cualquier profesional. Crear, editar o borrar: solo supervisores,
 * y únicamente turnos que no terminaron (el historial de guardias no se reescribe).
 */
class TurnoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->profesional !== null;
    }

    public function create(User $user): bool
    {
        return $this->esSupervisor($user);
    }

    public function update(User $user, Turno $turno): bool
    {
        return $this->esSupervisor($user) && $turno->fin->isFuture();
    }

    public function delete(User $user, Turno $turno): bool
    {
        return $this->update($user, $turno);
    }

    private function esSupervisor(User $user): bool
    {
        // `?->` devuelve null si `profesional` es null (igual que `?.` en TypeScript).
        return $user->profesional?->es_supervisor === true;
    }
}
