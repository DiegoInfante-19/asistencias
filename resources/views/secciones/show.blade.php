@extends('layouts.admin')

@section('content')
<div class="content pt-4" style="margin: 20px;">

    <!-- 1. ENCABEZADO PRINCIPAL Y PANEL DE ESTADÍSTICAS FIJO -->
    <div class="row g-4 mb-4">

        <!-- Tarjeta Principal de Información -->
        <div class="col-lg-6">
            <div class="card h-100 shadow-sm">
                <div class="card-body p-4 bg-white d-flex flex-column justify-content-between rounded">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <h3 class="fw-bold text-dark mb-0">Sección: {{ $seccion->nombre_seccion }}</h3>
                            <span class="badge {{ $seccion->estatus_seccion === 'Activa' ? 'bg-success-subtle text-success-emphasis border border-success' : 'bg-secondary-subtle text-secondary-emphasis border border-secondary' }} text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                                {{ $seccion->estatus_seccion }}
                            </span>
                        </div>

                        @if(!$seccion->estaActiva())
                        <div class="alert alert-secondary d-flex align-items-center mt-3 mb-3 py-2 px-3 shadow-sm" role="alert">
                            <i class="bi bi-lock-fill fs-5 me-2 text-warning"></i>
                            <div class="small">
                                <strong>Sección Inactiva (Histórico Bloqueado):</strong> Las operaciones de modificación, inscripción y control de asistencia se encuentran en modo de solo lectura.
                            </div>
                        </div>
                        @endif

                        @php
                            $cohortesEnSeccion = $seccion->inscripciones
                                ->map(fn($i) => $i->persona?->cohorte?->numero_cohorte)
                                ->filter()
                                ->unique()
                                ->values();
                        @endphp
                        <p class="text-muted mb-1">
                            Período Académico: <strong class="text-primary">{{ $seccion->periodoAcademico->nombre_periodo ?? 'N/D' }}</strong>
                            @if($cohortesEnSeccion->isNotEmpty())
                                | Cohortes inscritas: <strong>{{ $cohortesEnSeccion->implode(', ') }}</strong>
                            @endif
                        </p>
                        <p class="text-muted mb-1">
                            PNF: <strong>{{ $seccion->pnfs->isEmpty() ? 'N/D' : $seccion->pnfs->pluck('nombre_pnf')->implode(' / ') }}</strong>
                        </p>
                        <p class="text-muted mb-0 small">
                            @if($seccion->periodoAcademico && $seccion->periodoAcademico->fecha_inicio && $seccion->periodoAcademico->fecha_fin)
                            Inicia el {{ $seccion->periodoAcademico->fecha_inicio->format('d') }} de {{ \Carbon\Carbon::parse($seccion->periodoAcademico->fecha_inicio)->locale('es')->monthName }} del año {{ $seccion->periodoAcademico->fecha_inicio->format('Y') }}<br>
                            y finaliza el {{ $seccion->periodoAcademico->fecha_fin->format('d') }} de {{ \Carbon\Carbon::parse($seccion->periodoAcademico->fecha_fin)->locale('es')->monthName }} del año {{ $seccion->periodoAcademico->fecha_fin->format('Y') }}.
                            @else
                            Fechas de período no disponibles.
                            @endif
                        </p>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('estructura.periodos.secciones', $seccion->id_periodo) }}" class="btn btn-secondary fw-semibold shadow-sm">
                            <i class="bi bi-arrow-left me-1"></i> Volver al Listado
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel de Estadísticas Fijo -->
        <div class="col-lg-6">
            <div class="card h-100 shadow-sm overflow-hidden">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                    <h5 class="mb-0 fw-bold text-dark fs-6">
                        Estadísticas de la Sección
                    </h5>
                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">Total: {{ $seccion->inscripciones->count() }}</span>
                </div>
                <div class="card-body p-3 bg-white d-flex flex-column justify-content-between">
                    <div class="accordion accordion-flush" id="subAccordionEstadisticas">

                        <!-- COLAPSABLE: Por Título a Optar -->
                        <div class="accordion-item border-bottom">
                            <h2 class="accordion-header" id="subHeadingTitulo">
                                <button class="accordion-button collapsed py-2 small fw-semibold text-dark shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#subCollapseTitulo" aria-expanded="false" aria-controls="subCollapseTitulo">
                                    <i class="bi bi-mortarboard me-2 text-info"></i> Por Título a Optar
                                </button>
                            </h2>
                            <div id="subCollapseTitulo" class="accordion-collapse collapse" aria-labelledby="subHeadingTitulo" data-bs-parent="#subAccordionEstadisticas">
                                <div class="accordion-body py-2 px-3 small bg-light overflow-y-auto" style="max-height: 250px;">
                                    <ul class="list-unstyled mb-0">
                                        @php
                                        $porTitulo = $seccion->inscripciones->groupBy(fn($i) => $i->persona->titulo_base ?? 'Sin Título Especificado');
                                        @endphp
                                        @foreach($porTitulo as $nombreTitulo => $items)
                                        <li class="py-1 border-bottom-subtle">
                                            <span class="fw-bold text-dark">{{ $nombreTitulo }}:&nbsp;&nbsp;&nbsp;</span>
                                            <span class="fw-bold text-primary">{{ $items->count() }}</span>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- COLAPSABLE: Por Estado -->
                        <div class="accordion-item border-bottom">
                            <h2 class="accordion-header" id="subHeadingEstado">
                                <button class="accordion-button collapsed py-2 small fw-semibold text-dark shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#subCollapseEstado" aria-expanded="false" aria-controls="subCollapseEstado">
                                    <i class="bi bi-geo-alt me-2 text-danger"></i> Por Estado
                                </button>
                            </h2>
                            <div id="subCollapseEstado" class="accordion-collapse collapse" aria-labelledby="subHeadingEstado" data-bs-parent="#subAccordionEstadisticas">
                                <div class="accordion-body py-2 px-3 small bg-light overflow-y-auto" style="max-height: 250px;">
                                    <ul class="list-unstyled mb-0">
                                        @php
                                        $porEstado = $seccion->inscripciones->groupBy(function($i) {
                                            return $i->persona->lugarNacimiento?->ciudad?->estado?->nombre_estado ?? 'No registrado';
                                        })->filter(fn($items, $estado) => $estado !== 'No registrado' && $items->count() > 0);
                                        @endphp
                                        @forelse($porEstado as $nombreEstado => $items)
                                        <li class="py-1 border-bottom-subtle">
                                            <span class="fw-bold text-dark">{{ $nombreEstado }}:&nbsp;&nbsp;&nbsp;</span>
                                            <span class="fw-bold text-primary">{{ $items->count() }}</span>
                                        </li>
                                        @empty
                                        <li class="text-muted py-1">Sin registros geográficos &gt; 0</li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- COLAPSABLE: Por Estatus de Expediente -->
                        <div class="accordion-item border-bottom">
                            <h2 class="accordion-header" id="subHeadingExpediente">
                                <button class="accordion-button collapsed py-2 small fw-semibold text-dark shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#subCollapseExpediente" aria-expanded="false" aria-controls="subCollapseExpediente">
                                    <i class="bi bi-folder2-open me-2 text-warning"></i> Por Estatus de Expediente
                                </button>
                            </h2>
                            <div id="subCollapseExpediente" class="accordion-collapse collapse" aria-labelledby="subHeadingExpediente" data-bs-parent="#subAccordionEstadisticas">
                                <div class="accordion-body py-2 px-3 small bg-light overflow-y-auto" style="max-height: 250px;">
                                    <ul class="list-unstyled mb-0">
                                        @php
                                        $porExpediente = $seccion->inscripciones->groupBy(function($i) {
                                            $titulacion = $i->persona->titulacionPersona instanceof \Illuminate\Support\Collection
                                                ? $i->persona->titulacionPersona->first()
                                                : $i->persona->titulacionPersona;

                                            if ($titulacion && $titulacion->id_estatus_expediente) {
                                                $estExp = \App\Models\EstatusExpediente::find($titulacion->id_estatus_expediente);
                                                return $estExp ? $estExp->nombre_estatus_expediente : 'Sin Estatus';
                                            }
                                            return 'Sin Expediente';
                                        });
                                        @endphp
                                        @foreach($porExpediente as $estatusExp => $items)
                                        <li class="py-1 border-bottom-subtle">
                                            <span class="fw-bold text-dark">{{ $estatusExp }}:&nbsp;&nbsp;&nbsp;</span>
                                            <span class="fw-bold text-primary">{{ $items->count() }}</span>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- COLAPSABLE: Por Cohorte -->
                        <div class="accordion-item border-bottom">
                            <h2 class="accordion-header" id="subHeadingCohorte">
                                <button class="accordion-button collapsed py-2 small fw-semibold text-dark shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#subCollapseCohorte" aria-expanded="false" aria-controls="subCollapseCohorte">
                                    <i class="bi bi-diagram-3 me-2 text-success"></i> Por Cohorte
                                </button>
                            </h2>
                            <div id="subCollapseCohorte" class="accordion-collapse collapse" aria-labelledby="subHeadingCohorte" data-bs-parent="#subAccordionEstadisticas">
                                <div class="accordion-body py-2 px-3 small bg-light overflow-y-auto" style="max-height: 250px;">
                                    <ul class="list-unstyled mb-0">
                                        @php
                                        $porCohorte = $seccion->inscripciones->groupBy(fn($i) => $i->persona->cohorte->numero_cohorte ?? 'Externa');
                                        @endphp
                                        @foreach($porCohorte as $numCohorte => $items)
                                        <li class="py-1 border-bottom-subtle">
                                            <span class="fw-bold text-dark">{{ $numCohorte }}:&nbsp;&nbsp;&nbsp;</span>
                                            <span class="fw-bold text-primary">{{ $items->count() }}</span>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- COLAPSABLE: Por Empresa -->
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="subHeadingEmpresa">
                                <button class="accordion-button collapsed py-2 small fw-semibold text-dark shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#subCollapseEmpresa" aria-expanded="false" aria-controls="subCollapseEmpresa">
                                    <i class="bi bi-building me-2 text-secondary"></i> Por Empresa
                                </button>
                            </h2>
                            <div id="subCollapseEmpresa" class="accordion-collapse collapse" aria-labelledby="subHeadingEmpresa" data-bs-parent="#subAccordionEstadisticas">
                                <div class="accordion-body py-2 px-3 small bg-light overflow-y-auto" style="max-height: 250px;">
                                    <ul class="list-unstyled mb-0">
                                        @php
                                        $porEmpresa = $seccion->inscripciones->groupBy(function($i) {
                                            $empresaRel = $i->persona->empresaPersona;
                                            $empresaObj = $empresaRel instanceof \Illuminate\Support\Collection
                                                ? $empresaRel->first()
                                                : $empresaRel;
                                            return $empresaObj?->empresa->nombre_empresa ?? 'Independiente';
                                        });
                                        @endphp
                                        @foreach($porEmpresa as $nombreEmpresa => $items)
                                        <li class="py-1 border-bottom-subtle">
                                            <span class="fw-bold text-dark">{{ $nombreEmpresa }}:&nbsp;&nbsp;&nbsp;</span>
                                            <span class="fw-bold text-primary">{{ $items->count() }}</span>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. TARJETA CONTENEDORA DE PESTAÑAS (TABS) -->
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex align-items-center">
            <h4 class="card-title text-dark mb-0" style="font-weight: 500;">
                Gestión de la Sección Académica
            </h4>
        </div>

        <div class="card-header bg-light pt-2 pb-0 border-top border-bottom">
            <ul class="nav nav-tabs card-header-tabs nav-fill" id="seccionTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold text-dark py-3" id="estudiantes-tab" data-bs-toggle="tab" data-bs-target="#estudiantes-pane" type="button" role="tab" aria-controls="estudiantes-pane" aria-selected="true">
                        Estudiantes Inscritos ({{ $seccion->inscripciones->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-dark py-3" id="docentes-tab" data-bs-toggle="tab" data-bs-target="#docentes-pane" type="button" role="tab" aria-controls="docentes-pane" aria-selected="false">
                        Docentes Asignados ({{ $seccion->profesores->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-dark py-3" id="historial-tab" data-bs-toggle="tab" data-bs-target="#historial-pane" type="button" role="tab" aria-controls="historial-pane" aria-selected="false">
                        Historial y Asistencias ({{ $seccion->sesiones->count() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body bg-white p-4">
            <div class="tab-content" id="seccionTabContent">
                <!-- PESTAÑA 1: MATRÍCULA Y NÓMINA -->
                <div class="tab-pane fade show active" id="estudiantes-pane" role="tabpanel" aria-labelledby="estudiantes-tab" tabindex="0">
                    @include('secciones.partials.tab_estudiantes')
                </div>

                <!-- PESTAÑA 2: DOCENTES ASIGNADOS -->
                <div class="tab-pane fade" id="docentes-pane" role="tabpanel" aria-labelledby="docentes-tab" tabindex="0">
                    @include('secciones.partials.tab_docentes')
                </div>

                <!-- PESTAÑA 3: HISTORIAL Y ASISTENCIAS -->
                <div class="tab-pane fade" id="historial-pane" role="tabpanel" aria-labelledby="historial-tab" tabindex="0">
                    @include('secciones.partials.tab_sesiones')
                </div>
            </div>
        </div>

        <div class="card-footer bg-light py-2 text-muted small border-top">
            Secciones operativas del expediente del módulo de secciones.
        </div>
    </div>
</div>

<!-- INCLUIMOS EL ARCHIVO CENTRAL DE MODALES -->
@include('secciones.partials.modales_seccion')

@endsection

@section('styles')
<style>
    .flatpickr-calendar {
        z-index: 1060 !important;
    }

    .card-header-tabs {
        margin-right: 0 !important;
        margin-left: 0 !important;
        margin-bottom: -1px !important;
    }

    .card-header-tabs .nav-link {
        border-top-left-radius: 0.375rem;
        border-top-right-radius: 0.375rem;
        background-color: transparent;
        border: 1px solid transparent;
        padding: 0.75rem 1rem;
    }

    .card-header-tabs .nav-link:hover {
        border-color: #e9ecef #e9ecef #dee2e6;
        background-color: rgba(255, 255, 255, 0.5);
    }

    .card-header-tabs .nav-link.active {
        color: #0d6efd !important;
        background-color: #ffffff !important;
        border-color: #dee2e6 #dee2e6 #ffffff !important;
    }

    .tab-content .card {
        border: 1px solid #dee2e6 !important;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
        background-color: #ffffff !important;
    }

    .tab-content .card .card-header {
        background-color: #ffffff !important;
        border-bottom: 1px solid #dee2e6 !important;
    }

    .tab-content .card .card-footer {
        background-color: #f8f9fa !important;
        border-top: 1px solid #dee2e6 !important;
    }
</style>
@endsection

@push('scripts')
{!! $dataTable->scripts(null, ['type' => 'module']) !!}
{!! $profesorDataTable->scripts(null, ['type' => 'module']) !!}
{!! $sesionesDataTable->scripts(null, ['type' => 'module']) !!}

<script type="module">
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof $ !== 'undefined') {
            $('.select2-buscador').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Buscar estudiante disponible (Cédula o Nombre)...',
                allowClear: true
            });

            $('.select2-profesores').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Buscar profesor disponible (Cédula o Nombre)...',
                allowClear: true
            });
        }

        // ==========================================
        // UX: MANTENER LA PESTAÑA ACTIVA AL RECARGAR
        // ==========================================
        let tabStorageKey = 'activeTab_Seccion_{{ $seccion->id_seccion }}';
        let activeTab = localStorage.getItem(tabStorageKey);

        if (activeTab) {
            let triggerEl = document.querySelector('#seccionTab button[data-bs-target="' + activeTab + '"]');
            if (triggerEl) {
                let tabInstance = new bootstrap.Tab(triggerEl);
                tabInstance.show();
            }
        }

        const tabButtons = document.querySelectorAll('#seccionTab button[data-bs-toggle="tab"]');
        tabButtons.forEach(button => {
            button.addEventListener('shown.bs.tab', function(e) {
                let currentTabTarget = e.target.getAttribute('data-bs-target');
                localStorage.setItem(tabStorageKey, currentTabTarget);
            });
        });

        // ==========================================
        // LÓGICA DE PROFESOR SUPLENTE (MÁQUINA DEL TIEMPO)
        // ==========================================
        const toggleSuplente = document.getElementById('toggleProfesorSuplente');
        const selectTitular = document.getElementById('selectProfesorTitular');
        const selectSuplente = document.getElementById('selectProfesorSuplente');

        if (toggleSuplente) {
            toggleSuplente.addEventListener('change', function() {
                if (this.checked) {
                    selectTitular.classList.add('d-none');
                    selectTitular.removeAttribute('name');
                    selectTitular.removeAttribute('required');

                    selectSuplente.classList.remove('d-none');
                    selectSuplente.setAttribute('name', 'id_profesor');
                    selectSuplente.setAttribute('required', 'required');
                    selectSuplente.removeAttribute('disabled');
                } else {
                    selectSuplente.classList.add('d-none');
                    selectSuplente.removeAttribute('name');
                    selectSuplente.removeAttribute('required');
                    selectSuplente.setAttribute('disabled', 'disabled');

                    selectTitular.classList.remove('d-none');
                    selectTitular.setAttribute('name', 'id_profesor');
                    selectTitular.setAttribute('required', 'required');
                }
            });
        }

        // ==========================================
        // CONFIGURACIÓN DE FLATPICKR (MÁQUINA DEL TIEMPO)
        // ==========================================
        const recesosDB = {!! json_encode($periodosRecesos ?? [], JSON_HEX_TAG) !!};
        let bloqueosFlatpickr = recesosDB.map(receso => {
            return {
                from: receso.fecha_inicio_periodo_receso.split('T')[0],
                to: receso.fecha_fin_periodo_receso.split('T')[0]
            };
        });

        bloqueosFlatpickr.push(function(date) {
            return (date.getDay() !== 3);
        });

        if (typeof window.flatpickr !== 'undefined') {
            window.flatpickr("#admin_fecha_sesion", {
                locale: window.Spanish || "es",
                dateFormat: "Y-m-d",
                minDate: "{{ $seccion->periodoAcademico?->fecha_inicio?->format('Y-m-d') ?? '' }}",
                maxDate: "{{ $seccion->periodoAcademico?->fecha_fin?->format('Y-m-d') ?? '' }}",
                disable: bloqueosFlatpickr,
                allowInput: false,
            });
        }
    });

    // =========================================================================
    // INTERCEPTAR EL FORMULARIO RÁPIDO DEL PROFESOR CON VANILLA JS
    // =========================================================================
    document.addEventListener('submit', function(e) {
        const form = e.target.closest('.form-registrar-sesion-profesor');
        if (!form) return;

        e.preventDefault();
        const formData = new FormData(form);
        const url = form.action;

        fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json().then(data => ({ status: response.status, body: data })))
        .then(res => {
            if(res.status === 200 && res.body.success) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Éxito!',
                    text: res.body.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Atención',
                    text: res.body.message || 'Ocurrió un error al registrar la sesión.'
                });
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error de servidor',
                text: 'No se pudo procesar la solicitud.'
            });
        });
    });
</script>
@endpush