<!-- ========================================================= -->
<!-- 1. MODAL: NUEVO PERÍODO ACADÉMICO (CON OPCIÓN DE COHORTE) -->
<!-- ========================================================= -->
<div class="modal fade" id="modalNuevoPeriodo" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-calendar-plus text-primary me-2"></i>Aperturar Período Académico
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('periodos-academicos.store') }}" method="POST" id="createPeriodoForm">
                @csrf
                <div class="modal-body bg-white p-4">
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Nombre del Período (Año Escolar) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm fw-semibold" name="nombre_periodo" id="periodo_nombre" required placeholder="Ej: 2026-2027" autocomplete="off">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Fecha de Inicio <span class="text-danger">*</span></label>
                            <input type="date" class="form-control bg-light border-secondary-subtle shadow-sm" name="fecha_inicio" id="periodo_fecha_inicio" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Fecha de Culminación <span class="text-danger">*</span></label>
                            <input type="date" class="form-control bg-light border-secondary-subtle shadow-sm" name="fecha_fin" id="periodo_fecha_fin" required>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Estatus del Período <span class="text-danger">*</span></label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm" name="estatus_periodo" required>
                            <option value="Activo" selected>Activo</option>
                            <option value="Finalizado">Finalizado</option>
                        </select>
                    </div>

                    <!-- INTERRUPTOR OPCIONAL: APERTURAR NUEVA COHORTE -->
                    <div class="border border-secondary-subtle rounded p-3 bg-light">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="crear_cohorte" value="1" id="switch_crear_cohorte">
                            <label class="form-check-label fw-bold small text-dark" for="switch_crear_cohorte">
                                Aperturar también una nueva cohorte en este período
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            Déjelo desmarcado si este año escolar dará continuidad a cohortes anteriores sin abrir una nueva.
                        </small>

                        <div id="panel_nueva_cohorte_periodo" class="mt-3 pt-3 border-top d-none">
                            <input type="hidden" name="numero_cohorte" id="periodo_numero_cohorte_final">
                            <div class="form-group mb-2">
                                <label class="form-label fw-bold small text-muted">Número de la Nueva Cohorte <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" id="periodo_numero_arabe" class="form-control bg-white border-secondary-subtle shadow-sm text-center fw-bold" style="width: 100px;" min="1" max="100" placeholder="Ej: 4" autocomplete="off">
                                    <div class="flex-grow-1 p-2 bg-white border border-secondary-subtle rounded text-center">
                                        <span class="small text-muted d-block" style="font-size: 0.7rem;">Se registrará como:</span>
                                        <span id="periodo_preview_romano" class="fw-bold text-primary small">--- COHORTE</span>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label fw-bold small text-muted">Descripción de la Cohorte</label>
                                <input type="text" class="form-control bg-white border-secondary-subtle shadow-sm" name="descripcion_cohorte" placeholder="Opcional" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button type="submit" id="btnSubmitCreatePeriodo" class="btn btn-primary fw-bold px-4 shadow-sm" disabled>
                        <i class="bi bi-save-fill me-1"></i> Guardar Período
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- 2. MODAL: EDITAR PERÍODO ACADÉMICO                        -->
<!-- ========================================================= -->
<div class="modal fade" id="modalEditarPeriodo" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-pencil-square text-warning me-2"></i>Editar Período Académico
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditarPeriodo" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body bg-white p-4">
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Nombre del Período <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm fw-semibold" name="nombre_periodo" id="edit_periodo_nombre" required autocomplete="off">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Fecha de Inicio <span class="text-danger">*</span></label>
                            <input type="date" class="form-control bg-light border-secondary-subtle shadow-sm" name="fecha_inicio" id="edit_periodo_fecha_inicio" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted">Fecha de Culminación <span class="text-danger">*</span></label>
                            <input type="date" class="form-control bg-light border-secondary-subtle shadow-sm" name="fecha_fin" id="edit_periodo_fecha_fin" required>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label class="form-label fw-bold small text-muted">Estatus del Período <span class="text-danger">*</span></label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm" name="estatus_periodo" id="edit_periodo_estatus" required>
                            <option value="Activo">Activo</option>
                            <option value="Finalizado">Finalizado</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button type="submit" id="btnSubmitEditarPeriodo" class="btn btn-warning fw-bold text-dark px-4 shadow-sm">
                        <i class="bi bi-arrow-repeat me-1"></i> Actualizar Período
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- 3. MODAL: NUEVA COHORTE INDEPENDIENTE                     -->
<!-- ========================================================= -->
<div class="modal fade" id="modalCohorte" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-folder-plus text-primary me-2"></i>Nueva Cohorte
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('cohortes.store') }}" method="POST" id="createCohorteForm">
                @csrf
                <input type="hidden" name="numero_cohorte" id="numero_cohorte_final">
                <div class="modal-body bg-white p-4">
                    <!-- SECCIÓN 1: NÚMERO DE COHORTE -->
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Número de la Cohorte (Ej: 4) <span class="text-danger">*</span></label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" id="input_numero_arabe" class="form-control bg-light border-secondary-subtle shadow-sm text-center fw-bold fs-5" style="width: 110px;" min="1" max="100" required placeholder="Ej: 4" autocomplete="off">
                            <div class="flex-grow-1 p-2 bg-light border border-secondary-subtle rounded text-center">
                                <span class="small text-muted d-block" style="font-size: 0.75rem;">Se guardará como:</span>
                                <span id="preview_romano" class="fw-bold text-primary fs-6">--- COHORTE</span>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: PERÍODO DE INICIO (OPCIONAL) -->
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Período Académico de Inicio (Opcional)</label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm" name="id_periodo_inicio">
                            <option value="">Sin período asignado...</option>
                            @foreach($periodos as $periodoItem)
                                <option value="{{ $periodoItem->id_periodo }}">
                                    {{ $periodoItem->nombre_periodo }} ({{ $periodoItem->estatus_periodo }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted" style="font-size: 0.75rem;">Indica el año escolar en el que ingresó esta cohorte.</small>
                    </div>

                    <!-- SECCIÓN 3: DESCRIPCIÓN -->
                    <div class="form-group mb-2">
                        <label class="form-label fw-bold small text-muted">Descripción</label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm" name="descripcion_cohorte" placeholder="Opcional: Descripción breve de la cohorte" autocomplete="off">
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button type="submit" id="btnSubmitCreateCohorte" class="btn btn-primary fw-bold px-4 shadow-sm" disabled>
                        <i class="bi bi-save-fill me-1"></i> Guardar Cohorte
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- 4. MODAL: ACTUALIZAR COHORTE                              -->
<!-- ========================================================= -->
<div class="modal fade" id="modalEditarCohorte" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-pencil-square text-warning me-2"></i>Editar Cohorte
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditarCohorte" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body bg-white p-4">
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Número de Cohorte <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm" name="numero_cohorte" id="edit_numero_cohorte" required autocomplete="off" placeholder="Ej: III COHORTE">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted">Período Académico de Inicio (Opcional)</label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm" name="id_periodo_inicio" id="edit_id_periodo_inicio">
                            <option value="">Sin período asignado...</option>
                            @foreach($periodos as $periodoItem)
                                <option value="{{ $periodoItem->id_periodo }}">
                                    {{ $periodoItem->nombre_periodo }} ({{ $periodoItem->estatus_periodo }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-2">
                        <label class="form-label fw-bold small text-muted">Descripción</label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm" name="descripcion_cohorte" id="edit_descripcion_cohorte" autocomplete="off" placeholder="Opcional: Descripción breve">
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-3">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button type="submit" id="btnSubmitEditarCohorte" class="btn btn-warning fw-bold text-dark px-4 shadow-sm">
                        <i class="bi bi-arrow-repeat me-1"></i> Actualizar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>