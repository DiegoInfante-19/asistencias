<div class="btn-group" role="group" aria-label="Acciones de cohorte">
    @php
        $periodoInicio = $cohorte->periodoInicio;
    @endphp

    {{-- 1. Botón Ver Secciones del Período de Inicio (si tiene uno asignado) --}}
    @if($periodoInicio)
        <a href="{{ route('estructura.periodos.secciones', $periodoInicio->id_periodo) }}" 
           class="btn btn-outline-secondary" 
           title="Ver Secciones del Período {{ $periodoInicio->nombre_periodo }}">
            <i class="bi bi-eye"></i>
        </a>
    @else
        <button type="button" class="btn btn-outline-secondary opacity-50" disabled title="Sin período de inicio asignado">
            <i class="bi bi-eye"></i>
        </button>
    @endif

    {{-- 2. Botón Editar Cohorte --}}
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

    {{-- 3. Botón Eliminar Cohorte --}}
    <button type="submit"
        form="form-delete-cohorte-{{ $cohorte->id_cohortes }}"
        class="btn btn-outline-secondary"
        title="Eliminar Cohorte">
        <i class="bi bi-trash"></i>
    </button>
</div>

<form id="form-delete-cohorte-{{ $cohorte->id_cohortes }}" action="{{ route('cohortes.destroy', $cohorte->id_cohortes) }}" method="POST" class="d-none">
    @csrf
    @method('DELETE')
</form>