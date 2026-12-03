<?php

namespace App\Http\Controllers;

use App\Models\Sesion;
use App\Models\Seccion;
use App\Models\Profesor;
use App\Models\InscripcionSeccion;
use App\Models\Asistencia;
use App\Models\PeriodoReceso;
use App\Models\Pnf;
use App\Models\Empresa;
use App\Models\Titulo;
use App\Services\RecesoService;
use App\Http\Requests\StoreSesionRequest;
use App\Http\Requests\StoreSesionMasivaRequest;
use App\DataTables\SeccionClasesDataTable;
use App\DataTables\SesionesPorSeccionDataTable;
use App\DataTables\AsistenciaSesionDataTable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SesionController extends Controller
{
    public function seccionesIndex(SeccionClasesDataTable $dataTable)
    {
        Gate::authorize('viewAny', Sesion::class);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (request()->ajax()) {
            return $dataTable->ajax();
        }

        $pnfs = Pnf::where('vigencia_pnf', 1)->orderBy('nombre_pnf')->get();
        $empresas = Empresa::orderBy('nombre_empresa')->get();
        $titulos = Titulo::all();

        $profesores = collect();
        if ($user->isAdmin() || $user->isCoordinador()) {
            $profesores = Profesor::with('user')->get()->sortBy(function ($p) {
                return ($p->user->name_users ?? '') . ' ' . ($p->user->last_name_users ?? '');
            });
        }

        return $dataTable->render('sesiones.secciones_index', compact('pnfs', 'empresas', 'titulos', 'profesores'));
    }

    public function sesionesPorSeccion(Seccion $seccion, SesionesPorSeccionDataTable $dataTable, RecesoService $recesoService)
    {
        Gate::authorize('viewAny', Sesion::class);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isCoordinador()) {
            $profesorId = $user->profesor ? $user->profesor->id_profesor : -1;
            $tieneAcceso = $seccion->profesores()->where('profesor_seccion.id_profesor', $profesorId)->exists();

            if (!$tieneAcceso) {
                abort(403, 'No posee autorización para ver las sesiones de esta sección.');
            }
        }

        $seccion->load(['periodoAcademico.cohortesIniciadas', 'pnfs', 'profesores.user']);

        $recesosBase = PeriodoReceso::where('suspension_actividades', 1)->get();
        $inicioRango = $seccion->periodoAcademico?->fecha_inicio ?? Carbon::today()->startOfYear();
        $finRango = $seccion->periodoAcademico?->fecha_fin ?? Carbon::today()->endOfYear();

        $periodosRecesos = collect($recesoService->obtenerIntervalosEnRango($inicioRango, $finRango, $recesosBase))
            ->map(fn(array $item) => [
                'nombre_periodo_receso'       => $item['nombre'],
                'fecha_inicio_periodo_receso' => $item['inicio'],
                'fecha_fin_periodo_receso'    => $item['fin'],
                'tipo_receso'                 => $item['tipo_receso'],
            ])
            ->values();

        if (request()->ajax() || request()->wantsJson()) {
            return $dataTable->withIdSeccion($seccion->id_seccion)->ajax();
        }

        return $dataTable->withIdSeccion($seccion->id_seccion)->render('sesiones.por_seccion', compact('seccion', 'periodosRecesos'));
    }

    public function create(Request $request, RecesoService $recesoService)
    {
        Gate::authorize('create', Sesion::class);

        $seccionSeleccionadaId = $request->get('seccion_id');

        $secciones = Seccion::with(['periodoAcademico.cohortesIniciadas', 'pnfs', 'profesores.user'])
            ->where('estatus_seccion', 'Activa')
            ->get();

        $minInicio = $secciones->pluck('periodoAcademico.fecha_inicio')->filter()->min() ?? Carbon::today()->startOfYear();
        $maxFin = $secciones->pluck('periodoAcademico.fecha_fin')->filter()->max() ?? Carbon::today()->endOfYear();

        $recesosBase = PeriodoReceso::where('suspension_actividades', 1)->get();
        $periodosRecesos = collect($recesoService->obtenerIntervalosEnRango($minInicio, $maxFin, $recesosBase))
            ->map(fn(array $item) => [
                'nombre_periodo_receso'       => $item['nombre'],
                'fecha_inicio_periodo_receso' => $item['inicio'],
                'fecha_fin_periodo_receso'    => $item['fin'],
                'tipo_receso'                 => $item['tipo_receso'],
            ])
            ->values();

        return view('sesiones.create', compact('secciones', 'periodosRecesos', 'seccionSeleccionadaId'));
    }

    public function store(StoreSesionRequest $request)
    {
        $seccion = Seccion::with('periodoAcademico')->findOrFail($request->id_seccion);

        Gate::authorize('create', [Sesion::class, $seccion]);

        $esAjax = $request->expectsJson() || $request->ajax() || $request->wantsJson();

        if (!$seccion->estaActiva()) {
            $msg = 'No se pueden programar sesiones en secciones inactivas.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect()->back()->withInput()->with('error', $msg);
        }

        try {
            $datos = $request->validated();
            $datos['id_profesor'] = null;

            $sesionEliminada = Sesion::onlyTrashed()
                ->where('id_seccion', $datos['id_seccion'])
                ->whereDate('fecha_sesion', $datos['fecha_sesion'])
                ->first();

            if ($sesionEliminada) {
                $sesionEliminada->restore();
                $sesionEliminada->update([
                    'id_profesor'        => null,
                    'observacion_sesion' => $datos['observacion_sesion'] ?? null,
                ]);
            } else {
                Sesion::create($datos);
            }

            if ($esAjax) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sesión académica programada y registrada correctamente.'
                ]);
            }

            return redirect()->back()->with('success', 'Sesión académica programada y registrada correctamente.');
        } catch (\Illuminate\Database\QueryException $e) {
            $mysqlCode = $e->errorInfo[1] ?? null;
            $msg = ($mysqlCode === 1062)
                ? 'Ya existe una sesión registrada para esta sección en la fecha seleccionada.'
                : 'Error de integridad al programar la sesión: ' . ($e->errorInfo[2] ?? $e->getMessage());

            if ($esAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $msg
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', $msg);
        } catch (\Exception $e) {
            if ($esAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al programar la sesión: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', 'Error al programar la sesión: ' . $e->getMessage());
        }
    }

    /**
     * GENERACIÓN MASIVA DE SESIONES (Blindada contra duplicidad, concurrencia y saltos de recesos)
     */
    public function storeMasivo(StoreSesionMasivaRequest $request, RecesoService $recesoService)
    {
        $seccion = Seccion::with('periodoAcademico')->findOrFail($request->id_seccion);

        Gate::authorize('create', [Sesion::class, $seccion]);

        $esAjax = $request->expectsJson() || $request->ajax() || $request->wantsJson();

        if (!$seccion->estaActiva()) {
            $msg = 'No se pueden programar sesiones en secciones inactivas.';
            return $esAjax ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->back()->with('error', $msg);
        }

        $periodo = $seccion->periodoAcademico;
        if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
            $msg = 'La sección no tiene un período académico válido asignado.';
            return $esAjax ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->back()->with('error', $msg);
        }

        if (!in_array(strtolower(trim((string) $periodo->estatus_periodo)), ['activo', 'activa'])) {
            $msg = 'El período académico asociado a esta sección no se encuentra activo.';
            return $esAjax ? response()->json(['success' => false, 'message' => $msg], 422) : redirect()->back()->with('error', $msg);
        }

        $modo = $request->modo_generacion;
        $rangosFechas = [];

        $inicioPeriodo = Carbon::parse($periodo->fecha_inicio)->startOfDay();
        $finPeriodo = Carbon::parse($periodo->fecha_fin)->endOfDay();

        if ($modo === 'periodo') {
            $rangosFechas[] = [
                'inicio' => $inicioPeriodo,
                'fin'    => $finPeriodo
            ];
        } elseif ($modo === 'meses' && is_array($request->input('meses'))) {
            foreach ($request->input('meses') as $anioMes) {
                $inicioMes = Carbon::parse($anioMes . '-01')->startOfMonth()->startOfDay();
                $finMes = $inicioMes->copy()->endOfMonth()->endOfDay();

                if ($inicioMes->lt($inicioPeriodo)) {
                    $inicioMes = $inicioPeriodo->copy();
                }
                if ($finMes->gt($finPeriodo)) {
                    $finMes = $finPeriodo->copy();
                }

                if ($inicioMes->lte($finMes)) {
                    $rangosFechas[] = ['inicio' => $inicioMes, 'fin' => $finMes];
                }
            }
        }

        $omitirPasadas = $request->boolean('omitir_pasadas');
        $hoy = Carbon::today()->format('Y-m-d');
        $recesosBase = PeriodoReceso::where('suspension_actividades', 1)->get();
        $intervalosReceso = $recesoService->obtenerIntervalosEnRango($inicioPeriodo, $finPeriodo, $recesosBase);

        DB::beginTransaction();
        try {
            Seccion::where('id_seccion', $seccion->id_seccion)->lockForUpdate()->first();

            if ($modo === 'periodo') {
                $yaTieneSesionesPeriodo = Sesion::where('id_seccion', $seccion->id_seccion)
                    ->whereBetween(DB::raw('DATE(fecha_sesion)'), [
                        $inicioPeriodo->toDateString(),
                        $finPeriodo->toDateString(),
                    ])
                    ->exists();

                if ($yaTieneSesionesPeriodo) {
                    DB::rollBack();
                    $msg = 'Esta sección ya posee sesiones generadas en el período académico actual. Utilice el modo "Meses Específicos" para completar meses sin programar.';
                    return $esAjax
                        ? response()->json(['success' => false, 'message' => $msg], 422)
                        : redirect()->back()->with('error', $msg);
                }
            }

            $todasLasSesiones = Sesion::withTrashed()
                ->where('id_seccion', $seccion->id_seccion)
                ->get();

            $sesionesActivas = $todasLasSesiones
                ->whereNull('deleted_at')
                ->map(fn($s) => Carbon::parse($s->fecha_sesion)->format('Y-m-d'))
                ->toArray();

            $sesionesEliminadasPorFecha = $todasLasSesiones
                ->whereNotNull('deleted_at')
                ->keyBy(fn($s) => Carbon::parse($s->fecha_sesion)->format('Y-m-d'));

            $fechasAGenerar = [];
            $fechasOmitidasPasadas = 0;
            $fechasOmitidasReceso = 0;
            $fechasOmitidasExistente = 0;

            foreach ($rangosFechas as $rango) {
                $cursor = $rango['inicio']->copy();
                $fin = $rango['fin'];

                while ($cursor->lte($fin)) {
                    if ($cursor->dayOfWeek === Carbon::WEDNESDAY) {
                        $fechaStr = $cursor->format('Y-m-d');

                        if ($omitirPasadas && $fechaStr < $hoy) {
                            $fechasOmitidasPasadas++;
                            $cursor->addDay();
                            continue;
                        }

                        if (in_array($fechaStr, $sesionesActivas, true)) {
                            $fechasOmitidasExistente++;
                            $cursor->addDay();
                            continue;
                        }

                        $caeEnReceso = collect($intervalosReceso)->contains(
                            fn(array $r) => $fechaStr >= $r['inicio'] && $fechaStr <= $r['fin']
                        );

                        if ($caeEnReceso) {
                            $fechasOmitidasReceso++;
                            $cursor->addDay();
                            continue;
                        }

                        $fechasAGenerar[] = $fechaStr;
                    }
                    $cursor->addDay();
                }
            }

            $fechasAGenerar = array_unique($fechasAGenerar);

            if (empty($fechasAGenerar)) {
                DB::rollBack();

                $detalles = [];
                if ($fechasOmitidasPasadas > 0) $detalles[] = "Anteriores a hoy: {$fechasOmitidasPasadas}";
                if ($fechasOmitidasReceso > 0) $detalles[] = "Recesos: {$fechasOmitidasReceso}";
                if ($fechasOmitidasExistente > 0) $detalles[] = "Ya existentes: {$fechasOmitidasExistente}";

                $strDetalles = !empty($detalles) ? ' (' . implode(', ', $detalles) . ')' : '';
                $msg = "No se encontraron fechas de miércoles disponibles para programar.{$strDetalles}.";

                return $esAjax
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : redirect()->back()->with('error', $msg);
            }

            $registros = [];
            $observacion = $request->observacion_generacion ?: 'sin observación';
            $now = now();
            $totalRestauradas = 0;

            foreach ($fechasAGenerar as $fechaStr) {
                if ($sesionesEliminadasPorFecha->has($fechaStr)) {
                    $sesionPrevia = $sesionesEliminadasPorFecha->get($fechaStr);
                    $sesionPrevia->restore();
                    $sesionPrevia->update([
                        'id_profesor'        => null,
                        'observacion_sesion' => $observacion,
                    ]);
                    $totalRestauradas++;
                } else {
                    $registros[] = [
                        'id_seccion'         => $seccion->id_seccion,
                        'id_profesor'        => null,
                        'fecha_sesion'       => $fechaStr,
                        'observacion_sesion' => $observacion,
                        'created_at'         => $now,
                        'updated_at'         => $now,
                    ];
                }
            }

            if (!empty($registros)) {
                Sesion::insert($registros);
            }

            DB::commit();

            $totalCreadas = count($registros) + $totalRestauradas;
            $mensajeExito = "¡Éxito! Se programaron automáticamente {$totalCreadas} sesión(es) académica(s).";

            $omitidasInfo = [];
            if ($fechasOmitidasPasadas > 0) $omitidasInfo[] = "{$fechasOmitidasPasadas} por ser pasadas";
            if ($fechasOmitidasReceso > 0) $omitidasInfo[] = "{$fechasOmitidasReceso} por receso";
            if ($fechasOmitidasExistente > 0) $omitidasInfo[] = "{$fechasOmitidasExistente} por estar registradas";

            if (!empty($omitidasInfo)) {
                $mensajeExito .= " (Se omitieron " . implode(', ', $omitidasInfo) . ").";
            }

            if ($esAjax) {
                return response()->json([
                    'success' => true,
                    'message' => $mensajeExito,
                    'total_creadas' => $totalCreadas
                ], 200);
            }

            return redirect()->back()->with('success', $mensajeExito);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            $mysqlCode = $e->errorInfo[1] ?? null;
            $msg = ($mysqlCode === 1062)
                ? 'Se detectaron sesiones duplicadas durante el proceso concurrente. Ningún registro fue duplicado.'
                : 'Error de integridad en base de datos durante la generación masiva: ' . ($e->errorInfo[2] ?? $e->getMessage());

            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            $msg = 'Error durante la generación masiva de sesiones: ' . $e->getMessage();
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : redirect()->back()->with('error', $msg);
        }
    }

    public function update(StoreSesionRequest $request, $sesion)
    {
        $sesionItem = Sesion::with('seccion')->findOrFail($sesion);
        $esAjax = $request->expectsJson() || $request->ajax() || $request->wantsJson();

        if (!$sesionItem->seccion->estaActiva()) {
            $msg = 'No se puede modificar esta sesión porque su sección académica está inactiva.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        Gate::authorize('update', $sesionItem);

        if ($sesionItem->tieneAsistenciaRegistrada() && $request->fecha_sesion !== $sesionItem->fecha_sesion->toDateString()) {
            $msg = 'No se puede modificar la fecha de esta sesión porque ya cuenta con registros de asistencia de estudiantes.';
            return $esAjax
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        try {
            $datosValidados = $request->validated();
            $datosValidados['id_seccion'] = $sesionItem->id_seccion;

            if ($sesionItem->tieneAsistenciaRegistrada()) {
                $datosValidados['fecha_sesion'] = $sesionItem->fecha_sesion;
            }

            $sesionItem->update($datosValidados);

            if ($esAjax) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sesión de clase actualizada exitosamente.'
                ]);
            }

            return redirect()->back()->with('success', 'Sesión de clase actualizada exitosamente.');
        } catch (\Exception $e) {
            if ($esAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar la sesión: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()->with('error', 'Error al actualizar la sesión: ' . $e->getMessage());
        }
    }

    public function actualizarObservacion(Request $request, Sesion $sesion)
    {
        $sesion->loadMissing('seccion');

        Gate::authorize('registrarClase', $sesion);

        $datosValidados = $request->validate([
            'observacion_sesion' => 'nullable|string|max:500',
        ], [
            'observacion_sesion.max' => 'La observación o tema no puede exceder los 500 caracteres.',
        ]);

        try {
            $sesion->update([
                'observacion_sesion' => $datosValidados['observacion_sesion'] ?? null,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tema / observación de la sesión actualizado correctamente.',
                ]);
            }

            return redirect()->back()->with('success', 'Tema / observación de la sesión actualizado correctamente.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar la observación: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Error al actualizar la observación: ' . $e->getMessage());
        }
    }

    public function show(Sesion $sesion, AsistenciaSesionDataTable $dataTable)
    {
        Gate::authorize('view', $sesion);

        $sesion->load([
            'seccion.periodoAcademico.cohortesIniciadas',
            'seccion.pnfs',
            'seccion.profesores',
            'profesor.user',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profesorFiltro = ($user && $user->isProfesor()) ? $user->profesor : null;
        $idsPnfPermitidos = $sesion->seccion->pnfIdsPermitidosParaProfesor($profesorFiltro);

        $asistenciasRegistradas = Asistencia::where('id_sesiones', $sesion->id_sesiones)
            ->get()
            ->mapWithKeys(function ($asistencia) {
                $estado = $asistencia->estado_asistencia;
                $valorEstado = $estado instanceof \App\Enums\EstadoAsistencia ? $estado->value : strtolower($estado ?? 'presente');

                return [$asistencia->id_inscripcion_seccion => $valorEstado];
            })
            ->toArray();

        $puedeEditar = Gate::allows('registrarClase', $sesion);

        $dataTable->withSesionData(
            $sesion->id_sesiones,
            $sesion->id_seccion,
            $idsPnfPermitidos,
            $asistenciasRegistradas,
            $puedeEditar,
            $profesorFiltro
        );

        if (request()->ajax() || request()->wantsJson()) {
            return $dataTable->ajax();
        }

        $inscripciones = InscripcionSeccion::with([
                'persona.cohorte',
                'persona.titulacionPersona.titulacion',
                'persona.titulacionPersona.tituloPnf',
            ])
            ->where('id_seccion', $sesion->id_seccion)
            ->where('estatus_inscripcion', 'Activo')
            ->paraProfesor($profesorFiltro, $idsPnfPermitidos)
            ->get()
            ->sortBy(function ($inscripcion) {
                return $inscripcion->persona->nombre_completo ?? $inscripcion->persona->cedula_personas;
            });

        $totalInscritos = $inscripciones->count();

        return view('sesiones.show', compact('sesion', 'inscripciones', 'asistenciasRegistradas', 'totalInscritos', 'puedeEditar', 'dataTable'));
    }

    public function destroy(Sesion $sesion)
    {
        Gate::authorize('delete', $sesion);

        if ($sesion->tieneAsistenciaRegistrada()) {
            return redirect()->back()->with('error', 'No se puede eliminar esta sesión porque ya tiene asistencias registradas.');
        }

        $sesion->delete();

        return redirect()->back()
            ->with('success', 'Sesión eliminada correctamente del calendario.');
    }
}