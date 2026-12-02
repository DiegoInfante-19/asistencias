@extends('layouts.admin')

@section('content')
<div class="content pt-4" style="margin: 20px;">

    <!-- Pestañas Bootstrap limpias -->
    <ul class="nav nav-tabs mb-3" id="estructuraTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold"
                    id="periodos-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#periodos-pane"
                    type="button"
                    role="tab"
                    aria-controls="periodos-pane"
                    aria-selected="true">
                <i class="bi bi-calendar-range text-primary me-1"></i> Períodos Académicos
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold"
                    id="cohortes-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#cohortes-pane"
                    type="button"
                    role="tab"
                    aria-controls="cohortes-pane"
                    aria-selected="false">
                <i class="bi bi-people-fill text-primary me-1"></i> Cohortes
            </button>
        </li>
    </ul>

    <div class="tab-content" id="estructuraTabContent">

        <!-- ========================================== -->
        <!-- PESTAÑA 1: PERÍODOS ACADÉMICOS             -->
        <!-- ========================================== -->
        <div class="tab-pane fade show active" id="periodos-pane" role="tabpanel" aria-labelledby="periodos-tab" tabindex="0">
            <div class="card border shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center">
                    <h5 class="card-title text-dark mb-0 fs-5" style="font-weight: 500;">
                        Períodos Académicos Registrados
                    </h5>
                    <button type="button"
                            class="btn btn-primary shadow-sm ms-auto"
                            data-bs-toggle="modal"
                            data-bs-target="#modalNuevoPeriodo">
                        <i class="bi bi-calendar-plus me-1"></i> Nuevo Período Académico
                    </button>
                </div>

                <div class="card-body bg-white">
                    <div class="table-responsive">
                        {!! $periodosDataTable->table(['class' => 'table table-striped table-hover align-middle w-100 border', 'style' => 'width:100%;']) !!}
                    </div>
                </div>

                <div class="card-footer bg-white text-muted small py-3">
                    Procesamiento en tiempo real activo desde el servidor.
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- PESTAÑA 2: COHORTES                        -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="cohortes-pane" role="tabpanel" aria-labelledby="cohortes-tab" tabindex="0">
            <div class="card border shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center">
                    <h5 class="card-title text-dark mb-0 fs-5" style="font-weight: 500;">
                        Registro de Cohortes
                    </h5>
                    <button type="button"
                            class="btn btn-primary shadow-sm ms-auto"
                            data-bs-toggle="modal"
                            data-bs-target="#modalCohorte">
                        <i class="bi bi-plus-circle me-1"></i> Nueva Cohorte
                    </button>
                </div>

                <div class="card-body bg-white">
                    <div class="table-responsive">
                        {!! $cohortesDataTable->table(['class' => 'table table-striped table-hover align-middle w-100 border', 'style' => 'width:100%;']) !!}
                    </div>
                </div>

                <div class="card-footer bg-white text-muted small py-3">
                    Procesamiento en tiempo real activo desde el servidor.
                </div>
            </div>
        </div>

    </div>
</div>

<!-- MODALES DE PERÍODOS Y COHORTES -->
@include('estructura_academica.partials.modals_cohorte')
@endsection

@section('styles')
<style>
    #estructuraTab .nav-link {
        color: #495057;
    }

    #estructuraTab .nav-link.active {
        color: #0d6efd;
        background-color: #ffffff;
        border-color: #dee2e6 #dee2e6 #ffffff;
    }
</style>
@endsection

@push('scripts')
<script type="module">
    document.addEventListener('DOMContentLoaded', function() {
        // ==========================================
        // 0. PERSISTENCIA DE PESTAÑA ACTIVA + AJUSTE DE DATATABLES
        // ==========================================
        const tabStorageKey = 'activeTab_EstructuraAcademica';
        const savedTab = localStorage.getItem(tabStorageKey);

        if (savedTab) {
            const triggerEl = document.querySelector(`#estructuraTab button[data-bs-target="${savedTab}"]`);
            if (triggerEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Tab(triggerEl).show();
            }
        }

        document.querySelectorAll('#estructuraTab button[data-bs-toggle="tab"]').forEach(button => {
            button.addEventListener('shown.bs.tab', function(e) {
                const target = e.target.getAttribute('data-bs-target');
                localStorage.setItem(tabStorageKey, target);

                if (typeof $ !== 'undefined' && $.fn.DataTable) {
                    if (target === '#cohortes-pane' && $.fn.DataTable.isDataTable('#cohortes-table')) {
                        const dtCohortes = $('#cohortes-table').DataTable();
                        dtCohortes.columns.adjust();
                        if (dtCohortes.responsive) dtCohortes.responsive.recalc();
                    }
                    if (target === '#periodos-pane' && $.fn.DataTable.isDataTable('#periodos-table')) {
                        const dtPeriodos = $('#periodos-table').DataTable();
                        dtPeriodos.columns.adjust();
                        if (dtPeriodos.responsive) dtPeriodos.responsive.recalc();
                    }
                }
            });
        });

        // ==========================================
        // HELPER: CONVERSIÓN A NÚMERO ROMANO
        // ==========================================
        function convertirAResultadoRomano(num) {
            const romanos = [
                { val: 1000, numeral: 'M' }, { val: 900, numeral: 'CM' },
                { val: 500, numeral: 'D' }, { val: 400, numeral: 'CD' },
                { val: 100, numeral: 'C' }, { val: 90, numeral: 'XC' },
                { val: 50, numeral: 'L' }, { val: 40, numeral: 'XL' },
                { val: 10, numeral: 'X' }, { val: 9, numeral: 'IX' },
                { val: 5, numeral: 'V' }, { val: 4, numeral: 'IV' },
                { val: 1, numeral: 'I' }
            ];
            let resultado = '';
            let n = parseInt(num, 10);
            if (isNaN(n) || n <= 0) return '---';
            for (let i = 0; i < romanos.length; i++) {
                while (n >= romanos[i].val) {
                    resultado += romanos[i].numeral;
                    n -= romanos[i].val;
                }
            }
            return resultado;
        }

        // ==========================================
        // HELPER: VALIDACIÓN DE FORMULARIOS EN MODALES
        // ==========================================
        function vincularValidacionModal(formId, submitBtnId) {
            const form = document.getElementById(formId);
            const submitBtn = document.getElementById(submitBtnId);
            if (!form || !submitBtn) return () => {};

            function verificar() {
                const camposRequeridos = form.querySelectorAll('input[required]:not([type="hidden"]), select[required], textarea[required]');
                let valido = true;

                camposRequeridos.forEach(campo => {
                    if (campo.disabled) return;
                    const valor = (campo.value || '').trim();
                    if (valor === '') {
                        valido = false;
                    }
                    if (campo.type === 'number') {
                        const num = parseInt(valor, 10);
                        if (isNaN(num) || num < 1) valido = false;
                    }
                });

                submitBtn.disabled = !valido;
            }

            form.addEventListener('input', verificar);
            form.addEventListener('change', verificar);
            verificar();

            return verificar;
        }

        const validarCreatePeriodo = vincularValidacionModal('createPeriodoForm', 'btnSubmitCreatePeriodo');
        const validarEditarPeriodo = vincularValidacionModal('formEditarPeriodo', 'btnSubmitEditarPeriodo');
        const validarCreateCohorte = vincularValidacionModal('createCohorteForm', 'btnSubmitCreateCohorte');
        const validarEditarCohorte = vincularValidacionModal('formEditarCohorte', 'btnSubmitEditarCohorte');

        // ==========================================
        // 1. MODAL NUEVO PERÍODO ACADÉMICO (CON OPCIÓN DE COHORTE)
        // ==========================================
        const modalNuevoPeriodo = document.getElementById('modalNuevoPeriodo');
        const switchCrearCohorte = document.getElementById('switch_crear_cohorte');
        const panelNuevaCohortePeriodo = document.getElementById('panel_nueva_cohorte_periodo');
        const inputPeriodoArabe = document.getElementById('periodo_numero_arabe');
        const previewPeriodoRomano = document.getElementById('periodo_preview_romano');
        const hiddenPeriodoRomano = document.getElementById('periodo_numero_cohorte_final');
        const periodoFechaInicio = document.getElementById('periodo_fecha_inicio');
        const periodoFechaFin = document.getElementById('periodo_fecha_fin');
        const periodoNombre = document.getElementById('periodo_nombre');

        if (periodoFechaInicio && periodoFechaFin && periodoNombre) {
            function sugerirNombrePeriodo() {
                if (periodoFechaInicio.value && periodoFechaFin.value) {
                    const y1 = periodoFechaInicio.value.substring(0, 4);
                    const y2 = periodoFechaFin.value.substring(0, 4);
                    if (y1 && y2 && !periodoNombre.dataset.editadoManual) {
                        periodoNombre.value = `${y1}-${y2}`;
                    }
                }
                validarCreatePeriodo();
            }

            periodoNombre.addEventListener('input', () => {
                periodoNombre.dataset.editadoManual = periodoNombre.value.trim() !== '' ? '1' : '';
            });
            periodoFechaInicio.addEventListener('change', sugerirNombrePeriodo);
            periodoFechaFin.addEventListener('change', sugerirNombrePeriodo);
        }

        function resetearSubpanelCohortePeriodo() {
            if (panelNuevaCohortePeriodo) panelNuevaCohortePeriodo.classList.add('d-none');
            if (inputPeriodoArabe) {
                inputPeriodoArabe.removeAttribute('required');
                inputPeriodoArabe.value = '';
            }
            if (previewPeriodoRomano) previewPeriodoRomano.textContent = '--- COHORTE';
            if (hiddenPeriodoRomano) {
                hiddenPeriodoRomano.removeAttribute('required');
                hiddenPeriodoRomano.value = '';
            }
        }

        if (switchCrearCohorte && panelNuevaCohortePeriodo) {
            switchCrearCohorte.addEventListener('change', function() {
                if (this.checked) {
                    panelNuevaCohortePeriodo.classList.remove('d-none');
                    if (inputPeriodoArabe) inputPeriodoArabe.setAttribute('required', 'required');
                } else {
                    resetearSubpanelCohortePeriodo();
                }
                validarCreatePeriodo();
            });
        }

        if (inputPeriodoArabe) {
            inputPeriodoArabe.addEventListener('input', function() {
                const num = parseInt(this.value, 10);
                if (num && num > 0) {
                    const textoFinal = convertirAResultadoRomano(num) + ' COHORTE';
                    previewPeriodoRomano.textContent = textoFinal;
                    hiddenPeriodoRomano.value = textoFinal;
                } else {
                    previewPeriodoRomano.textContent = '--- COHORTE';
                    hiddenPeriodoRomano.value = '';
                }
                validarCreatePeriodo();
            });
        }

        if (modalNuevoPeriodo) {
            modalNuevoPeriodo.addEventListener('hidden.bs.modal', function() {
                if (periodoNombre) delete periodoNombre.dataset.editadoManual;
                resetearSubpanelCohortePeriodo();
                validarCreatePeriodo();
            });
        }

        // ==========================================
        // 2. RELLENO MODAL EDITAR PERÍODO ACADÉMICO
        // ==========================================
        const modalEditarPeriodo = document.getElementById('modalEditarPeriodo');
        if (modalEditarPeriodo) {
            modalEditarPeriodo.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');

                document.getElementById('edit_periodo_nombre').value = button.getAttribute('data-nombre') || '';
                document.getElementById('edit_periodo_fecha_inicio').value = button.getAttribute('data-fecha-inicio') || '';
                document.getElementById('edit_periodo_fecha_fin').value = button.getAttribute('data-fecha-fin') || '';
                document.getElementById('edit_periodo_estatus').value = button.getAttribute('data-estatus') || 'Activo';

                document.getElementById('formEditarPeriodo').action = `/periodos-academicos/${id}`;
                validarEditarPeriodo();
            });
        }

        // ==========================================
        // 3. MODAL CREAR COHORTE INDEPENDIENTE
        // ==========================================
        const modalCohorte = document.getElementById('modalCohorte');
        const inputArabe = document.getElementById('input_numero_arabe');
        if (inputArabe) {
            const previewRomano = document.getElementById('preview_romano');
            const inputRomanoFinal = document.getElementById('numero_cohorte_final');

            function actualizarValoresCohorte() {
                const num = parseInt(inputArabe.value, 10);
                if (num && num > 0) {
                    const textoFinal = convertirAResultadoRomano(num) + ' COHORTE';
                    previewRomano.textContent = textoFinal;
                    inputRomanoFinal.value = textoFinal;
                } else {
                    previewRomano.textContent = '--- COHORTE';
                    inputRomanoFinal.value = '';
                }
                validarCreateCohorte();
            }

            inputArabe.addEventListener('input', actualizarValoresCohorte);
            inputArabe.addEventListener('change', actualizarValoresCohorte);

            if (modalCohorte) {
                modalCohorte.addEventListener('hidden.bs.modal', function() {
                    previewRomano.textContent = '--- COHORTE';
                    inputRomanoFinal.value = '';
                    validarCreateCohorte();
                });
            }
        }

        // ==========================================
        // 4. RELLENO DINÁMICO MODAL EDITAR COHORTE
        // ==========================================
        const modalEditarCohorte = document.getElementById('modalEditarCohorte');
        if (modalEditarCohorte) {
            modalEditarCohorte.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;

                const numero = button.getAttribute('data-numero');
                const descripcion = button.getAttribute('data-descripcion');
                const estatus = button.getAttribute('data-estatus');
                const periodoInicioId = button.getAttribute('data-periodo-inicio');
                const id = button.getAttribute('data-id');

                document.getElementById('edit_numero_cohorte').value = numero || '';
                document.getElementById('edit_descripcion_cohorte').value = descripcion || '';
                document.getElementById('edit_estatus_cohorte').value = estatus || 'Activo';
                document.getElementById('edit_id_periodo_inicio').value = periodoInicioId || '';

                document.getElementById('formEditarCohorte').action = `/cohortes/${id}`;
                validarEditarCohorte();
            });
        }
    });
</script>

<script src="{{ asset('js/core-validations.js') }}" defer></script>
<script src="{{ asset('js/admin-validations.js') }}" defer></script>

<!-- Renderizado de ambos scripts Yajra DataTable -->
{!! $periodosDataTable->scripts(null, ['type' => 'module']) !!}
{!! $cohortesDataTable->scripts(null, ['type' => 'module']) !!}
@endpush