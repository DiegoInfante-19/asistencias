<?php

namespace App\Policies;

use App\Models\Sesion;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SesionPolicy
{
    /**
     * Verifica si un usuario tiene autorización operativa sobre la sección de la sesión.
     */
    private function puedeOperarEnSeccion(User $user, Sesion $sesion): Response|bool
    {
        $seccion = $sesion->seccion;

        if (!$seccion || !$seccion->estaActiva()) {
            return Response::deny('Esta sesión pertenece a una sección inactiva y su histórico se encuentra bloqueado.');
        }

        if ($this->esDirectivo($user)) {
            return true;
        }

        if ($user->isProfesor()) {
            $idProfesor = $user->profesor?->id_profesor;

            $pertenece = $idProfesor && $seccion->profesores()
                ->where('profesores.id_profesor', $idProfesor)
                ->exists();

            if (!$pertenece) {
                return Response::deny('No tiene autorización para operar sobre sesiones de esta sección.');
            }

            return true;
        }

        return false;
    }

    private function esDirectivo(User $user): bool
    {
        return (method_exists($user, 'isAdministrador') && $user->isAdministrador())
            || (method_exists($user, 'isCoordinador') && $user->isCoordinador())
            || (method_exists($user, 'isAdmin') && $user->isAdmin());
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Sesion $sesion): bool
    {
        if ($this->esDirectivo($user)) {
            return true;
        }

        if ($user->isProfesor()) {
            $idProfesor = $user->profesor?->id_profesor;
            return $sesion->profesorPerteneceASeccion($idProfesor);
        }

        return false;
    }

    public function create(User $user, ?Seccion $seccion = null): Response|bool
    {
        if ($seccion && !$seccion->estaActiva()) {
            return Response::deny('La sección se encuentra inactiva; no se permiten nuevas sesiones.');
        }

        return $this->esDirectivo($user);
    }

    /**
     * Habilidad operativa diaria: tomar/modificar asistencias y editar el tema/observación de la clase.
     */
    public function registrarClase(User $user, Sesion $sesion): Response|bool
    {
        return $this->puedeOperarEnSeccion($user, $sesion);
    }

    /**
     * Modificación estructural de la sesión (fecha, profesor asignado): solo directivos en secciones activas.
     */
    public function update(User $user, Sesion $sesion): Response|bool
    {
        if (!$this->esDirectivo($user)) {
            return Response::deny('Solo administradores o coordinadores pueden modificar la programación de la sesión.');
        }

        return $this->puedeOperarEnSeccion($user, $sesion);
    }

    public function delete(User $user, Sesion $sesion): Response|bool
    {
        if (!$this->esDirectivo($user)) {
            return Response::deny('Los profesores no pueden anular sesiones. Contacte al encargado.');
        }

        return $this->puedeOperarEnSeccion($user, $sesion);
    }
}