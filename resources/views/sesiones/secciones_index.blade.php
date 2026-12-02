@extends('layouts.admin')

@section('header')
<x-page-header title="Gestión de Clases" />
@endsection

@section('styles')
<style>
    /* =========================================
        ESTILOS GENERALES Y DE FORMULARIO "SOFT"
       ========================================= */
    .card-body.bg-white .form-control,
    .card-body.bg-white .form-select {
        background-color: #f8f9fa !important;
        border-color: #dee2e6 !important;
    }

    .card-body.bg-white .select2-container--bootstrap-5 .select2-selection {
        background-color: #f8f9fa !important;
        border-color: #dee2e6 !important;
        min-height: calc(1.5em + .75rem + 2px);
        padding: .375rem .75rem;
        font-size: 0.9rem;
    }

    .card-body.bg-white .form-control:focus,
    .card-body.bg-white .form-select:focus,
    .card-body.bg-white .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #ffffff !important;
        border-color: #86b7fe !important;
    }

    /* =========================================
        DISEÑO MÓVIL (TELÉFONOS)
       ========================================= */
    @media (max-width: 767.98px) {
        .content {
            margin: 10px !important;
            padding: 0 !important;
        }

        .card-seccion-movil {
            transition: transform 0.2s ease;
        }

        .card-seccion-movil:active {
            transform: scale(0.99);
        }
    }

    /* Estilos para el botón ColVis de DataTables */
    .dt-buttons .btn.buttons-colvis {
        background-color: #fff !important;
        border: 1px solid #dee2e6 !important;
        color: #495057 !important;
        font-weight: 500;
    }

    .dt-buttons .btn.buttons-colvis:hover {
        background-color: #f8f9fa !important;
    }

    .dt-button-collection {
        padding: 0.5rem !important;
        border-radius: 0.5rem !important;
    }

    .dt-button-collection .dt-button {
        display: block;
        width: 100%;
        text-align: left;
        border: none !important;
        background: transparent !important;
        padding: 0.375rem 1rem;
        margin-bottom: 2px;
        border-radius: 0.25rem;
    }

    .dt-button-collection .dt-button:hover {
        background-color: #e9ecef !important;
    }

    .dt-button-collection .dt-button.active {
        background-color: #e0f0ff !important;
        color: #0d6efd !important;
        font-weight: bold;
    }
</style>
@endsection

@section('content')
<div class="content pt-4" style="margin: 20px;">

    <!-- PANEL DE FILTROS AVANZADOS -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h4 class="card-title text-dark mb-0 d-flex align-items-center fs-5" style="font-weight: 500;">
                <i class="bi bi-funnel-fill me-2 text-primary"></i>
                <span>Filtros de Búsqueda</span>
            </h4>

            <button type="button" id="btn-limpiar-filtros" class="btn btn-success btn-sm fw-bold shadow-sm ms-auto">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Limpiar Filtros
            </button>
        </div>

        <div class="card-body bg-white py-4">
            <div class="row g-3">
                <!-- Filtro por PNF -->
                <div class="{{ (auth()->user()->isAdmin() || auth()->user()->isCoordinador()) ? 'col-md-6' : 'col-12' }}">
                    <label for="filtro_pnf" class="form-label fw-bold small text-muted">
                        <i class="bi bi-mortarboard-fill me-1"></i> Programa (PNF)
                    </label>
                    <select id="filtro_pnf" class="form-select select2-buscador">
                        <option value="">Todos los PNF...</option>
                        @foreach($pnfs as $pnf)
                        <option value="{{ $pnf->id_pnf }}" {{ request('id_pnf') == $pnf->id_pnf ? 'selected' : '' }}>
                            {{ $pnf->nombre_pnf }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filtro por Profesor (Solo visible para Administradores o Coordinadores) -->
                @if(auth()->user()->isAdmin() || auth()->user()->isCoordinador())
                <div class="col-md-6">
                    <label for="filtro_profesor" class="form-label fw-bold small text-muted">
                        <i class="bi bi-person-badge-fill me-1"></i> Docente Asignado
                    </label>
                    <select id="filtro_profesor" class="form-select select2-buscador">
                        <option value="">Cualquier docente...</option>
                        @foreach($profesores as $profesor)
                        @php
                        $nombreProf = trim(($profesor->user->name_users ?? '') . ' ' . ($profesor->user->last_name_users ?? ''));
                        @endphp
                        <option value="{{ $profesor->id_profesor }}" {{ request('id_profesor') == $profesor->id_profesor ? 'selected' : '' }}>
                            {{ $nombreProf }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif
            </div>
        </div>

        <div class="card-footer bg-light py-2 text-muted small d-flex justify-content-between align-items-center">
            <span><i class="bi bi-sliders me-1"></i> Filtre las secciones activas por programa de formación o docente.</span>
        </div>
    </div>

   @php
        $user = auth()->user();
        $esDirectivo = $user->isAdmin() || $user->isCoordinador();
        $profesor = !$esDirectivo ? $user->profesor : null;

        $filtroAsistenciaMovil = function ($qAsistencia) use ($profesor) {
            if (!$profesor) {
                return;
            }

            $nivel = $profesor->nivel_asignado instanceof \App\Enums\NivelAcademico
                ? $profesor->nivel_asignado
                : ($profesor->nivel_asignado ? \App\Enums\NivelAcademico::tryFrom($profesor->nivel_asignado) : null);

            if (!$nivel) {
                $qAsistencia->whereRaw('1 = 0');
                return;
            }

            $tramos = $nivel->tramosPermitidos();
            $idProfesor = (int) $profesor->id_profesor;
            $idPnfProfesor = (int) ($profesor->id_pnf ?? 0);
            $alcanceSoloPnf = \App\Models\Seccion::ALCANCE_SOLO_PNF_ASIGNADO;

            $qAsistencia->whereHas('inscripcionSeccion', function ($qInsc) use ($nivel, $tramos, $idProfesor, $idPnfProfesor, $alcanceSoloPnf) {
                $qInsc->whereColumn('inscripciones_secciones.id_seccion', 'sesiones.id_seccion')
                    ->whereHas('persona.titulacionPersonas', function ($qTit) use ($nivel, $tramos, $idProfesor, $idPnfProfesor, $alcanceSoloPnf) {
                        $qTit->whereIn('titulacion_personas.id_pnf', function ($sub) use ($idProfesor, $idPnfProfesor, $alcanceSoloPnf) {
                            $sub->select('pnf_seccion.id_pnf')
                                ->from('pnf_seccion')
                                ->leftJoin('profesor_seccion', function ($join) use ($idProfesor) {
                                    $join->on('pnf_seccion.id_seccion', '=', 'profesor_seccion.id_seccion')
                                         ->where('profesor_seccion.id_profesor', '=', $idProfesor);
                                })
                                ->whereColumn('pnf_seccion.id_seccion', 'sesiones.id_seccion')
                                ->where(function ($w) use ($idPnfProfesor, $alcanceSoloPnf) {
                                    $w->whereNull('profesor_seccion.alcance_pnf')
                                      ->orWhere('profesor_seccion.alcance_pnf', '!=', $alcanceSoloPnf)
                                      ->orWhere('pnf_seccion.id_pnf', '=', $idPnfProfesor);
                                });
                        });

                        if ($nivel !== \App\Enums\NivelAcademico::MIXTO) {
                            $qTit->whereHas('tituloPnf', function ($qTp) use ($tramos) {
                                $qTp->whereIn('titulos_pnf.nivel_tramo', $tramos);
                            });
                        }
                    });
            });
        };

        $queryMovil = App\Models\Seccion::query()
            ->activasParaAsignacion()
            ->with(['pnfs', 'profesores.user'])
            ->withCount([
                'sesiones as clases_totales',
                'sesiones as clases_vistas' => fn($q) => $q->whereHas('asistencias', $filtroAsistenciaMovil),
                'sesiones as clases_programadas' => fn($q) => $q->whereDoesntHave('asistencias', $filtroAsistenciaMovil),
            ]);

        if (!$esDirectivo) {
            if ($profesor) {
                $queryMovil->porProfesor($profesor->id_profesor);
            } else {
                $queryMovil->whereRaw('1 = 0');
            }
        } elseif (request()->filled('id_profesor')) {
            $queryMovil->porProfesor(request('id_profesor'));
        }

        if (request()->filled('id_pnf')) {
            $queryMovil->porPnf(request('id_pnf'));
        }

        $seccionesMovil = $queryMovil->get();
    @endphp

    <!-- TARJETA PRINCIPAL -->
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom gap-2">
            <h4 class="card-title text-dark mb-0 d-flex align-items-center fs-5" style="font-weight: 500;">
                <i class="bi bi-easel2-fill me-2 text-primary"></i>
                <span>Directorio de Secciones</span>
            </h4>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary text-uppercase fw-bold px-2 py-1 d-md-none flex-shrink-0" style="font-size: 0.7rem; letter-spacing: 0.4px;">
                {{ $seccionesMovil->count() }} {{ $seccionesMovil->count() === 1 ? 'Sección' : 'Secciones' }}
            </span>
        </div>

        <div class="card-body bg-white p-3 p-md-4">

            <!-- MODO COMPUTADORA (TABLA DATATABLES) -->
            <div class="table-responsive d-none d-md-block">
                {!! $dataTable->table(['class' => 'table table-striped table-hover align-middle w-100', 'style' => 'width:100%;']) !!}
            </div>

            <!-- MODO TELÉFONO (TARJETAS TÁCTILES RESPONSIVE) -->
            <div class="d-block d-md-none">
                @forelse($seccionesMovil as $seccion)
                <div class="card card-seccion-movil mb-3 shadow-sm p-3">
                    <!-- Fila superior: Estado -->
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="badge bg-success-subtle text-success-emphasis border border-success text-uppercase fw-bold px-2 py-1" style="font-size: 0.7rem; letter-spacing: 0.4px;">
                            <i class="bi bi-check-circle-fill me-1"></i> Sección Activa
                        </span>
                    </div>

                    <!-- Nombre de la sección como título protagonista -->
                    <h6 class="fw-bold text-dark mb-2 lh-sm" style="font-size: 1.05rem;">
                        {{ $seccion->nombre_seccion }}
                    </h6>

                    <!-- Etiquetas individuales de PNFs -->
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @forelse($seccion->pnfs as $pnf)
                            <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-medium text-wrap text-start" style="font-size: 0.75rem;">
                                PNF: {{ $pnf->nombre_pnf }}
                            </span>
                        @empty
                            <span class="text-muted small fst-italic">Sin PNF asignado</span>
                        @endforelse
                    </div>

                    <!-- Bloque de Docentes -->
                    <div class="bg-light rounded border border-secondary-subtle p-2 mb-3">
                        <div class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.68rem; letter-spacing: 0.3px;">
                            <i class="bi bi-person-badge text-primary me-1"></i> Docente(s) Asignado(s)
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @forelse($seccion->profesores as $prof)
                                <span class="badge bg-white text-dark border fw-medium" style="font-size: 0.78rem;">
                                    {{ trim(($prof->user->name_users ?? '') . ' ' . ($prof->user->last_name_users ?? '')) }}
                                </span>
                            @empty
                                <span class="fst-italic text-muted small">Sin docente asignado</span>
                            @endforelse
                        </div>
                    </div>

                    <!-- Métricas de Clases -->
                    <div class="row text-center g-2 mb-3">
                        <div class="col-4">
                            <div class="rounded p-2 bg-success-subtle border border-success-subtle">
                                <span class="d-block text-success-emphasis fw-semibold" style="font-size: 0.68rem;">Vistas</span>
                                <span class="fw-bold text-success fs-5 lh-1">{{ $seccion->clases_vistas }}</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rounded p-2 bg-warning-subtle border border-warning-subtle">
                                <span class="d-block text-warning-emphasis fw-semibold" style="font-size: 0.68rem;">Pendientes</span>
                                <span class="fw-bold text-warning-emphasis fs-5 lh-1">{{ $seccion->clases_programadas }}</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rounded p-2 bg-primary-subtle border border-primary-subtle">
                                <span class="d-block text-primary-emphasis fw-semibold" style="font-size: 0.68rem;">Total</span>
                                <span class="fw-bold text-primary fs-5 lh-1">{{ $seccion->clases_totales }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Botón de Acción Principal -->
                    <div class="d-grid">
                        <a href="{{ route('clases.secciones.sesiones', $seccion->id_seccion) }}" class="btn btn-primary btn-sm fw-bold shadow-sm py-2">
                            <i class="bi bi-calendar-check me-1"></i> Gestionar Clases
                        </a>
                    </div>
                </div>
                @empty
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                    <p class="mb-0">No se encontraron secciones registradas con los filtros seleccionados.</p>
                </div>
                @endforelse
            </div>

        </div>

        <div class="card-footer bg-light text-muted small py-2">
            Listado de secciones académicas habilitadas para el control de clases y asistencias.
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script type="module">
    $(document).ready(function() {
        // 0. Inicializar Select2 con tema Bootstrap 5
        $('.select2-buscador').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

        // 1. Vincular los filtros a la petición AJAX del DataTable (Escritorio)
        $('#secciones-clases-table').on('preXhr.dt', function(e, settings, data) {
            data.id_pnf = $('#filtro_pnf').val();
            data.id_profesor = $('#filtro_profesor').length ? $('#filtro_profesor').val() : null;
        });

        function aplicarFiltros() {
            let idPnf = $('#filtro_pnf').val();
            let idProfesor = $('#filtro_profesor').length ? $('#filtro_profesor').val() : '';

            let url = new URL(window.location.href);
            if (idPnf) {
                url.searchParams.set('id_pnf', idPnf);
            } else {
                url.searchParams.delete('id_pnf');
            }

            if (idProfesor) {
                url.searchParams.set('id_profesor', idProfesor);
            } else {
                url.searchParams.delete('id_profesor');
            }

            window.location.href = url.toString();
        }

        // 2. Disparar cambio de filtros
        const selectsFiltros = '#filtro_pnf, #filtro_profesor';
        $(selectsFiltros).on('change', function() {
            if (window.innerWidth < 768) {
                aplicarFiltros();
            } else {
                if (window.LaravelDataTables && window.LaravelDataTables['secciones-clases-table']) {
                    window.LaravelDataTables['secciones-clases-table'].draw();
                } else if ($.fn.DataTable.isDataTable('#secciones-clases-table')) {
                    $('#secciones-clases-table').DataTable().draw();
                }
            }
        });

        $('#filtro_pnf, #filtro_profesor').on('select2:select select2:unselect', function() {
            if (window.innerWidth < 768) {
                aplicarFiltros();
            }
        });

        // 3. Botón para limpiar filtros
        $('#btn-limpiar-filtros').on('click', function() {
            let url = new URL(window.location.href);
            url.searchParams.delete('id_pnf');
            url.searchParams.delete('id_profesor');
            window.location.href = url.toString();
        });

        // 4. Reajuste Responsive de la tabla de escritorio
        $(window).on('resize', function() {
            if ($.fn.DataTable.isDataTable('#secciones-clases-table')) {
                let dt = $('#secciones-clases-table').DataTable();
                dt.columns.adjust();
                if (typeof dt.responsive !== 'undefined' && dt.responsive !== null) {
                    dt.responsive.recalc();
                }
            }
        });
    });
</script>
{!! $dataTable->scripts(null, ['type' => 'module']) !!}
@endpush