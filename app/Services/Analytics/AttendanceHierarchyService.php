<?php

namespace App\Services\Analytics;

use App\Models\Pnf;
use App\Models\InscripcionSeccion;
use App\Models\PeriodoAcademico;
use App\Models\PeriodoReceso;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AttendanceHierarchyService
{
    public function obtenerJerarquiaPnfEmpresas(Request $request): array
    {
        // 1. Obtener PNF activos o filtrados
        $pnfsQuery = Pnf::query()->orderBy('nombre_pnf');
        if ($request->filled('pnf')) {
            $pnfsQuery->where('id_pnf', $request->pnf);
        }
        $pnfs = $pnfsQuery->get();

        // 2. Obtener el período objetivo (el solicitado o el activo más reciente)
        $periodoObjetivo = $this->resolverPeriodoObjetivo($request);
        $calendarioBase = $this->calcularMiercolesHabilesPorMes($periodoObjetivo);

        $estructuraFinal = [];

        foreach ($pnfs as $pnf) {
            $inscripcionesQuery = InscripcionSeccion::with([
                'persona.empresaPersona.empresa',
                'seccion.periodoAcademico',
                'seccion.sesiones',
                'asistencias.sesion',
            ])
                ->where('estatus_inscripcion', 'Activo')
                ->whereHas('seccion.pnfs', function ($q) use ($pnf) {
                    $q->where('pnfs.id_pnf', $pnf->id_pnf);
                })
                // En secciones compartidas (Multi-PNF), asigna cada estudiante a su propio PNF
                ->where(function ($q) use ($pnf) {
                    $q->whereHas('persona.titulacionPersonas', function ($sub) use ($pnf) {
                        $sub->where('id_pnf', $pnf->id_pnf);
                    })->orWhereDoesntHave('persona.titulacionPersonas');
                });

            if ($periodoObjetivo) {
                $inscripcionesQuery->whereHas('seccion', function ($q) use ($periodoObjetivo) {
                    $q->where('id_periodo', $periodoObjetivo->id_periodo);
                });
            } else {
                $inscripcionesQuery->whereHas('seccion.periodoAcademico', function ($q) {
                    $q->whereRaw('LOWER(estatus_periodo) = ?', ['activo']);
                });
            }

            if ($request->filled('cohorte')) {
                $inscripcionesQuery->whereHas('persona', function ($q) use ($request) {
                    $q->where('id_cohortes', $request->cohorte);
                });
            }
            if ($request->filled('seccion')) {
                $inscripcionesQuery->where('id_seccion', $request->seccion);
            }
            if ($request->filled('empresa')) {
                $inscripcionesQuery->whereHas('persona.empresaPersona', function ($q) use ($request) {
                    $q->where('id_empresa', $request->empresa);
                });
            }

            $inscripciones = $inscripcionesQuery->get();

            if ($inscripciones->isEmpty()) {
                continue;
            }

            // Copiar calendario base e incorporar fechas reales de sesiones creadas en estas secciones
            $calendarioPnf = $calendarioBase;

            foreach ($inscripciones as $ins) {
                $sesionesReales = collect();

                if ($ins->seccion && $ins->seccion->relationLoaded('sesiones')) {
                    $sesionesReales = $sesionesReales->merge($ins->seccion->sesiones);
                }

                foreach ($ins->asistencias as $asistencia) {
                    if ($asistencia->sesion) {
                        $sesionesReales->push($asistencia->sesion);
                    }
                }

                foreach ($sesionesReales as $sesion) {
                    if (!$sesion || !$sesion->fecha_sesion) {
                        continue;
                    }

                    $fechaSesion = Carbon::parse($sesion->fecha_sesion);
                    $mesKey = $fechaSesion->format('Y-m');
                    $fechaStr = $fechaSesion->format('Y-m-d');

                    if (!isset($calendarioPnf[$mesKey])) {
                        $calendarioPnf[$mesKey] = [
                            'nombre'       => mb_strtoupper($fechaSesion->copy()->locale('es')->translatedFormat('F Y')),
                            'fechas'       => [],
                            'total_clases' => 0,
                        ];
                    }

                    if (!in_array($fechaStr, $calendarioPnf[$mesKey]['fechas'], true)) {
                        $calendarioPnf[$mesKey]['fechas'][] = $fechaStr;
                        sort($calendarioPnf[$mesKey]['fechas']);
                        $calendarioPnf[$mesKey]['total_clases'] = count($calendarioPnf[$mesKey]['fechas']);
                    }
                }
            }

            ksort($calendarioPnf);

            $mesesPeriodo = [];
            foreach ($calendarioPnf as $mesKey => $data) {
                $mesesPeriodo[$mesKey] = $data['nombre'];
            }

            $empresasAgrupadas = [];
            $estudiantesTotalesPnf = 0;
            $acumuladoMesesPnf = array_fill_keys(array_keys($mesesPeriodo), 0);
            $uapMesesPnf = array_fill_keys(array_keys($mesesPeriodo), 0);

            // Agrupar por Empresa
            $porEmpresa = $inscripciones->groupBy(function ($inscripcion) {
                $empresaPersona = optional($inscripcion->persona)->empresaPersona;
                return $empresaPersona && $empresaPersona->empresa
                    ? $empresaPersona->empresa->nombre_empresa
                    : 'Sin Empresa Asignada';
            });

            foreach ($porEmpresa as $nombreEmpresa => $listaInscripciones) {
                $cantidadTrabajadores = $listaInscripciones->count();
                $estudiantesTotalesPnf += $cantidadTrabajadores;

                $asistenciasPorMesEmpresa = array_fill_keys(array_keys($mesesPeriodo), 0);
                $estudiantesDetalle = [];

                foreach ($listaInscripciones as $ins) {
                    $persona = $ins->persona;
                    $asistenciasEstudiante = array_fill_keys(array_keys($mesesPeriodo), 0);
                    $estatusPorDia = [];

                    foreach ($ins->asistencias as $asistencia) {
                        if ($asistencia->sesion && $asistencia->sesion->fecha_sesion) {
                            $fechaSesion = Carbon::parse($asistencia->sesion->fecha_sesion);
                            $mesKey = $fechaSesion->format('Y-m');
                            $fechaStr = $fechaSesion->format('Y-m-d');

                            $estado = $asistencia->estado_asistencia instanceof \BackedEnum
                                ? strtolower($asistencia->estado_asistencia->value)
                                : strtolower((string) $asistencia->estado_asistencia);

                            $estatusPorDia[$fechaStr] = $estado;

                            if (isset($calendarioPnf[$mesKey]) && in_array($estado, ['presente', 'tarde', 'justificada'], true)) {
                                $asistenciasEstudiante[$mesKey]++;
                                $asistenciasPorMesEmpresa[$mesKey]++;
                                $acumuladoMesesPnf[$mesKey]++;
                            }
                        }
                    }

                    $estudiantesDetalle[] = [
                        'cedula'            => $persona->cedula_personas ?? 'N/A',
                        'nombre'            => $persona->nombre_completo ?? trim(($persona->primer_nombre_personas ?? '') . ' ' . ($persona->primer_apellido_personas ?? '')),
                        'asistencias_meses' => $asistenciasEstudiante,
                        'estatus_diario'    => $estatusPorDia,
                        'metricas'          => $ins->metricas_semaforo,
                    ];
                }

                // Calcular Universo de Asistencias Posibles (UAP) para la Empresa en cada mes
                $porcentajeEmpresa = [];
                foreach ($mesesPeriodo as $mesKey => $mesNombre) {
                    $clasesDelMes = $calendarioPnf[$mesKey]['total_clases'] ?? 0;
                    $uapMes = $cantidadTrabajadores * $clasesDelMes;

                    $uapMesesPnf[$mesKey] += $uapMes;

                    $porcentajeEmpresa[$mesKey] = $uapMes > 0
                        ? round(($asistenciasPorMesEmpresa[$mesKey] / $uapMes) * 100, 2)
                        : null;
                }

                $empresasAgrupadas[] = [
                    'nombre_empresa'        => $nombreEmpresa,
                    'cantidad_trabajadores' => $cantidadTrabajadores,
                    'asistencias_meses'     => $asistenciasPorMesEmpresa,
                    'porcentaje_meses'      => $porcentajeEmpresa,
                    'estudiantes'           => $estudiantesDetalle,
                ];
            }

            // Porcentaje de Participación por Mes para el PNF
            $porcentajeParticipacionMeses = [];
            foreach ($mesesPeriodo as $mesKey => $mesNombre) {
                $totalAsistenciasMes = $acumuladoMesesPnf[$mesKey];
                $uapPnfMes = $uapMesesPnf[$mesKey];

                $porcentajeParticipacionMeses[$mesKey] = $uapPnfMes > 0
                    ? round(($totalAsistenciasMes / $uapPnfMes) * 100, 2)
                    : null;
            }

            $estructuraFinal[] = [
                'id_pnf'                         => $pnf->id_pnf,
                'nombre_pnf'                     => $pnf->nombre_pnf,
                'total_estudiantes'              => $estudiantesTotalesPnf,
                'meses_periodo'                  => $mesesPeriodo,
                'calendario_dias'                => $calendarioPnf,
                'empresas'                       => $empresasAgrupadas,
                'totales_meses_pnf'              => $acumuladoMesesPnf,
                'porcentaje_participacion_meses' => $porcentajeParticipacionMeses,
            ];
        }

        return $estructuraFinal;
    }

    private function resolverPeriodoObjetivo(Request $request): ?PeriodoAcademico
    {
        if ($request->filled('periodo')) {
            return PeriodoAcademico::find($request->periodo);
        }

        return PeriodoAcademico::whereRaw('LOWER(estatus_periodo) = ?', ['activo'])
            ->orderBy('fecha_inicio', 'desc')
            ->first()
            ?? PeriodoAcademico::orderBy('fecha_inicio', 'desc')->first();
    }

    private function calcularMiercolesHabilesPorMes(?PeriodoAcademico $periodo): array
    {
        if (!$periodo || !$periodo->fecha_inicio || !$periodo->fecha_fin) {
            return [];
        }

        $inicio = Carbon::parse($periodo->fecha_inicio)->startOfDay();
        $fin = Carbon::parse($periodo->fecha_fin)->endOfDay();

        $recesos = PeriodoReceso::where('suspension_actividades', 1)
            ->whereDate('fecha_inicio_periodo_receso', '<=', $fin->toDateString())
            ->whereDate('fecha_fin_periodo_receso', '>=', $inicio->toDateString())
            ->get();

        $miercolesPorMes = [];
        $periodoDias = CarbonPeriod::create($inicio, $fin);

        foreach ($periodoDias as $fecha) {
            if ($fecha->dayOfWeek === Carbon::WEDNESDAY) {
                $fechaStr = $fecha->format('Y-m-d');
                $mesKey = $fecha->format('Y-m');

                $esReceso = $recesos->contains(function ($r) use ($fechaStr) {
                    $inicioR = Carbon::parse($r->fecha_inicio_periodo_receso)->toDateString();
                    $finR = Carbon::parse($r->fecha_fin_periodo_receso)->toDateString();
                    return $fechaStr >= $inicioR && $fechaStr <= $finR;
                });

                if (!isset($miercolesPorMes[$mesKey])) {
                    $miercolesPorMes[$mesKey] = [
                        'nombre'       => mb_strtoupper($fecha->copy()->locale('es')->translatedFormat('F Y')),
                        'fechas'       => [],
                        'total_clases' => 0,
                    ];
                }

                if (!$esReceso) {
                    $miercolesPorMes[$mesKey]['fechas'][] = $fechaStr;
                    $miercolesPorMes[$mesKey]['total_clases'] = count($miercolesPorMes[$mesKey]['fechas']);
                }
            }
        }

        ksort($miercolesPorMes);
        return $miercolesPorMes;
    }
}