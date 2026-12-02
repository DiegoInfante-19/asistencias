<div class="btn-group" role="group" aria-label="Acciones de período académico">
    {{-- 1. Botón Ver Secciones del Período --}}
    <a href="{{ route('estructura.periodos.secciones', $periodo->id_periodo) }}"
       class="btn btn-outline-secondary"
       title="Gestionar Secciones del Período">
        <i class="bi bi-eye"></i>
    </a>

    {{-- 2. Botón Editar Período --}}
    <button type="button"
        class="btn btn-outline-secondary"
        data-bs-toggle="modal"
        data-bs-target="#modalEditarPeriodo"
        data-id="{{ $periodo->id_periodo }}"
        data-nombre="{{ $periodo->nombre_periodo }}"
        data-fecha-inicio="{{ $periodo->fecha_inicio?->format('Y-m-d') }}"
        data-fecha-fin="{{ $periodo->fecha_fin?->format('Y-m-d') }}"
        data-estatus="{{ $periodo->estatus_periodo }}"
        title="Editar Período Académico">
        <i class="bi bi-pencil"></i>
    </button>

    {{-- 3. Botón Eliminar Período --}}
    <button type="button"
        class="btn btn-outline-secondary btn-delete-record"
        data-form-id="form-delete-periodo-{{ $periodo->id_periodo }}"
        data-entity-name="el período académico {{ $periodo->nombre_periodo }}"
        title="Eliminar Período Académico">
        <i class="bi bi-trash"></i>
    </button>
</div>

<form id="form-delete-periodo-{{ $periodo->id_periodo }}" action="{{ route('periodos-academicos.destroy', $periodo->id_periodo) }}" method="POST" class="d-none">
    @csrf
    @method('DELETE')
</form>