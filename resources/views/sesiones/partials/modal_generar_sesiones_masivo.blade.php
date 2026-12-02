@php
    $periodoMasivo = $seccion->periodoAcademico;
    $mesesPeriodoMasivo = [];
    $yaTieneSesionesEnPeriodo = false;

    if ($periodoMasivo && $periodoMasivo->fecha_inicio && $periodoMasivo->fecha_fin) {
        $inicioPeriodo = \Carbon\Carbon::parse($periodoMasivo->fecha_inicio)->startOfDay();
        $finPeriodo = \Carbon\Carbon::parse($periodoMasivo->fecha_fin)->endOfDay();

        $fechasExistentesSeccion = \App\Models\Sesion::where('id_seccion', $seccion->id_seccion)
            ->pluck('fecha_sesion')
            ->map(fn($f) => \Carbon\Carbon::parse($f)->format('Y-m-d'))
            ->unique()
            ->toArray();

        $yaTieneSesionesEnPeriodo = collect($fechasExistentesSeccion)->contains(function ($fechaStr) use ($inicioPeriodo, $finPeriodo) {
            return $fechaStr >= $inicioPeriodo->toDateString() && $fechaStr <= $finPeriodo->toDateString();
        });

        $recesosActivos = isset($periodosRecesos)
            ? collect($periodosRecesos)
            : \App\Models\PeriodoReceso::where('suspension_actividades', 1)->get();

        $inicioMeses = $inicioPeriodo->copy()->startOfMonth();
        $finMeses = $finPeriodo->copy()->startOfMonth();

        foreach (\Carbon\CarbonPeriod::create($inicioMeses, '1 month', $finMeses) as $mesIter) {
            $inicioMesEval = $mesIter->copy()->startOfMonth()->startOfDay();
            $finMesEval = $mesIter->copy()->endOfMonth()->endOfDay();

            if ($inicioMesEval->lt($inicioPeriodo)) {
                $inicioMesEval = $inicioPeriodo->copy();
            }
            if ($finMesEval->gt($finPeriodo)) {
                $finMesEval = $finPeriodo->copy();
            }

            $totalMiercolesHabiles = 0;
            $miercolesProgramados = 0;
            $cursor = $inicioMesEval->copy();

            while ($cursor->lte($finMesEval)) {
                if ($cursor->dayOfWeek === \Carbon\Carbon::WEDNESDAY) {
                    $fechaStr = $cursor->toDateString();

                    $caeEnReceso = $recesosActivos->contains(function ($receso) use ($fechaStr) {
                        $inicioR = \Carbon\Carbon::parse($receso->fecha_inicio_periodo_receso)->toDateString();
                        $finR = \Carbon\Carbon::parse($receso->fecha_fin_periodo_receso)->toDateString();
                        return $fechaStr >= $inicioR && $fechaStr <= $finR;
                    });

                    if (!$caeEnReceso) {
                        $totalMiercolesHabiles++;
                        if (in_array($fechaStr, $fechasExistentesSeccion, true)) {
                            $miercolesProgramados++;
                        }
                    }
                }
                $cursor->addDay();
            }

            $yaProgramadoCompleto = ($totalMiercolesHabiles > 0 && $miercolesProgramados >= $totalMiercolesHabiles);
            $parcialmenteProgramado = ($miercolesProgramados > 0 && $miercolesProgramados < $totalMiercolesHabiles);
            $sinDiasHabiles = ($totalMiercolesHabiles === 0);

            $mesesPeriodoMasivo[] = [
                'valor'                  => $mesIter->format('Y-m'),
                'etiqueta'               => ucfirst($mesIter->copy()->locale('es')->translatedFormat('F Y')),
                'total_habiles'          => $totalMiercolesHabiles,
                'programados'            => $miercolesProgramados,
                'ya_programado'          => $yaProgramadoCompleto,
                'parcialmente_programado'=> $parcialmenteProgramado,
                'sin_dias_habiles'       => $sinDiasHabiles,
            ];
        }
    }

    $todosLosMesesProgramados = !empty($mesesPeriodoMasivo)
        && collect($mesesPeriodoMasivo)->every(fn($m) => $m['ya_programado'] || $m['sin_dias_habiles']);

    $rutaStoreMasivo = match (true) {
        \Illuminate\Support\Facades\Route::has('sesiones.store_masivo') => route('sesiones.store_masivo'),
        \Illuminate\Support\Facades\Route::has('sesiones.storeMasivo') => route('sesiones.storeMasivo'),
        \Illuminate\Support\Facades\Route::has('sesiones.store-masivo') => route('sesiones.store-masivo'),
        default => url('/sesiones/store-masivo'),
    };
@endphp

<!-- ========================================== -->
<!-- MODAL: GENERACIÓN MASIVA DE SESIONES       -->
<!-- ========================================== -->
<div class="modal fade" id="modalGenerarMasivo" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalGenerarMasivoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-white border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="modalGenerarMasivoLabel">
                    <i class="bi bi-magic text-primary me-2"></i>Generación Masiva de Sesiones
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formGenerarMasivo" action="{{ $rutaStoreMasivo }}" method="POST">
                @csrf
                <input type="hidden" name="id_seccion" value="{{ $seccion->id_seccion }}">

                <div class="modal-body bg-white p-4">

                    <!-- Tarjeta informativa de la Sección y Período -->
                    <div class="mb-4 p-3 bg-light border border-secondary-subtle rounded-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center">
                            <div class="fs-3 text-primary me-3">
                                <i class="bi bi-easel2-fill"></i>
                            </div>
                            <div>
                                <span class="d-block text-muted small fw-bold text-uppercase">Sección Académica</span>
                                <span class="fs-6 fw-bold text-dark">
                                    {{ $seccion->nombre_seccion }}
                                    @if($seccion->pnfs->isNotEmpty())
                                        <span class="text-muted fw-normal">— {{ $seccion->pnfs->pluck('nombre_pnf')->implode(' / ') }}</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                        @if($periodoMasivo)
                            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle px-3 py-2">
                                <i class="bi bi-calendar-range me-1"></i>
                                Período {{ $periodoMasivo->nombre_periodo ?? (\Carbon\Carbon::parse($periodoMasivo->fecha_inicio)->format('Y') . ' - ' . \Carbon\Carbon::parse($periodoMasivo->fecha_fin)->format('Y')) }}
                            </span>
                        @endif
                    </div>

                    <!-- 1. Alcance de Generación -->
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase d-block">
                            1. Alcance de Generación <span class="text-danger">*</span>
                        </label>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <div class="border border-secondary-subtle rounded-3 p-3 h-100 bg-light {{ $yaTieneSesionesEnPeriodo ? 'opacity-75' : '' }}" id="cardModoPeriodo">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input"
                                               type="radio"
                                               name="modo_generacion"
                                               id="modoPeriodo"
                                               value="periodo"
                                               {{ !$yaTieneSesionesEnPeriodo ? 'checked' : 'disabled' }}>
                                        <label class="form-check-label fw-bold text-dark d-block" for="modoPeriodo">
                                            Período Académico Completo
                                            <span id="badgeModoPeriodo" class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle ms-1 {{ $yaTieneSesionesEnPeriodo ? '' : 'd-none' }}" style="font-size: 0.68rem;">
                                                Ya iniciado
                                            </span>
                                            <span class="d-block text-muted fw-normal small mt-1">
                                                Genera todos los miércoles hábiles del lapso lectivo (disponible solo si la sección aún no posee clases en el período).
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="border border-secondary-subtle rounded-3 p-3 h-100 bg-light" id="cardModoMeses">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input"
                                               type="radio"
                                               name="modo_generacion"
                                               id="modoMeses"
                                               value="meses"
                                               {{ $yaTieneSesionesEnPeriodo ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark d-block" for="modoMeses">
                                            Meses Específicos
                                            <span class="d-block text-muted fw-normal small mt-1">
                                                Permite seleccionar uno o varios meses puntuales para programar o completar fechas faltantes.
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Selección de Meses -->
                    <div id="panelModoMeses" class="mb-3 {{ $yaTieneSesionesEnPeriodo ? '' : 'd-none' }}">
                        <div class="border border-secondary-subtle rounded-3 p-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-0">
                                    2. Seleccione los Meses a Programar <span class="text-danger">*</span>
                                </label>
                                <span class="text-muted small">
                                    <i class="bi bi-check2-square text-success me-1"></i>Los meses ya programados aparecen marcados y bloqueados.
                                </span>
                            </div>

                            @if($todosLosMesesProgramados)
                                <div class="alert alert-success border-0 shadow-sm small mb-2 py-2">
                                    <i class="bi bi-check-circle-fill me-1"></i>
                                    Esta sección ya cuenta con todas las sesiones programadas para los meses del período académico.
                                </div>
                            @endif

                            @if(!empty($mesesPeriodoMasivo))
                                <div class="row g-2">
                                    @foreach($mesesPeriodoMasivo as $idx => $mesItem)
                                        @php
                                            $bloqueado = $mesItem['ya_programado'] || $mesItem['sin_dias_habiles'];
                                            $cardClases = $mesItem['ya_programado']
                                                ? 'bg-success-subtle bg-opacity-25 border-success-subtle'
                                                : ($mesItem['sin_dias_habiles'] ? 'bg-white border-secondary-subtle opacity-75' : 'bg-white border-secondary-subtle shadow-sm');
                                        @endphp
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label for="mes_masivo_{{ $idx }}"
                                                   data-mes-card="{{ $mesItem['valor'] }}"
                                                   class="d-flex align-items-center justify-content-between gap-2 border rounded-3 px-3 py-2 h-100 mb-0 {{ $cardClases }}"
                                                   style="cursor: {{ $bloqueado ? 'not-allowed' : 'pointer' }};">
                                                <span class="form-check mb-0 d-flex align-items-center gap-2">
                                                    <input class="form-check-input mt-0 checkbox-mes-masivo"
                                                           type="checkbox"
                                                           name="meses[]"
                                                           value="{{ $mesItem['valor'] }}"
                                                           id="mes_masivo_{{ $idx }}"
                                                           data-total-habiles="{{ $mesItem['total_habiles'] }}"
                                                           @checked($mesItem['ya_programado'])
                                                           @disabled($bloqueado)>
                                                    <span class="small fw-semibold {{ $bloqueado ? 'text-muted' : 'text-dark' }}">
                                                        {{ $mesItem['etiqueta'] }}
                                                    </span>
                                                </span>

                                                <span data-mes-badge="{{ $mesItem['valor'] }}" class="flex-shrink-0">
                                                    @if($mesItem['ya_programado'])
                                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.68rem;" title="Ya existen sesiones registradas para este mes">
                                                            <i class="bi bi-check-circle-fill me-1"></i>Programado
                                                        </span>
                                                    @elseif($mesItem['parcialmente_programado'])
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;" title="{{ $mesItem['programados'] }} de {{ $mesItem['total_habiles'] }} miércoles ya programados">
                                                            Parcial {{ $mesItem['programados'] }}/{{ $mesItem['total_habiles'] }}
                                                        </span>
                                                    @elseif($mesItem['sin_dias_habiles'])
                                                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.68rem;">
                                                            Sin hábiles
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">
                                                            {{ $mesItem['total_habiles'] }} {{ $mesItem['total_habiles'] === 1 ? 'clase' : 'clases' }}
                                                        </span>
                                                    @endif
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-danger small fw-semibold">
                                    <i class="bi bi-exclamation-circle me-1"></i>La sección no tiene un período académico con fechas válidas.
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- 3. Opciones de Filtrado -->
                    <div class="border border-secondary-subtle rounded-3 p-3 bg-light mb-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="omitir_pasadas" name="omitir_pasadas" value="1" checked>
                            <label class="form-check-label fw-bold small text-dark" for="omitir_pasadas">
                                Omitir fechas anteriores a hoy
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            Se programarán únicamente los días miércoles hábiles vigentes, omitiendo feriados, recesos y fechas ya registradas.
                        </small>
                    </div>

                    <!-- 4. Observación / Tema Inicial -->
                    <div class="mb-0">
                        <label for="observacion_generacion" class="form-label fw-bold small text-muted text-uppercase">
                            Observación / Tema Inicial <span class="text-muted fw-normal text-lowercase">(opcional)</span>
                        </label>
                        <textarea name="observacion_generacion"
                                  id="observacion_generacion"
                                  rows="2"
                                  maxlength="500"
                                  class="form-control bg-light border-secondary-subtle shadow-sm"
                                  placeholder="Ej: Clase regular del período académico..."></textarea>
                    </div>

                </div>

                <div class="modal-footer bg-white border-top py-3">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button type="submit" id="btnEjecutarMasivo" class="btn btn-primary fw-bold px-4 shadow-sm" @disabled($todosLosMesesProgramados)>
                        <i class="bi bi-magic me-1"></i> Generar Sesiones
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
