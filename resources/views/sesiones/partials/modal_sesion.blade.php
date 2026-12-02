@php
    $fechasProgramadasSeccion = isset($seccion)
        ? \App\Models\Sesion::where('id_seccion', $seccion->id_seccion)
            ->pluck('fecha_sesion')
            ->map(fn($f) => \Carbon\Carbon::parse($f)->format('Y-m-d'))
            ->unique()
            ->values()
            ->toArray()
        : [];
@endphp

<!-- Modal Único de Sesión (Crear / Editar) -->
<div class="modal fade" id="modalSesion" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalSesionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            
            <div class="modal-header bg-white border-bottom">
                <h1 class="modal-title fs-5 text-dark" id="modalSesionLabel" style="font-weight: 500;">
                    <i class="bi bi-calendar-plus text-primary me-2"></i><span id="modalSesionTitle">Programar Sesión de Clase</span>
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="formSesion" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                
                {{-- Input oculto obligatorio que envía la sección fija (nunca cambia) --}}
                <input type="hidden" name="id_seccion" id="modal_id_seccion" value="{{ $seccion->id_seccion ?? '' }}">

                <div class="modal-body bg-white p-4">
                    
                    <!-- Alerta de restricción si ya tiene asistencia -->
                    <div id="alertaAsistenciaRegistrada" class="alert alert-warning d-none mb-4 border-0 shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Atención:</strong> Esta sesión ya cuenta con registros de asistencia. Por seguridad institucional, <strong>la fecha de la clase no puede ser modificada</strong>.
                    </div>

                    <div class="row g-3">
                        <!-- 1. Información de la Sección (Estática / Fija e imborrable visualmente) -->
                        <div class="col-12 mb-2">
                            <label class="form-label fw-bold small text-muted text-uppercase">1. Sección Académica</label>
                            <div class="p-2 bg-light border border-secondary-subtle rounded-3 text-dark fw-bold shadow-sm">
                                <i class="bi bi-easel2 text-primary me-1"></i> {{ $seccion->nombre_seccion ?? '' }} — {{ $seccion->pnfs->pluck('nombre_pnf')->implode(' / ') }}
                            </div>
                        </div>

                        <!-- 2. Fecha de la Clase (Flatpickr Local) -->
                        <div class="col-12 mb-2">
                            <label class="form-label fw-bold small text-muted text-uppercase">2. Fecha de la Clase (Solo Miércoles) <span class="text-danger">*</span></label>
                            <input type="text" id="modal_fecha_sesion" class="form-control bg-light border-secondary-subtle shadow-sm" 
                                   name="fecha_sesion" 
                                   placeholder="Seleccione un miércoles..."
                                   data-fechas-programadas='@json($fechasProgramadasSeccion)'
                                   required autocomplete="off">
                            <div class="form-text text-muted small" id="ayuda_fecha">
                                <i class="bi bi-info-circle me-1"></i>Los días distintos al miércoles, feriados/recesos y fechas ya programadas en esta sección aparecen deshabilitados.
                            </div>
                            <div class="invalid-feedback d-block fw-bold" id="error_fecha_sesion"></div>
                        </div>

                        <!-- 3. Observaciones -->
                        <div class="col-12 mb-2">
                            <label class="form-label fw-bold small text-muted text-uppercase">3. Observaciones de Programación <span class="text-muted small fw-normal">(Opcional)</span></label>
                            <textarea class="form-control bg-light border-secondary-subtle shadow-sm" 
                                      name="observacion_sesion" id="modal_observacion_sesion" rows="3" 
                                      placeholder="Ej: Clase de recuperación / Tema planificado"></textarea>
                            <div class="invalid-feedback fw-bold" id="error_observacion_sesion"></div>
                        </div>
                    </div>

                </div>

                <div class="modal-footer bg-white border-top">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary fw-bold shadow-sm" id="btnGuardarSesion">
                        <i class="bi bi-calendar-check-fill me-1"></i> <span id="btnText">Programar Clase</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>