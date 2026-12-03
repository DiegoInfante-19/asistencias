@extends('layouts.admin')

@section('header')
<x-page-header title="Historial de Sesiones" />
@endsection

@section('styles')
<style>
    .modal-body .select2-container--bootstrap-5 .select2-selection {
        background-color: #f8f9fa !important;
        border-color: #dee2e6 !important;
        min-height: calc(1.5em + .75rem + 2px);
        padding: .375rem .75rem;
        font-size: 0.9rem;
    }

    .text-fade-container {
        display: flex;
        align-items: center;
        white-space: nowrap;
        overflow: hidden;
        position: relative;
        max-width: 220px;
    }

    .text-fade-container span {
        overflow: hidden;
        text-overflow: ellipsis;
        mask-image: linear-gradient(to right, rgba(0, 0, 0, 1) 80%, rgba(0, 0, 0, 0) 100%);
        -webkit-mask-image: linear-gradient(to right, rgba(0, 0, 0, 1) 80%, rgba(0, 0, 0, 0) 100%);
    }

    /* Vista previa compacta de observación en tarjetas móviles */
    .obs-movil-preview {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.4;
    }

    @media (max-width: 767.98px) {
        .content {
            margin: 10px !important;
            padding: 0 !important;
        }

        .card-sesion-movil {
            transition: transform 0.2s ease;
        }

        .card-sesion-movil:active {
            transform: scale(0.99);
        }
    }
</style>
@endsection

@section('content')
<div class="content pt-4" style="margin: 20px;">

    @php
        $esDirectivo = auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isCoordinador());
        $pnfsTexto = $seccion->pnfs->isEmpty()
            ? 'N/D'
            : $seccion->pnfs->pluck('nombre_pnf')->implode(' / ');
        $seccionActiva = $seccion->estaActiva();
        $fechaInicioPeriodo = $seccion->periodoAcademico?->fecha_inicio
            ? \Carbon\Carbon::parse($seccion->periodoAcademico->fecha_inicio)->format('Y-m-d')
            : '';
        $fechaFinPeriodo = $seccion->periodoAcademico?->fecha_fin
            ? \Carbon\Carbon::parse($seccion->periodoAcademico->fecha_fin)->format('Y-m-d')
            : '';
    @endphp

    <!-- TARJETA SUPERIOR: INFORMACIÓN Y ACCIONES DE LA SECCIÓN -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
            <div class="d-flex align-items-start align-items-sm-center">
                <i class="bi bi-easel2-fill me-2 text-primary fs-5 flex-shrink-0 mt-1 mt-sm-0"></i>
                <h4 class="card-title text-dark mb-0 fs-5 lh-sm" style="font-weight: 500;">
                    <strong class="text-dark">{{ $seccion->nombre_seccion }}</strong>
                </h4>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 ms-sm-auto">
                <a href="{{ route('clases.secciones.index') }}" class="btn btn-secondary fw-semibold shadow-sm flex-grow-1 flex-sm-grow-0">
                    <i class="bi bi-arrow-left-circle me-1"></i> Volver al Directorio
                </a>

                @if($esDirectivo && $seccionActiva)
                <button type="button" class="btn btn-primary fw-bold shadow-sm flex-grow-1 flex-sm-grow-0" onclick="abrirModalCrear()">
                    <i class="bi bi-calendar-plus me-1"></i> Programar Clase
                </button>
                <button type="button" class="btn btn-primary fw-bold shadow-sm flex-grow-1 flex-sm-grow-0" onclick="abrirModalGenerarMasivo()">
                    <i class="bi bi-magic me-1"></i> Generación Masiva
                </button>
                @endif
            </div>
        </div>

        <div class="card-body bg-white py-3 py-md-4">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-5">
                    <span class="text-muted d-block small fw-bold"><i class="bi bi-mortarboard-fill me-1"></i> PNF Asociado(s)</span>
                    <span class="fs-6 text-dark fw-semibold">{{ $pnfsTexto }}</span>
                </div>

                <div class="col-6 col-md-4">
                    <span class="text-muted d-block small fw-bold"><i class="bi bi-calendar-range me-1"></i> Período Académico</span>
                    <span class="fs-6 text-dark fw-semibold">
                        @if($seccion->periodoAcademico)
                            {{ \Carbon\Carbon::parse($seccion->periodoAcademico->fecha_inicio)->format('Y') }} - {{ \Carbon\Carbon::parse($seccion->periodoAcademico->fecha_fin)->format('Y') }}
                        @else
                            N/D
                        @endif
                    </span>
                </div>

                <div class="col-6 col-md-3 text-md-end">
                    <span class="text-muted d-block small fw-bold mb-1">Estatus de Sección</span>
                    @if($seccionActiva)
                        <span class="badge bg-success-subtle text-success-emphasis border border-success text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            <i class="bi bi-check-circle-fill me-1"></i> {{ $seccion->estatus_seccion }}
                        </span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            <i class="bi bi-lock-fill me-1"></i> {{ $seccion->estatus_seccion }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-footer bg-light py-2 text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-calendar-check me-1"></i> Cronograma académico de clases de la sección.</span>
            @if(!$seccionActiva)
                <span class="text-danger fw-semibold"><i class="bi bi-info-circle me-1"></i> Sección inactiva (solo lectura)</span>
            @endif
        </div>
    </div>

    <!-- TARJETA PRINCIPAL CON DATATABLE / TARJETAS MÓVILES -->
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between border-bottom gap-2">
            <h4 class="card-title text-dark mb-0 fs-5" style="font-weight: 500;">
                Clases Programadas en esta Sección
            </h4>

            <!-- FILTRO DE ASISTENCIA -->
            <div class="d-flex align-items-center" style="min-width: 260px;">
                <label for="filtro_asistencia" class="form-label me-2 mb-0 fw-bold small text-muted text-nowrap">Filtrar por:</label>
                <select id="filtro_asistencia" class="form-select form-select-sm shadow-sm border-secondary-subtle">
                    <option value="" {{ request('filtro_asistencia') == '' ? 'selected' : '' }}>Todas las clases</option>
                    <option value="registrada" {{ request('filtro_asistencia') == 'registrada' ? 'selected' : '' }}>Asistencia Registrada</option>
                    <option value="pendiente" {{ request('filtro_asistencia') == 'pendiente' ? 'selected' : '' }}>Asistencia Pendiente</option>
                </select>
            </div>
        </div>

        <div class="card-body bg-white p-3 p-md-4">

            <!-- MODO COMPUTADORA (TABLA DATATABLES) -->
            <div class="table-responsive d-none d-md-block">
                {!! $dataTable->table(['class' => 'table table-striped table-hover align-middle w-100', 'style' => 'width:100%;']) !!}
            </div>

            <!-- MODO TELÉFONO (TARJETAS TÁCTILES RESPONSIVE) -->
            <div class="d-block d-md-none">
                @php
                $queryMovil = App\Models\Sesion::query()
                    ->withExists('asistencias')
                    ->where('id_seccion', $seccion->id_seccion)
                    ->orderBy('fecha_sesion', 'desc');

                if (request()->filled('filtro_asistencia')) {
                    $estado = request('filtro_asistencia');
                    if ($estado === 'registrada') {
                        $queryMovil->has('asistencias');
                    } elseif ($estado === 'pendiente') {
                        $queryMovil->doesntHave('asistencias');
                    }
                }

                $sesionesMovil = $queryMovil->get();
                @endphp

                @forelse($sesionesMovil as $sesionItem)
                @php
                $carbonDate = \Carbon\Carbon::parse($sesionItem->fecha_sesion)->locale('es');
                $diaSemana = ucfirst($carbonDate->dayName);
                $diaMes = $carbonDate->format('d');
                $mes = $carbonDate->monthName;
                $anio = $carbonDate->format('Y');
                $formatoFecha = "{$diaSemana}, {$diaMes} de {$mes} del {$anio}";
                @endphp
                <div class="card card-sesion-movil mb-3 shadow-sm p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-dark mb-1">
                                <i class="bi bi-calendar-event text-primary me-1"></i>{{ $formatoFecha }}
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            @if($sesionItem->asistencias_exists)
                            <span class="badge bg-success-subtle text-success-emphasis border border-success text-uppercase fw-bold px-2 py-1" style="font-size: 0.7rem; letter-spacing: 0.4px;">Registrada</span>
                            @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning text-uppercase fw-bold px-2 py-1" style="font-size: 0.7rem; letter-spacing: 0.4px;">Pendiente</span>
                            @endif
                        </div>
                    </div>

                    @if($sesionItem->observacion_sesion && strtolower(trim($sesionItem->observacion_sesion)) !== 'sin observación')
                    <div class="bg-light rounded border border-secondary-subtle p-2 mb-3 small text-secondary obs-movil-preview">
                        <strong class="text-dark"><i class="bi bi-journal-text text-primary me-1"></i>Tema:</strong>
                        <span>{{ $sesionItem->observacion_sesion }}</span>
                    </div>
                    @endif

                    <div class="d-flex gap-2">
                        <a href="{{ route('sesiones.show', $sesionItem->id_sesiones) }}" class="btn btn-primary btn-sm fw-bold flex-grow-1 shadow-sm py-2">
                            <i class="bi bi-check2-square me-1"></i> {{ $seccionActiva ? 'Tomar Asistencia' : 'Ver Asistencia' }}
                        </a>
                        
                        @if($esDirectivo)
                            @can('update', $sesionItem)
                            <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 shadow-sm" onclick="abrirModalEditar({{ json_encode($sesionItem) }})" title="Editar Sesión">
                                <i class="bi bi-pencil"></i>
                            </button>
                            @endcan
                            @can('delete', $sesionItem)
                            <form action="{{ route('sesiones.destroy', $sesionItem->id_sesiones) }}" method="POST" class="d-inline form-eliminar">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-secondary btn-sm px-3 py-2 shadow-sm" title="Anular Sesión">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endcan
                        @endif
                    </div>
                </div>
                @empty
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                    <p class="mb-0">No se encontraron sesiones registradas con los filtros seleccionados.</p>
                </div>
                @endforelse
            </div>

        </div>

        <div class="card-footer bg-light text-muted small py-2">
            Historial de sesiones académicas registradas para la sección {{ $seccion->nombre_seccion }}.
        </div>
    </div>

</div>

<!-- INCLUSIÓN DE MODALES DENTRO DEL CONTENT -->
@include('sesiones.partials.modal_sesion')
@include('sesiones.partials.modal_generar_sesiones_masivo')
@endsection

@push('scripts')
{!! $dataTable->scripts(null, ['type' => 'module']) !!}

<script type="module">
    let flatpickrInstance = null;
    let fechaEditandoActual = null;

    const inputFechaInicial = document.getElementById('modal_fecha_sesion');
    const fechasProgramadasSet = new Set(
        inputFechaInicial ? JSON.parse(inputFechaInicial.dataset.fechasProgramadas || '[]') : []
    );

    const recesosDB = {!! json_encode($periodosRecesos ?? [], JSON_HEX_TAG) !!};

    function construirBloqueosFlatpickr(fechaExcluir = null) {
        const bloqueos = recesosDB.map(receso => ({
            from: String(receso.fecha_inicio_periodo_receso || '').split('T')[0].split(' ')[0],
            to: String(receso.fecha_fin_periodo_receso || '').split('T')[0].split(' ')[0]
        }));

        // Deshabilitar fechas ya programadas en la sección (excepto la de la sesión en edición)
        fechasProgramadasSet.forEach(fechaStr => {
            if (fechaStr && fechaStr !== fechaExcluir) {
                bloqueos.push(fechaStr);
            }
        });

        // Deshabilitar días distintos al miércoles
        bloqueos.push(function(date) {
            return (date.getDay() !== 3);
        });

        return bloqueos;
    }

    function initFlatpickr() {
        if (!flatpickrInstance && typeof window.flatpickr !== 'undefined') {
            const inputFecha = document.getElementById('modal_fecha_sesion');
            if (inputFecha) {
                flatpickrInstance = window.flatpickr(inputFecha, {
                    locale: window.Spanish || 'es',
                    dateFormat: 'Y-m-d',
                    minDate: '{{ $fechaInicioPeriodo }}',
                    maxDate: '{{ $fechaFinPeriodo }}',
                    disable: construirBloqueosFlatpickr(null),
                    allowInput: false,
                    onDayCreate: function(dObj, dStr, fp, dayElem) {
                        const y = dayElem.dateObj.getFullYear();
                        const m = String(dayElem.dateObj.getMonth() + 1).padStart(2, '0');
                        const d = String(dayElem.dateObj.getDate()).padStart(2, '0');
                        const fechaISO = `${y}-${m}-${d}`;

                        const recesoDia = recesosDB.find(r => {
                            const ini = String(r.fecha_inicio_periodo_receso || '').split('T')[0].split(' ')[0];
                            const fin = String(r.fecha_fin_periodo_receso || '').split('T')[0].split(' ')[0];
                            return fechaISO >= ini && fechaISO <= fin;
                        });

                        if (recesoDia && recesoDia.nombre_periodo_receso) {
                            dayElem.title = `Sin actividades: ${recesoDia.nombre_periodo_receso}`;
                        } else if (fechasProgramadasSet.has(fechaISO) && fechaISO !== fechaEditandoActual) {
                            dayElem.title = 'Ya existe una sesión programada para esta sección en esta fecha';
                        }
                    }
                });
            }
        }
        return flatpickrInstance;
    }

    function sincronizarPanelModoGeneracion() {
        const modoSeleccionado = document.querySelector('input[name="modo_generacion"]:checked')?.value;
        const panelMeses = document.getElementById('panelModoMeses');
        if (!panelMeses) return;

        if (modoSeleccionado === 'meses') {
            panelMeses.classList.remove('d-none');
        } else {
            panelMeses.classList.add('d-none');
        }
    }

    function mostrarModal(modalId) {
        const el = document.getElementById(modalId);
        if (!el || !window.bootstrap) return;
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    }

    window.abrirModalCrear = function() {
        fechaEditandoActual = null;

        const titleEl = document.getElementById('modalSesionTitle');
        if (titleEl) {
            titleEl.innerText = 'Programar Sesión de Clase';
        }
        document.getElementById('btnText').innerText = 'Programar Clase';
        document.getElementById('formSesion').reset();
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('formSesion').action = "{{ route('sesiones.store') }}";

        const fp = initFlatpickr();
        if (fp) {
            fp.set('disable', construirBloqueosFlatpickr(null));
            fp.set('clickOpens', true);
            fp.clear();
        }
        document.getElementById('modal_fecha_sesion').removeAttribute('readonly');
        document.getElementById('alertaAsistenciaRegistrada').classList.add('d-none');
        document.getElementById('ayuda_fecha').classList.remove('d-none');

        mostrarModal('modalSesion');
    };

    window.abrirModalEditar = function(sesionData) {
        const sesion = typeof sesionData === 'string' ? JSON.parse(sesionData) : sesionData;
        const fechaLimpia = String(sesion.fecha_sesion || '').split('T')[0].split(' ')[0];
        const tieneAsistencia = Boolean(sesion.tiene_asistencia || sesion.asistencias_exists);

        fechaEditandoActual = fechaLimpia;

        const titleEl = document.getElementById('modalSesionTitle');
        if (titleEl) {
            titleEl.innerText = 'Editar Sesión de Clase';
        }
        document.getElementById('btnText').innerText = 'Actualizar Clase';
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('formSesion').action = `/sesiones/${sesion.id_sesiones}`;

        document.getElementById('modal_observacion_sesion').value = sesion.observacion_sesion || '';

        const fp = initFlatpickr();
        if (fp) {
            fp.set('disable', construirBloqueosFlatpickr(fechaLimpia));
            fp.setDate(fechaLimpia, true);
        } else {
            document.getElementById('modal_fecha_sesion').value = fechaLimpia;
        }

        if (tieneAsistencia) {
            if (fp) fp.set('clickOpens', false);
            document.getElementById('modal_fecha_sesion').setAttribute('readonly', true);
            document.getElementById('alertaAsistenciaRegistrada').classList.remove('d-none');
            document.getElementById('ayuda_fecha').classList.add('d-none');
        } else {
            if (fp) fp.set('clickOpens', true);
            document.getElementById('modal_fecha_sesion').removeAttribute('readonly');
            document.getElementById('alertaAsistenciaRegistrada').classList.add('d-none');
            document.getElementById('ayuda_fecha').classList.remove('d-none');
        }

        mostrarModal('modalSesion');
    };

    window.abrirModalGenerarMasivo = function() {
        const formMasivo = document.getElementById('formGenerarMasivo');
        if (formMasivo) {
            formMasivo.reset();
        }
        sincronizarPanelModoGeneracion();
        if (typeof window.recalcularModalGenerarMasivo === 'function') {
            window.recalcularModalGenerarMasivo();
        }
        mostrarModal('modalGenerarMasivo');
    };

    document.addEventListener('DOMContentLoaded', function() {
        initFlatpickr();

        const filtroSelect = document.getElementById('filtro_asistencia');
        if (filtroSelect) {
            filtroSelect.addEventListener('change', function() {
                const filtro = this.value;
                if (window.innerWidth < 768) {
                    const url = new URL(window.location.href);
                    if (filtro) {
                        url.searchParams.set('filtro_asistencia', filtro);
                    } else {
                        url.searchParams.delete('filtro_asistencia');
                    }
                    window.location.href = url.toString();
                } else if (window.LaravelDataTables && window.LaravelDataTables['sesiones-seccion-table']) {
                    window.LaravelDataTables['sesiones-seccion-table'].draw();
                }
            });
        }

        document.querySelectorAll('input[name="modo_generacion"]').forEach(radio => {
            radio.addEventListener('change', sincronizarPanelModoGeneracion);
        });

        document.getElementById('formSesion')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            const url = form.action;
            const method = document.getElementById('formMethod').value;

            if (method === 'PUT') {
                formData.append('_method', 'PUT');
            }

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(async response => {
                const data = await response.json();
                return { ok: response.ok, status: response.status, body: data };
            })
            .then(res => {
                if (res.ok && res.body.success) {
                    const fechaGuardada = String(formData.get('fecha_sesion') || '').split('T')[0].split(' ')[0];
                    if (method === 'PUT' && fechaEditandoActual && fechaEditandoActual !== fechaGuardada) {
                        fechasProgramadasSet.delete(fechaEditandoActual);
                    }
                    if (fechaGuardada) {
                        fechasProgramadasSet.add(fechaGuardada);
                    }
                    fechaEditandoActual = null;
                    if (flatpickrInstance) {
                        flatpickrInstance.set('disable', construirBloqueosFlatpickr(null));
                    }

                    window.bootstrap?.Modal.getInstance(document.getElementById('modalSesion'))?.hide();
                    window.Swal?.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: res.body.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        if (window.innerWidth >= 768 && window.LaravelDataTables && window.LaravelDataTables['sesiones-seccion-table']) {
                            window.LaravelDataTables['sesiones-seccion-table'].draw();
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    let errorMsg = res.body.message || 'Ocurrió un error de validación.';
                    if (res.body.errors) {
                        errorMsg = Object.values(res.body.errors).flat().join('<br>');
                    }
                    window.Swal?.fire({
                        icon: 'error',
                        title: 'Atención',
                        html: errorMsg
                    });
                }
            })
            .catch(() => {
                window.Swal?.fire({
                    icon: 'error',
                    title: 'Error de comunicación',
                    text: 'Ocurrió un detalle al procesar la respuesta del servidor.'
                });
            });
        });

        document.getElementById('formGenerarMasivo')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            const url = form.action;

            const btn = document.getElementById('btnEjecutarMasivo');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(async response => {
                const data = await response.json();
                return { ok: response.ok, status: response.status, body: data };
            })
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-magic me-1"></i> Generar Sesiones';

                if (res.ok && res.body.success) {
                    const modoGenerado = formData.get('modo_generacion');
                    const mesesEnviados = formData.getAll('meses[]');
                    const omitirPasadas = formData.get('omitir_pasadas') === '1';
                    const hoy = new Date();
                    const hoyAnioMes = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}`;
                    const hoyStr = `${hoyAnioMes}-${String(hoy.getDate()).padStart(2, '0')}`;

                    // Actualizar los miércoles recién programados dentro de cada checkbox de mes
                    document.querySelectorAll('.checkbox-mes-masivo').forEach(chk => {
                        const disponibles = parseInt(chk.dataset.disponibles || chk.dataset.totalHabiles || '0', 10);
                        const seleccionado = (modoGenerado === 'periodo' && disponibles > 0) || mesesEnviados.includes(chk.value);

                        if (seleccionado) {
                            if (chk.dataset.miercoles) {
                                try {
                                    const miercoles = JSON.parse(chk.dataset.miercoles || '[]').map(m => {
                                        if (!m.en_receso && (!omitirPasadas || !m.es_pasada)) {
                                            m.ya_programada = true;
                                        }
                                        return m;
                                    });
                                    chk.dataset.miercoles = JSON.stringify(miercoles);
                                } catch (e) {
                                    // Ignorar si el JSON no es válido
                                }
                            } else if (!chk.disabled && !(omitirPasadas && chk.value < hoyAnioMes)) {
                                chk.defaultChecked = true;
                                chk.checked = true;
                                chk.disabled = true;

                                const card = document.querySelector(`[data-mes-card="${chk.value}"]`);
                                if (card) {
                                    card.classList.remove('bg-white', 'shadow-sm');
                                    card.classList.add('bg-success-subtle', 'bg-opacity-25', 'border-success-subtle');
                                    card.style.cursor = 'not-allowed';

                                    const textoMes = card.querySelector('span.small.fw-semibold');
                                    if (textoMes) {
                                        textoMes.classList.remove('text-dark');
                                        textoMes.classList.add('text-muted');
                                    }
                                }

                                const badge = document.querySelector(`[data-mes-badge="${chk.value}"]`);
                                if (badge) {
                                    badge.innerHTML = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.68rem;" title="Ya existen sesiones registradas para este mes"><i class="bi bi-check-circle-fill me-1"></i>Programado</span>';
                                }
                            }
                        }
                    });

                    // Sincronizar los miércoles recién generados en el calendario de sesión individual
                    const minPeriodo = '{{ $fechaInicioPeriodo }}';
                    const maxPeriodo = '{{ $fechaFinPeriodo }}';

                    const estaEnReceso = (fStr) => recesosDB.some(r => {
                        const ini = String(r.fecha_inicio_periodo_receso || '').split('T')[0].split(' ')[0];
                        const fin = String(r.fecha_fin_periodo_receso || '').split('T')[0].split(' ')[0];
                        return fStr >= ini && fStr <= fin;
                    });

                    const registrarMiercolesEnRango = (inicioStr, finStr) => {
                        if (!inicioStr || !finStr) return;
                        const cur = new Date(`${inicioStr}T00:00:00`);
                        const end = new Date(`${finStr}T00:00:00`);
                        while (cur <= end) {
                            if (cur.getDay() === 3) {
                                const fStr = `${cur.getFullYear()}-${String(cur.getMonth() + 1).padStart(2, '0')}-${String(cur.getDate()).padStart(2, '0')}`;
                                if ((!omitirPasadas || fStr >= hoyStr) && !estaEnReceso(fStr)) {
                                    fechasProgramadasSet.add(fStr);
                                }
                            }
                            cur.setDate(cur.getDate() + 1);
                        }
                    };

                    if (modoGenerado === 'periodo') {
                        registrarMiercolesEnRango(minPeriodo, maxPeriodo);
                    } else if (modoGenerado === 'meses') {
                        mesesEnviados.forEach(ym => {
                            const [anio, mes] = ym.split('-').map(Number);
                            const ultimoDia = new Date(anio, mes, 0).getDate();
                            const iniMes = `${ym}-01` < minPeriodo ? minPeriodo : `${ym}-01`;
                            const finMesRaw = `${ym}-${String(ultimoDia).padStart(2, '0')}`;
                            const finMes = finMesRaw > maxPeriodo ? maxPeriodo : finMesRaw;
                            registrarMiercolesEnRango(iniMes, finMes);
                        });
                    }

                    if (flatpickrInstance) {
                        flatpickrInstance.set('disable', construirBloqueosFlatpickr(null));
                    }

                    // Deshabilitar "Período Académico Completo" porque la sección ya tiene sesiones en el período
                    const radioPeriodo = document.getElementById('modoPeriodo');
                    const radioMeses = document.getElementById('modoMeses');
                    if (radioPeriodo && radioMeses) {
                        radioPeriodo.defaultChecked = false;
                        radioPeriodo.checked = false;
                        radioPeriodo.disabled = true;
                        document.getElementById('cardModoPeriodo')?.classList.add('opacity-75');
                        document.getElementById('badgeModoPeriodo')?.classList.remove('d-none');

                        radioMeses.defaultChecked = true;
                        radioMeses.checked = true;
                        sincronizarPanelModoGeneracion();
                    }

                    // Recalcular estado visual de tarjetas, badges, resumen y botón de envío
                    if (typeof window.recalcularModalGenerarMasivo === 'function') {
                        window.recalcularModalGenerarMasivo();
                    } else {
                        const quedanDisponibles = Array.from(document.querySelectorAll('.checkbox-mes-masivo')).some(chk => !chk.disabled);
                        if (!quedanDisponibles) {
                            btn.disabled = true;
                        }
                    }

                    window.bootstrap?.Modal.getInstance(document.getElementById('modalGenerarMasivo'))?.hide();
                    window.Swal?.fire({
                        icon: 'success',
                        title: '¡Generación Completada!',
                        text: res.body.message,
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        if (window.innerWidth >= 768 && window.LaravelDataTables && window.LaravelDataTables['sesiones-seccion-table']) {
                            window.LaravelDataTables['sesiones-seccion-table'].draw();
                        } else {
                            window.location.reload();
                        }
                    });
                } else {
                    let errorMsg = res.body.message || 'No se pudieron generar las sesiones.';
                    if (res.body.errors) {
                        errorMsg = Object.values(res.body.errors).flat().join('<br>');
                    }
                    window.Swal?.fire({
                        icon: 'error',
                        title: 'Atención',
                        html: errorMsg
                    });
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-magic me-1"></i> Generar Sesiones';
                window.Swal?.fire({
                    icon: 'error',
                    title: 'Error de servidor',
                    text: 'Ocurrió un error inesperado en la red o servidor.'
                });
            });
        });
    });
</script>
@endpush