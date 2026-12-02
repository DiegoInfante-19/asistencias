@extends('layouts.admin')

@section('header')
<x-page-header title="Toma de Asistencia" />
@endsection

@section('styles')
<style>
    @media (max-width: 767.98px) {
        .content {
            margin: 10px !important;
            padding: 0 !important;
        }
    }

    /* Contenedor plegable para observación/tema */
    .observacion-wrapper {
        position: relative;
        max-height: 4.5rem;
        /* ~3 líneas visibles inicialmente */
        overflow: hidden;
        transition: max-height 0.35s ease;
    }

    .observacion-wrapper.expandido {
        max-height: 1000px;
    }

    /* Degradado + desenfoque sutil en la parte inferior cuando está colapsado */
    .observacion-fade {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 2.2rem;
        background: linear-gradient(to bottom, rgba(255, 255, 255, 0), rgba(255, 255, 255, 0.92) 70%, #ffffff 100%);
        backdrop-filter: blur(1.5px);
        -webkit-backdrop-filter: blur(1.5px);
        pointer-events: none;
        transition: opacity 0.25s ease;
    }

    .observacion-wrapper.expandido .observacion-fade {
        opacity: 0;
    }
</style>
@endsection

@section('content')
<div class="content pt-4" style="margin: 20px;">

    @php
    // Evalúa si al menos uno de los estudiantes visibles para este profesor ya posee asistencia registrada
    $idsVisibles = $inscripciones->pluck('id_inscripcion_seccion')->toArray();
    $tieneAsistencia = count(array_intersect($idsVisibles, array_keys($asistenciasRegistradas))) > 0;

    $pnfsTexto = $sesion->seccion->pnfs->isNotEmpty()
        ? $sesion->seccion->pnfs->pluck('nombre_pnf')->implode(' / ')
        : 'N/D';
    @endphp

    <!-- TARJETA SUPERIOR: INFORMACIÓN DE LA SESIÓN -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
            <div class="d-flex align-items-start align-items-sm-center">
                <i class="bi bi-easel2-fill me-2 text-primary fs-5 flex-shrink-0 mt-1 mt-sm-0"></i>
                <h4 class="card-title text-dark mb-0 fs-5 lh-sm" style="font-weight: 500;">
                    <span class="d-block d-sm-inline text-muted text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.4px;">Sección<span class="d-none d-sm-inline">: </span></span>
                    <strong class="text-dark">{{ $sesion->seccion->nombre_seccion }}</strong>
                </h4>
            </div>

            <a href="{{ route('clases.secciones.sesiones', $sesion->id_seccion) }}" class="btn btn-secondary btn-sm fw-semibold shadow-sm ms-sm-auto flex-shrink-0">
                <i class="bi bi-arrow-left-circle me-1"></i> Volver al Directorio
            </a>
        </div>

        <div class="card-body bg-white py-3 py-md-4">
            <!-- GRILLA DE METADATOS ACADÉMICOS -->
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <span class="text-muted d-block small fw-bold"><i class="bi bi-mortarboard-fill me-1"></i> PNF Asociado(s)</span>
                    <span class="fs-6 text-dark fw-semibold">{{ $pnfsTexto }}</span>
                </div>

                <div class="col-6 col-md-4">
                    <span class="text-muted d-block small fw-bold"><i class="bi bi-calendar-range me-1"></i> Período Académico</span>
                    <span class="fs-6 text-dark fw-semibold">
                        @if($sesion->seccion->periodoAcademico)
                        {{ \Carbon\Carbon::parse($sesion->seccion->periodoAcademico->fecha_inicio)->format('Y') }} - {{ \Carbon\Carbon::parse($sesion->seccion->periodoAcademico->fecha_fin)->format('Y') }}
                        @else
                        N/D
                        @endif
                    </span>
                </div>

                <div class="col-6 col-md-4">
                    <span class="text-muted d-block small fw-bold"><i class="bi bi-calendar-event-fill me-1"></i> Fecha de Sesión</span>
                    <span class="fs-6 text-dark fw-semibold">{{ \Carbon\Carbon::parse($sesion->fecha_sesion)->format('d/m/Y') }}</span>
                </div>
            </div>

            <hr class="my-3 text-muted" style="opacity: 0.15;">

            <!-- BLOQUE DE TEMA / OBSERVACIÓN DE LA CLASE -->
            <div class="p-2 p-sm-3 bg-light rounded border border-secondary-subtle">
                <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 mb-2">
                    <span class="text-muted small fw-bold d-flex align-items-center">
                        <i class="bi bi-journal-text text-primary me-1 flex-shrink-0"></i>
                        <span>Tema / Observación de la Sesión</span>
                    </span>

                    @can('registrarClase', $sesion)
                    <button type="button" class="btn btn-sm btn-primary fw-semibold shadow-sm flex-shrink-0" data-bs-toggle="modal" data-bs-target="#modalObservacion" title="Editar Tema u Observación">
                        <i class="bi bi-pencil-square me-1"></i> Editar Tema
                    </button>
                    @endcan
                </div>

                <div class="bg-white rounded p-2 p-sm-3 border border-light-subtle">
                    @if($sesion->observacion_sesion && strtolower(trim($sesion->observacion_sesion)) !== 'sin observación')
                    <div id="observacionWrapper" class="observacion-wrapper">
                        <p id="observacionTexto" class="text-dark mb-0 text-break small" style="line-height: 1.55; white-space: pre-line;">{{ $sesion->observacion_sesion }}</p>
                        <div id="observacionFade" class="observacion-fade d-none"></div>
                    </div>

                    <button type="button" id="btnToggleObservacion" class="btn btn-link btn-sm text-decoration-none fw-bold p-0 mt-2 d-none">
                        <i class="bi bi-chevron-down me-1"></i> Ver observación completa
                    </button>
                    @else
                    <p class="text-muted fst-italic mb-0 small">Sin tema registrado para esta sesión.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-footer bg-light py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                @if(!$tieneAsistencia)
                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;"><i class="bi bi-exclamation-octagon me-1"></i> Asistencia Pendiente</span>
                @elseif($puedeEditar)
                <span class="badge bg-success-subtle text-success-emphasis border border-success text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;"><i class="bi bi-check-circle-fill me-1"></i> Asistencia Registrada</span>
                @else
                <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;"><i class="bi bi-lock-fill me-1"></i> Registro Bloqueado (Sección Inactiva)</span>
                @endif
            </div>
        </div>
    </div>

    <!-- TARJETA INFERIOR: LISTA DE ESTUDIANTES Y ASISTENCIA -->
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between justify-content-md-start gap-2">
            <h4 class="card-title text-dark mb-0 fs-5" style="font-weight: 500;">
                Lista de Estudiantes
            </h4>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary text-uppercase fw-bold px-2 py-1 ms-md-2 flex-shrink-0" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                {{ $inscripciones->count() }} {{ $inscripciones->count() === 1 ? 'Inscrito' : 'Inscritos' }}
            </span>

            <div class="ms-auto d-none d-md-flex gap-2 controles-asistencia">
                @can('registrarClase', $sesion)
                @if($tieneAsistencia)
                <button type="button" class="btn btn-warning btn-editar-asistencia fw-bold text-dark shadow-sm">
                    <i class="bi bi-pencil-square me-1"></i> Actualizar Asistencia
                </button>
                <button type="button" class="btn btn-secondary btn-cancelar-edicion fw-bold shadow-sm d-none">
                    Cancelar
                </button>
                <button type="button" class="btn btn-success btn-procesar-asistencia fw-bold shadow-sm d-none">
                    <i class="bi bi-check-circle-fill me-1"></i> Confirmar Actualización
                </button>
                @else
                <button type="button" class="btn btn-primary btn-procesar-asistencia fw-bold shadow-sm">
                    <i class="bi bi-cloud-arrow-up-fill me-1"></i> Guardar Asistencia
                </button>
                @endif
                @endcan
            </div>
        </div>

        <div class="card-body bg-white p-3 p-md-4">
            <form id="formulario-asistencia">

                <!-- MODO COMPUTADORA -->
                <div class="table-responsive d-none d-md-block">
                    {!! $dataTable->html()->table(['class' => 'table table-striped table-hover align-middle w-100', 'style' => 'width:100%;']) !!}
                </div>

                <!-- MODO TELÉFONO -->
                <div class="d-block d-md-none">
                    @forelse($inscripciones as $inscripcion)
                    @php
                    $estadoRaw = $asistenciasRegistradas[$inscripcion->id_inscripcion_seccion] ?? 'ignorar';
                    $estadoNormalizado = $estadoRaw instanceof \App\Enums\EstadoAsistencia ? $estadoRaw->value : strtolower($estadoRaw);

                    $badgeClass = match($estadoNormalizado) {
                        'presente' => 'bg-success-subtle text-success-emphasis border border-success',
                        'ausente' => 'bg-danger-subtle text-danger-emphasis border border-danger',
                        'justificada', 'justificado' => 'bg-warning-subtle text-warning-emphasis border border-warning',
                        'tarde' => 'bg-info-subtle text-info-emphasis border border-info',
                        'ignorar' => 'bg-primary-subtle text-primary-emphasis border border-primary',
                        default => 'bg-secondary-subtle text-secondary-emphasis border border-secondary'
                    };
                    @endphp

                    <div class="card mb-3 shadow-sm fila-estudiante" data-inscripcion="{{ $inscripcion->id_inscripcion_seccion }}" data-estado-original="{{ $estadoNormalizado }}">
                        <div class="card-body p-3">
                            <div class="mb-1">
                                <span class="fw-bold text-muted small">V-{{ $inscripcion->persona->cedula_personas ?? 'S/C' }}</span>
                            </div>

                            <h6 class="fw-semibold text-dark mb-3" style="font-size: 0.95rem;">
                                {{ $inscripcion->persona->nombre_completo ?? 'N/D' }}
                            </h6>

                            <div class="modo-lectura w-100 text-center {{ !$puedeEditar || $tieneAsistencia ? '' : 'd-none' }}">
                                @if($estadoNormalizado == 'ignorar')
                                <span class="badge {{ $badgeClass }} text-uppercase fw-bold px-3 py-2 w-100" style="font-size: 0.72rem; letter-spacing: 0.4px;"><i class="bi bi-dash-circle me-1"></i> Ignorado</span>
                                @else
                                <span class="badge {{ $badgeClass }} text-uppercase fw-bold px-3 py-2 w-100" style="font-size: 0.72rem; letter-spacing: 0.4px;">{{ ucfirst($estadoNormalizado) }}</span>
                                @endif
                            </div>

                            <div class="modo-edicion w-100 {{ !$puedeEditar || $tieneAsistencia ? 'd-none' : '' }}">
                                <div class="btn-group w-100 shadow-sm btn-group-asistencia" role="group">

                                    <input type="radio" class="btn-check btn-estado" name="estado_movil_{{ $inscripcion->id_inscripcion_seccion }}"
                                        id="m_presente_{{ $inscripcion->id_inscripcion_seccion }}" value="presente"
                                        {{ $estadoNormalizado == 'presente' ? 'checked' : '' }} autocomplete="off" {{ !$puedeEditar ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-secondary btn-asistencia-presente text-center" for="m_presente_{{ $inscripcion->id_inscripcion_seccion }}">
                                        Presente
                                    </label>

                                    <input type="radio" class="btn-check btn-estado" name="estado_movil_{{ $inscripcion->id_inscripcion_seccion }}"
                                        id="m_ausente_{{ $inscripcion->id_inscripcion_seccion }}" value="ausente"
                                        {{ $estadoNormalizado == 'ausente' ? 'checked' : '' }} autocomplete="off" {{ !$puedeEditar ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-secondary btn-asistencia-ausente text-center" for="m_ausente_{{ $inscripcion->id_inscripcion_seccion }}">
                                        Ausente
                                    </label>

                                    <input type="radio" class="btn-check btn-estado" name="estado_movil_{{ $inscripcion->id_inscripcion_seccion }}"
                                        id="m_justificada_{{ $inscripcion->id_inscripcion_seccion }}" value="justificada"
                                        {{ $estadoNormalizado == 'justificada' ? 'checked' : '' }} autocomplete="off" {{ !$puedeEditar ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-secondary btn-asistencia-justificado text-center px-1" for="m_justificada_{{ $inscripcion->id_inscripcion_seccion }}">
                                        Justif.
                                    </label>

                                    <input type="radio" class="btn-check btn-estado" name="estado_movil_{{ $inscripcion->id_inscripcion_seccion }}"
                                        id="m_ignorar_{{ $inscripcion->id_inscripcion_seccion }}" value="ignorar"
                                        {{ $estadoNormalizado == 'ignorar' ? 'checked' : '' }} autocomplete="off" {{ !$puedeEditar ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-secondary btn-asistencia-ignorar text-center px-1" for="m_ignorar_{{ $inscripcion->id_inscripcion_seccion }}" title="Ignorar a este alumno">
                                        Ignorado
                                    </label>
                                </div>
                            </div>

                        </div>
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">
                        <p class="mb-0">No hay estudiantes inscritos en su nivel académico para esta sección.</p>
                    </div>
                    @endforelse
                </div>
            </form>
        </div>

        <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">
        <input type="hidden" id="id_sesiones" value="{{ $sesion->id_sesiones }}">

        <!-- FOOTER MODO TELÉFONO -->
        @can('registrarClase', $sesion)
        <div class="card-footer bg-light py-3 border-top d-block d-md-none">
            <div class="d-flex flex-column gap-2 controles-asistencia">
                @if($tieneAsistencia)
                <button type="button" class="btn btn-warning btn-editar-asistencia fw-bold text-dark shadow-sm btn-lg w-100">
                    <i class="bi bi-pencil-square me-1"></i> Actualizar Asistencia
                </button>
                <button type="button" class="btn btn-secondary btn-cancelar-edicion fw-bold shadow-sm btn-lg w-100 d-none">
                    Cancelar Edición
                </button>
                <button type="button" class="btn btn-success btn-procesar-asistencia fw-bold shadow-sm btn-lg w-100 d-none">
                    <i class="bi bi-check-circle-fill me-1"></i> Confirmar
                </button>
                @else
                <button type="button" class="btn btn-primary btn-procesar-asistencia btn-lg fw-bold shadow w-100">
                    <i class="bi bi-cloud-arrow-up-fill me-2"></i> Guardar Asistencia
                </button>
                @endif
            </div>
        </div>
        @endcan
    </div>
</div>

<!-- MODAL PARA EDITAR OBSERVACIÓN -->
<div class="modal fade" id="modalObservacion" tabindex="-1" aria-labelledby="modalObservacionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h5 class="modal-title fw-bold text-dark" id="modalObservacionLabel"><i class="bi bi-pencil-square text-primary me-2"></i>Editar Tema / Observación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="{{ route('sesiones.actualizar_observacion', $sesion->id_sesiones) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body py-3">
                    <div class="mb-2">
                        <label for="observacion_sesion" class="form-label text-muted small fw-bold">Descripción del tema impartido (máx. 500 caracteres)</label>
                        <textarea class="form-control" id="observacion_sesion" name="observacion_sesion" rows="4" maxlength="500" placeholder="Ej: Introducción a bases de datos...">{{ $sesion->observacion_sesion }}</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary shadow-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary shadow-sm"><i class="bi bi-save me-1"></i> Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{!! $dataTable->html()->scripts(null, ['type' => 'module']) !!}

<script type="module">
    $(document).ready(function() {

        $('.btn-editar-asistencia').on('click', function() {
            $('.modo-lectura').addClass('d-none');
            $('.modo-edicion').removeClass('d-none').hide().fadeIn(300);

            $('.btn-editar-asistencia').addClass('d-none');
            $('.btn-cancelar-edicion').removeClass('d-none');
            $('.btn-procesar-asistencia').removeClass('d-none');
        });

        $('.btn-cancelar-edicion').on('click', function() {
            $('.modo-edicion').addClass('d-none');
            $('.modo-lectura').removeClass('d-none').hide().fadeIn(300);

            $('.btn-cancelar-edicion').addClass('d-none');
            $('.btn-procesar-asistencia').addClass('d-none');
            $('.btn-editar-asistencia').removeClass('d-none');

            $('.fila-estudiante').each(function() {
                let estadoOriginal = $(this).data('estado-original');
                if (estadoOriginal) {
                    $(this).find('input[type="radio"][value="' + estadoOriginal + '"]').prop('checked', true);
                }
            });
        });

        $(document).on('click', '.btn-procesar-asistencia', function() {
            const botonesProcesar = document.querySelectorAll('.btn-procesar-asistencia');

            botonesProcesar.forEach(function(b) {
                b.disabled = true;
                b.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Procesando...';
            });

            let idSesiones = document.getElementById('id_sesiones').value;
            let token = document.getElementById('csrf_token').value;
            let asistenciasMap = {};

            // MODO MÓVIL
            let filas = document.querySelectorAll('.fila-estudiante');
            filas.forEach(function(fila) {
                if (fila.offsetParent !== null) {
                    let idInscripcion = fila.getAttribute('data-inscripcion');
                    let radioSeleccionado = fila.querySelector('input[type="radio"]:checked');

                    if (radioSeleccionado) {
                        asistenciasMap[idInscripcion] = {
                            id_inscripcion_seccion: idInscripcion,
                            estado: radioSeleccionado.value
                        };
                    }
                }
            });

            // MODO ESCRITORIO
            if (Object.keys(asistenciasMap).length === 0) {
                let inputsEscritorio = document.querySelectorAll('.table-responsive input[type="radio"]:checked');
                inputsEscritorio.forEach(function(elemento) {
                    let idInscripcion = elemento.getAttribute('data-inscripcion') || elemento.name.replace(/\D/g, '');
                    let valor = elemento.value;

                    if (idInscripcion && valor) {
                        asistenciasMap[idInscripcion] = {
                            id_inscripcion_seccion: idInscripcion,
                            estado: valor
                        };
                    }
                });
            }

            let payload = {
                id_sesiones: idSesiones,
                asistencias: Object.values(asistenciasMap)
            };

            if (payload.asistencias.length === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Sin selección',
                        text: 'No has evaluado la asistencia de ningún alumno. Por favor marca al menos uno.',
                        confirmButtonText: 'Entendido'
                    });
                } else {
                    alert('No has evaluado la asistencia de ningún alumno.');
                }

                botonesProcesar.forEach(function(b) {
                    b.disabled = false;
                    b.innerHTML = b.classList.contains('btn-primary') ?
                        '<i class="bi bi-cloud-arrow-up-fill me-1"></i> Guardar Asistencia' :
                        '<i class="bi bi-check-circle-fill me-1"></i> Confirmar Actualización';
                });
                return;
            }

            fetch("{{ route('asistencias.guardar_lote') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Asistencia Guardada!',
                                text: 'El registro se actualizó correctamente.',
                                confirmButtonText: 'Entendido',
                                allowOutsideClick: false
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.reload();
                                }
                            });
                        } else {
                            alert('¡Asistencia Guardada correctamente!');
                            window.location.reload();
                        }
                    } else {
                        throw new Error(data.message || 'Error desconocido del servidor');
                    }
                })
                .catch(error => {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al guardar la asistencia: ' + error.message,
                        });
                    } else {
                        alert('Ocurrió un error al guardar: ' + error.message);
                    }

                    botonesProcesar.forEach(function(b) {
                        b.disabled = false;
                        b.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Intentar de nuevo';
                    });
                });
        });

        // Lógica de acordeón/desplegable para observación larga
        const $obsWrapper = $('#observacionWrapper');
        const $obsTexto = $('#observacionTexto');
        const $obsFade = $('#observacionFade');
        const $btnToggleObs = $('#btnToggleObservacion');

        function evaluarDesbordamientoObservacion() {
            if (!$obsWrapper.length || !$obsTexto.length) return;

            // Solo mostramos el degradado y botón si el texto supera la altura colapsada (~72px)
            if ($obsTexto[0].scrollHeight > $obsWrapper.outerHeight() + 4) {
                $btnToggleObs.removeClass('d-none');
                if (!$obsWrapper.hasClass('expandido')) {
                    $obsFade.removeClass('d-none');
                }
            } else {
                $btnToggleObs.addClass('d-none');
                $obsFade.addClass('d-none');
            }
        }

        evaluarDesbordamientoObservacion();
        $(window).on('resize', evaluarDesbordamientoObservacion);

        $btnToggleObs.on('click', function() {
            const expandido = $obsWrapper.toggleClass('expandido').hasClass('expandido');
            if (expandido) {
                $obsFade.addClass('d-none');
                $(this).html('<i class="bi bi-chevron-up me-1"></i> Mostrar menos');
            } else {
                $obsFade.removeClass('d-none');
                $(this).html('<i class="bi bi-chevron-down me-1"></i> Ver observación completa');
            }
        });

    });
</script>
@endpush