@if($seccion->estaActiva())
<div class="card border border-warning-subtle shadow-sm mb-4">
    <div class="card-body bg-light rounded p-3">
        <form id="formDocente" action="{{ route('secciones.asignar-profesor', $seccion->id_seccion) }}" method="POST" class="row g-3 align-items-end">
            @csrf
            <div class="{{ $seccion->pnfs->count() > 1 ? 'col-md-6' : 'col-md-10' }}">
                <label class="form-label fw-bold text-dark mb-1">Asignar Docente a la Sección</label>
                <select name="id_profesor" class="form-select select2-profesores" required>
                    <option value="" selected disabled>Buscar profesor disponible (Cédula o Nombre)...</option>
                    @foreach($profesoresDisponibles as $profeDisp)
                    <option value="{{ $profeDisp->id_profesor }}">
                        V-{{ ltrim($profeDisp->user->cedula_users, 'V-') }} — {{ $profeDisp->user->name_users }} {{ $profeDisp->user->last_name_users }} (PNF: {{ $profeDisp->pnf->nombre_pnf ?? 'Sin PNF' }})
                    </option>
                    @endforeach
                </select>
            </div>

            @if($seccion->pnfs->count() > 1)
            <div class="col-md-4">
                <label class="form-label fw-bold text-dark mb-1">Alcance en Sección Multi-PNF</label>
                <select name="alcance_pnf" class="form-select shadow-sm" required>
                    <option value="{{ \App\Models\Seccion::ALCANCE_TODOS_PNF }}" selected>Todos los PNF de la sección</option>
                    <option value="{{ \App\Models\Seccion::ALCANCE_SOLO_PNF_ASIGNADO }}">Únicamente su PNF asignado</option>
                </select>
            </div>
            @endif

            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary shadow-sm">
                    <i class="bi bi-save-fill me-1"></i>Asignar
                </button>
            </div>
        </form>
    </div>
</div>
@else
<div class="alert alert-secondary d-flex align-items-center mb-4 shadow-sm" role="alert">
    <i class="bi bi-lock-fill fs-4 me-2"></i>
    <div>
        <strong>Sección Inactiva:</strong> La asignación de carga docente se encuentra bloqueada.
    </div>
</div>
@endif

<div class="card border shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-dark fs-6">Carga Docente de la Sección</h5>
    </div>
    <div class="card-body bg-white p-3">
        <div class="table-responsive">
            {!! $profesorDataTable->table(['class' => 'table table-hover table-striped align-middle border w-100']) !!}
        </div>
    </div>
</div>