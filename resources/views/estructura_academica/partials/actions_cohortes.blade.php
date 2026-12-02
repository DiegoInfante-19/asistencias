<div class="btn-group" role="group" aria-label="Acciones de cohorte">
    {{-- 1. Botón Editar Cohorte --}}
    <button type="button"
        class="btn btn-outline-secondary"
        data-bs-toggle="modal"
        data-bs-target="#modalEditarCohorte"
        data-id="{{ $cohorte->id_cohortes }}"
        data-numero="{{ $cohorte->numero_cohorte }}"
        data-descripcion="{{ $cohorte->descripcion_cohorte }}"
        data-estatus="{{ $cohorte->estatus_cohorte }}"
        data-periodo-inicio="{{ $cohorte->id_periodo_inicio }}"
        title="Modificar Cohorte">
        <i class="bi bi-pencil"></i>
    </button>

    {{-- 2. Botón Eliminar Cohorte --}}
    <button type="button"
        class="btn btn-outline-secondary btn-delete-record"
        data-form-id="form-delete-cohorte-{{ $cohorte->id_cohortes }}"
        data-entity-name="la cohorte {{ $cohorte->numero_cohorte }}"
        title="Eliminar Cohorte">
        <i class="bi bi-trash"></i>
    </button>
</div>

<form id="form-delete-cohorte-{{ $cohorte->id_cohortes }}" action="{{ route('cohortes.destroy', $cohorte->id_cohortes) }}" method="POST" class="d-none">
    @csrf
    @method('DELETE')
</form>