@php
    $periodoMasivo = $seccion->periodoAcademico;
    $mesesPeriodoMasivo = [];
    $yaTieneSesionesEnPeriodo = false;
    $hoyStr = \Carbon\Carbon::today()->toDateString();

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

        $recesoService = app(\App\Services\RecesoService::class);
        $recesosBase = \App\Models\PeriodoReceso::where('suspension_actividades', 1)->get();
        $intervalosReceso = collect($recesoService->obtenerIntervalosEnRango($inicioPeriodo, $finPeriodo, $recesosBase));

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

            $miercolesDetalle = [];
            $totalMiercolesHabiles = 0;
            $miercolesProgramados = 0;
            $miercolesDisponiblesHoy = 0;
            $miercolesEnReceso = 0;
            $miercolesPasadosOmitidos = 0;

            $cursor = $inicioMesEval->copy();

            while ($cursor->lte($finMesEval)) {
                if ($cursor->dayOfWeek === \Carbon\Carbon::WEDNESDAY) {
                    $fechaStr = $cursor->toDateString();
                    $esPasada = $fechaStr < $hoyStr;

                    $recesoMatch = $intervalosReceso->first(
                        fn(array $r) => $fechaStr >= $r['inicio'] && $fechaStr <= $r['fin']
                    );

                    $enReceso = $recesoMatch !== null;
                    $yaProgramada = in_array($fechaStr, $fechasExistentesSeccion, true);

                    if ($enReceso) {
                        $miercolesEnReceso++;
                    } else {
                        $totalMiercolesHabiles++;
                        if ($yaProgramada) {
                            $miercolesProgramados++;
                        } elseif ($esPasada) {
                            $miercolesPasadosOmitidos++;
                        } else {
                            $miercolesDisponiblesHoy++;
                        }
                    }

                    $miercolesDetalle[] = [
                        'fecha'         => $fechaStr,
                        'es_pasada'     => $esPasada,
                        'en_receso'     => $enReceso,
                        'ya_programada' => $yaProgramada,
                    ];
                }
                $cursor->addDay();
            }

            $yaProgramadoCompleto = ($totalMiercolesHabiles > 0 && $miercolesProgramados >= $totalMiercolesHabiles);
            $parcialmenteProgramado = ($miercolesProgramados > 0 && $miercolesDisponiblesHoy > 0);
            $sinDisponiblesInicial = ($miercolesDisponiblesHoy === 0);

            $mesesPeriodoMasivo[] = [
                'valor'                   => $mesIter->format('Y-m'),
                'etiqueta'                => ucfirst($mesIter->copy()->locale('es')->translatedFormat('F Y')),
                'miercoles'               => $miercolesDetalle,
                'total_habiles'           => $totalMiercolesHabiles,
                'disponibles_inicial'     => $miercolesDisponiblesHoy,
                'programados'             => $miercolesProgramados,
                'en_receso'               => $miercolesEnReceso,
                'pasados_omitidos'        => $miercolesPasadosOmitidos,
                'ya_programado'           => $yaProgramadoCompleto,
                'parcialmente_programado' => $parcialmenteProgramado,
                'sin_disponibles_inicial' => $sinDisponiblesInicial,
            ];
        }
    }

    $todosLosMesesSinDisponibles = !empty($mesesPeriodoMasivo)
        && collect($mesesPeriodoMasivo)->every(fn($m) => $m['sin_disponibles_inicial']);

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
                                    <i class="bi bi-info-circle text-primary me-1"></i>Descuenta automáticamente recesos, feriados y sesiones ya creadas.
                                </span>
                            </div>

                            <div id="alertaTodosProgramados" class="alert alert-success border-0 shadow-sm small mb-2 py-2 {{ $todosLosMesesSinDisponibles ? '' : 'd-none' }}">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                No hay miércoles pendientes por programar con los filtros actuales.
                            </div>

                            @if(!empty($mesesPeriodoMasivo))
                                <div class="row g-2">
                                    @foreach($mesesPeriodoMasivo as $idx => $mesItem)
                                        @php
                                            $bloqueado = $mesItem['ya_programado'] || $mesItem['sin_disponibles_inicial'];
                                            $cardClases = $mesItem['ya_programado']
                                                ? 'bg-success-subtle bg-opacity-25 border-success-subtle'
                                                : ($mesItem['sin_disponibles_inicial'] ? 'bg-white border-secondary-subtle opacity-75' : 'bg-white border-secondary-subtle shadow-sm');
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
                                                           data-disponibles="{{ $mesItem['disponibles_inicial'] }}"
                                                           data-miercoles='@json($mesItem["miercoles"])'
                                                           @checked($mesItem['ya_programado'])
                                                           @disabled($bloqueado)>
                                                    <span class="small fw-semibold {{ $bloqueado ? 'text-muted' : 'text-dark' }}">
                                                        {{ $mesItem['etiqueta'] }}
                                                    </span>
                                                </span>

                                                <span data-mes-badge="{{ $mesItem['valor'] }}" class="flex-shrink-0">
                                                    @if($mesItem['ya_programado'])
                                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.68rem;">
                                                            <i class="bi bi-check-circle-fill me-1"></i>Programado
                                                        </span>
                                                    @elseif($mesItem['parcialmente_programado'])
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">
                                                            {{ $mesItem['disponibles_inicial'] }} disp. ({{ $mesItem['programados'] }} prog.)
                                                        </span>
                                                    @elseif($mesItem['disponibles_inicial'] > 0)
                                                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size: 0.68rem;">
                                                            {{ $mesItem['disponibles_inicial'] }} {{ $mesItem['disponibles_inicial'] === 1 ? 'clase' : 'clases' }}
                                                        </span>
                                                    @elseif($mesItem['pasados_omitidos'] > 0)
                                                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.68rem;">
                                                            Pasado
                                                        </span>
                                                    @elseif($mesItem['en_receso'] > 0)
                                                        <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle" style="font-size: 0.68rem;">
                                                            En receso
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.68rem;">
                                                            Sin hábiles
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

                    <!-- Resumen dinámico de días disponibles / omitidos -->
                    <div id="resumenGeneracionMasiva" class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-3 border border-primary-subtle bg-primary-subtle bg-opacity-10 small">
                        <span class="fw-bold text-dark">
                            <i class="bi bi-calendar-check text-primary me-1"></i>
                            Sesiones a programar: <span id="contadorSesionesProgramar" class="text-primary fs-6">0</span>
                        </span>
                        <div class="d-flex flex-wrap gap-2 text-muted" style="font-size: 0.76rem;">
                            <span id="badgeResumenRecesos" class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle d-none">0 en receso</span>
                            <span id="badgeResumenProgramadas" class="badge bg-success-subtle text-success-emphasis border border-success-subtle d-none">0 ya creadas</span>
                            <span id="badgeResumenPasadas" class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle d-none">0 pasadas</span>
                        </div>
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
                    <button type="submit" id="btnEjecutarMasivo" class="btn btn-primary fw-bold px-4 shadow-sm" @disabled($todosLosMesesSinDisponibles)>
                        <i class="bi bi-magic me-1"></i> Generar Sesiones
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.recalcularModalGenerarMasivo = function() {
        const omitirPasadas = document.getElementById('omitir_pasadas')?.checked ?? true;
        const modoSeleccionado = document.querySelector('input[name="modo_generacion"]:checked')?.value || 'periodo';
        const checkboxes = Array.from(document.querySelectorAll('.checkbox-mes-masivo'));

        let totalDisponiblesSeleccionados = 0;
        let totalRecesosSeleccionados = 0;
        let totalProgramadasSeleccionadas = 0;
        let totalPasadasSeleccionadas = 0;
        let algunMesDisponible = false;

        checkboxes.forEach(chk => {
            let miercoles = [];
            try {
                miercoles = JSON.parse(chk.dataset.miercoles || '[]');
            } catch (e) {
                miercoles = [];
            }

            let disponibles = 0;
            let programados = 0;
            let enReceso = 0;
            let pasadosOmitidos = 0;

            miercoles.forEach(m => {
                if (m.en_receso) {
                    enReceso++;
                } else if (m.ya_programada) {
                    programados++;
                } else if (omitirPasadas && m.es_pasada) {
                    pasadosOmitidos++;
                } else {
                    disponibles++;
                }
            });

            const totalHabiles = miercoles.length - enReceso;
            const yaProgramadoCompleto = totalHabiles > 0 && programados >= totalHabiles;
            const parcialmenteProgramado = programados > 0 && disponibles > 0;
            const bloquear = yaProgramadoCompleto || disponibles === 0;

            if (!bloquear) {
                algunMesDisponible = true;
            }

            chk.dataset.disponibles = String(disponibles);
            chk.disabled = bloquear;

            if (yaProgramadoCompleto) {
                chk.checked = true;
            } else if (disponibles === 0) {
                chk.checked = false;
            }

            const card = document.querySelector(`[data-mes-card="${chk.value}"]`);
            if (card) {
                card.classList.remove(
                    'bg-success-subtle', 'bg-opacity-25', 'border-success-subtle',
                    'bg-white', 'border-secondary-subtle', 'opacity-75', 'shadow-sm'
                );

                if (yaProgramadoCompleto) {
                    card.classList.add('bg-success-subtle', 'bg-opacity-25', 'border-success-subtle');
                } else if (disponibles === 0) {
                    card.classList.add('bg-white', 'border-secondary-subtle', 'opacity-75');
                } else {
                    card.classList.add('bg-white', 'border-secondary-subtle', 'shadow-sm');
                }

                card.style.cursor = bloquear ? 'not-allowed' : 'pointer';

                const textoMes = card.querySelector('span.small.fw-semibold');
                if (textoMes) {
                    textoMes.classList.toggle('text-muted', bloquear);
                    textoMes.classList.toggle('text-dark', !bloquear);
                }
            }

            const badge = document.querySelector(`[data-mes-badge="${chk.value}"]`);
            if (badge) {
                if (yaProgramadoCompleto) {
                    badge.innerHTML = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.68rem;"><i class="bi bi-check-circle-fill me-1"></i>Programado</span>';
                } else if (parcialmenteProgramado) {
                    badge.innerHTML = `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">${disponibles} disp. (${programados} prog.)</span>`;
                } else if (disponibles > 0) {
                    badge.innerHTML = `<span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size: 0.68rem;">${disponibles} ${disponibles === 1 ? 'clase' : 'clases'}</span>`;
                } else if (pasadosOmitidos > 0) {
                    badge.innerHTML = '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.68rem;">Pasado</span>';
                } else if (enReceso > 0) {
                    badge.innerHTML = '<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle" style="font-size: 0.68rem;">En receso</span>';
                } else {
                    badge.innerHTML = '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.68rem;">Sin hábiles</span>';
                }
            }

            const incluidoEnCalculo = (modoSeleccionado === 'periodo') || (!chk.disabled && chk.checked);
            if (incluidoEnCalculo) {
                totalDisponiblesSeleccionados += disponibles;
                totalRecesosSeleccionados += enReceso;
                totalProgramadasSeleccionadas += programados;
                totalPasadasSeleccionadas += pasadosOmitidos;
            }
        });

        const alertaTodos = document.getElementById('alertaTodosProgramados');
        if (alertaTodos) {
            alertaTodos.classList.toggle('d-none', algunMesDisponible);
        }

        const contadorEl = document.getElementById('contadorSesionesProgramar');
        if (contadorEl) {
            contadorEl.textContent = String(totalDisponiblesSeleccionados);
        }

        const badgeRecesos = document.getElementById('badgeResumenRecesos');
        if (badgeRecesos) {
            badgeRecesos.textContent = `${totalRecesosSeleccionados} en receso`;
            badgeRecesos.classList.toggle('d-none', totalRecesosSeleccionados === 0);
        }

        const badgeProg = document.getElementById('badgeResumenProgramadas');
        if (badgeProg) {
            badgeProg.textContent = `${totalProgramadasSeleccionadas} ya creadas`;
            badgeProg.classList.toggle('d-none', totalProgramadasSeleccionadas === 0);
        }

        const badgePasadas = document.getElementById('badgeResumenPasadas');
        if (badgePasadas) {
            badgePasadas.textContent = `${totalPasadasSeleccionadas} pasadas`;
            badgePasadas.classList.toggle('d-none', totalPasadasSeleccionadas === 0);
        }

        const btnEjecutar = document.getElementById('btnEjecutarMasivo');
        if (btnEjecutar) {
            btnEjecutar.disabled = (totalDisponiblesSeleccionados === 0);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('omitir_pasadas')?.addEventListener('change', window.recalcularModalGenerarMasivo);
        document.querySelectorAll('input[name="modo_generacion"]').forEach(r => {
            r.addEventListener('change', window.recalcularModalGenerarMasivo);
        });
        document.querySelectorAll('.checkbox-mes-masivo').forEach(chk => {
            chk.addEventListener('change', window.recalcularModalGenerarMasivo);
        });

        window.recalcularModalGenerarMasivo();
    });
</script>