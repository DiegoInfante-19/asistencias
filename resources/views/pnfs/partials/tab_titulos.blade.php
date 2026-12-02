<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold text-dark mb-0">Títulos de Pregrado y Postgrado Vinculados</h5>
    <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#vincularTituloModal">
        <i class="bi bi-plus-circle me-1"></i> Vincular Nuevo Título
    </button>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle text-center nowrap" style="width: 100%;">
        <thead class="table-light">
            <tr>
                <th style="width: 60px;">#</th>
                <th class="text-start">Título Base (Catálogo)</th>
                <th class="text-start">Nombre de Certificación Específica del PNF</th>
                <th style="width: 120px;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pnf->titulosPnf as $index => $vinculo)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="text-start">
                    @php
                        $colorTramo = ($vinculo->nivel_tramo === 'Ingeniería') ? 'success' : 'primary';
                    @endphp
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary text-uppercase fw-bold px-2 py-1" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            {{ $vinculo->titulo->nivel_academico }}
                        </span>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info text-uppercase fw-bold px-2 py-1" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            {{ $vinculo->titulo->nombre_titulo_base }}
                        </span>
                        <span class="badge bg-{{ $colorTramo }}-subtle text-{{ $colorTramo }}-emphasis border border-{{ $colorTramo }} text-uppercase fw-bold px-2 py-1" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            Tramo: {{ $vinculo->nivel_tramo ?? 'TSU' }}
                        </span>
                    </div>
                </td>
                <td class="text-start fw-semibold text-primary">{{ $vinculo->nombre_titulo_pnf }}</td>
                <td>
                    <div class="btn-group" role="group" aria-label="Acciones de gestión">
                        <button type="button" class="btn btn-outline-secondary" title="Modificar Título del PNF"
                            data-bs-toggle="modal"
                            data-bs-target="#updateTituloModal"
                            data-url="{{ route('pnfs.titulos.update', $vinculo->id_titulos_pnf) }}"
                            data-titulo="{{ $vinculo->id_titulo }}"
                            data-nombre="{{ $vinculo->nombre_titulo_pnf }}"
                            data-tramo="{{ $vinculo->nivel_tramo ?? 'TSU' }}">
                            <i class="bi bi-pencil"></i>
                        </button>

                        <button type="submit" form="form-delete-titulo-{{ $vinculo->id_titulos_pnf }}" class="btn btn-outline-secondary" title="Retirar Título del PNF">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>

                    <form id="form-delete-titulo-{{ $vinculo->id_titulos_pnf }}" action="{{ route('pnfs.titulos.destroy', $vinculo->id_titulos_pnf) }}" method="POST" class="d-none form-desvincular-titulo">
                        @csrf
                        @method('DELETE')
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-muted py-4">
                    <i class="bi bi-info-circle fs-4 d-block mb-2"></i> No hay títulos universitarios asociados a este programa de formación actualmente.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- ==========================================
     MODAL: VINCULAR NUEVO TÍTULO
     ========================================== -->
<div class="modal fade" id="vincularTituloModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom">
                <h1 class="modal-title fs-5 text-dark" style="font-weight: 500;">
                    Vincular Título Base
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white p-4">
                <form id="vincularTituloForm" method="POST" action="{{ route('pnfs.titulos.store', $pnf->id_pnf) }}">
                    @csrf
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Seleccione el Título Base <span class="text-danger">*</span></label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm select2-buscador" name="id_titulo" required>
                            <option value="" selected disabled>Seleccione...</option>
                            @foreach($catalogoTitulos as $cat)
                            <option value="{{ $cat->id_titulos }}">[{{ $cat->nivel_academico }}] - {{ $cat->nombre_titulo_base }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Tramo Académico <span class="text-danger">*</span></label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm" name="nivel_tramo" required>
                            <option value="TSU" selected>TSU (Técnico Superior Universitario / Certificación Inicial)</option>
                            <option value="Ingeniería">Ingeniería / Licenciatura (Tramo Terminal)</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label fw-bold small text-muted text-uppercase">Nombre Específico del Título Impreso <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm" name="nombre_titulo_pnf" placeholder="Ej: Ingeniero en Informática" required autocomplete="off">
                        <div class="form-text small text-muted mt-1">Asigne el nombre literal que tendrá el egresado en su expediente académico.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancelar
                </button>
                <button type="submit" form="vincularTituloForm" class="btn btn-primary fw-bold shadow-sm">
                    <i class="bi bi-save-fill me-1"></i> Asociar Título
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL: MODIFICAR TÍTULO VINCULADO
     ========================================== -->
<div class="modal fade" id="updateTituloModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom">
                <h1 class="modal-title fs-5 text-dark" style="font-weight: 500;">
                    Actualizar Título del PNF
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white p-4">
                <form id="updateTituloForm" method="POST" action="">
                    @csrf 
                    @method('PUT')
                    
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Título Base Asociado <span class="text-danger">*</span></label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm select2-buscador" name="id_titulo" id="edit-titulo-pnf-id" required>
                            <option value="" disabled>Seleccione...</option>
                            @foreach($catalogoTitulos as $cat)
                            <option value="{{ $cat->id_titulos }}">[{{ $cat->nivel_academico }}] - {{ $cat->nombre_titulo_base }}</option>
                            @endforeach
                        </select>
                        <div class="form-text text-danger mt-1"><i class="bi bi-exclamation-triangle-fill"></i> Cambiar el título base afectará reportes estadísticos.</div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Tramo Académico <span class="text-danger">*</span></label>
                        <select class="form-select bg-light border-secondary-subtle shadow-sm" name="nivel_tramo" id="edit-nivel-tramo" required>
                            <option value="TSU">TSU (Técnico Superior Universitario / Certificación Inicial)</option>
                            <option value="Ingeniería">Ingeniería / Licenciatura (Tramo Terminal)</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label fw-bold small text-muted text-uppercase">Nombre Específico del Título Impreso <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm" name="nombre_titulo_pnf" id="edit-nombre-titulo-pnf" required autocomplete="off">
                        <div class="form-text small text-muted mt-1">Este texto se reflejará directamente en los expedientes de los estudiantes actuales.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancelar
                </button>
                <button type="submit" form="updateTituloForm" class="btn btn-warning fw-bold text-dark shadow-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Actualizar Cambios
                </button>
            </div>
        </div>
    </div>
</div>