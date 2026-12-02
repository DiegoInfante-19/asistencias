<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Asistencia;
use App\Models\Sesion;
use App\Models\InscripcionSeccion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AsistenciaController extends Controller
{
    public function guardarLote(Request $request)
    {
        $sesion = Sesion::with(['seccion.pnfs', 'seccion.profesores'])->findOrFail($request->id_sesiones);

        // BLINDAJE 1: Si la sección está inactiva, prohibir el registro o modificación de asistencias
        if (!$sesion->seccion->estaActiva()) {
            return response()->json([
                'success' => false,
                'message' => 'Acción denegada: La sección se encuentra inactiva. El registro de asistencia está bloqueado.'
            ], 403);
        }

        Gate::authorize('registrarClase', $sesion);

        // Obtenemos los IDs exactos de inscripciones autorizadas para el usuario actual según su alcance PNF y nivel académico
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profesorFiltro = ($user && $user->isProfesor()) ? $user->profesor : null;
        $idsPnfPermitidos = $sesion->seccion->pnfIdsPermitidosParaProfesor($profesorFiltro);

        $idsPermitidos = InscripcionSeccion::where('id_seccion', $sesion->id_seccion)
            ->where('estatus_inscripcion', 'Activo')
            ->paraProfesor($profesorFiltro, $idsPnfPermitidos)
            ->pluck('id_inscripcion_seccion')
            ->toArray();

        $request->validate([
            'id_sesiones' => 'required|exists:sesiones,id_sesiones',
            'asistencias' => 'nullable|array|max:150',

            'asistencias.*.id_inscripcion_seccion' => [
                'required',
                'distinct',
                Rule::in($idsPermitidos),
            ],
            'asistencias.*.estado'      => 'required|in:presente,ausente,justificada,tarde,ignorar',
            'asistencias.*.observacion' => 'nullable|string|max:255',
        ], [
            'asistencias.*.id_inscripcion_seccion.in' => 'Uno o más estudiantes seleccionados no pertenecen a su PNF o nivel académico asignado en esta sección.',
        ]);

        if (empty($request->asistencias) || count($request->asistencias) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'No seleccionaste el estado de ningún estudiante. Selecciona al menos uno para guardar.'
            ], 422);
        }

        DB::beginTransaction();

        try {
            $idSesiones = $request->id_sesiones;

            foreach ($request->asistencias as $registro) {
                Asistencia::updateOrCreate(
                    [
                        'id_sesiones'            => $idSesiones,
                        'id_inscripcion_seccion' => $registro['id_inscripcion_seccion']
                    ],
                    [
                        'estado_asistencia'      => $registro['estado'],
                        'observacion_asistencia' => $registro['observacion'] ?? null,
                    ]
                );
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'El registro de asistencia se actualizó correctamente.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error en el servidor: ' . $e->getMessage()
            ], 500);
        }
    }
}