@extends('layouts.admin')

@section('header')
<x-page-header title="Ficha de Profesor" />
@endsection

@section('content')
<div class="content pt-4" style="margin: 20px;">

    <!-- HEADER Y BOTONERA SUPERIOR -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark mb-0">
            <i class="bi bi-person-badge me-2"></i> Detalles Administrativos del Docente
        </h3>
        <div>
            <a href="{{ route('profesores.index') }}" class="btn btn-outline-secondary fw-semibold shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Volver al Listado
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- COLUMNA IZQUIERDA: INFORMACIÓN GENERAL DEL DOCENTE -->
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title text-dark mb-0 fw-bold fs-6">
                        <i class="bi bi-person-vcard text-primary me-2"></i> Información General del Docente
                    </h5>
                </div>
                <div class="card-body bg-white py-4">
                    <div class="mb-3 d-flex gap-2">
                        <span class="badge {{ $user->status_users === 'Activo' ? 'bg-success-subtle text-success-emphasis border border-success' : 'bg-danger-subtle text-danger-emphasis border border-danger' }} text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            {{ $user->status_users }}
                        </span>
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary text-uppercase fw-bold px-3 py-2" style="font-size: 0.72rem; letter-spacing: 0.4px;">
                            Rol: {{ $user->rol->nombre_rol ?? 'Sin Rol Asignado' }}
                        </span>
                    </div>

                    <h3 class="fw-bold text-dark mb-4">
                        {{ $user->name_users }} {{ $user->last_name_users }}
                    </h3>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="text-muted d-block small fw-bold">Cédula de Identidad</span>
                            <span class="fs-5 text-dark fw-semibold">{{ $user->cedula_users }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block small fw-bold">Nombre de Usuario</span>
                            <span class="fs-5 text-dark">{{ $user->username }}</span>
                        </div>
                        
                        <div class="col-12">
                            <hr class="text-muted my-2" style="opacity: 0.15;">
                        </div>

                        <div class="col-md-6">
                            <span class="text-muted d-block small fw-bold">Correo Electrónico</span>
                            <span class="text-dark text-break">{{ $user->email_users }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block small fw-bold">Teléfono de Contacto</span>
                            <span class="text-dark">{{ $user->phone_users ?? 'No registrado' }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light py-2 text-muted small">
                    <span>Datos de identificación del sistema de usuarios.</span>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: CONFIGURACIÓN DE PNF Y NIVEL -->
        @if($user->isProfesor())
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold text-dark">
                    <i class="bi bi-journal-bookmark me-1 text-primary"></i> Configuración de Perfil Académico
                </div>
                <div class="card-body bg-white py-4 d-flex flex-column justify-content-between">
                    <div>
                        @if($user->profesor && $user->profesor->pnf && $user->profesor->nivel_asignado)
                        <div class="alert alert-info border-0 bg-light text-dark py-3 mb-4 shadow-sm">
                            <span class="small text-muted fw-bold d-block mb-1">ASIGNACIÓN ACTUAL:</span>
                            <span class="fs-5 text-primary fw-bold">{{ $user->profesor->pnf->nombre_pnf }}</span>
                            @php
                                $nivelObj = $user->profesor->nivel_asignado;
                                $nivelActual = is_object($nivelObj) ? $nivelObj->value : $nivelObj;
                                $nivelColor = is_object($nivelObj) ? $nivelObj->color() : 'secondary';
                            @endphp
                            <span class="badge bg-{{ $nivelColor }}-subtle text-{{ $nivelColor }}-emphasis border border-{{ $nivelColor }} text-uppercase fw-bold ms-2 px-2 py-1" style="font-size: 0.72rem; letter-spacing: 0.4px;">{{ $nivelActual }}</span>
                            <small class="text-muted d-block mt-2">
                                <i class="bi bi-calendar-event me-1"></i> Asignado el: {{ \Carbon\Carbon::parse($user->profesor->fecha_asignacion_profesor)->format('d/m/Y') }}
                            </small>
                        </div>
                        @else
                        <div class="alert alert-warning border-0 py-3 mb-4 shadow-sm">
                            <i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i>
                            <span class="fw-semibold">Perfil incompleto.</span> Defina el PNF y el Nivel Académico del docente.
                        </div>
                        @endif

                        <form action="{{ route('usuarios.asignar_pnf', $user->id_users) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">PNF Asignado <span class="text-danger">*</span></label>
                                <select class="form-select select2-buscador @error('id_pnf') is-invalid @enderror" name="id_pnf" required>
                                    <option value="" disabled {{ !$user->profesor ? 'selected' : '' }}>Seleccione...</option>
                                    @foreach($pnfs as $pnf)
                                    <option value="{{ $pnf->id_pnf }}" {{ old('id_pnf', $user->profesor?->id_pnf) == $pnf->id_pnf ? 'selected' : '' }}>
                                        {{ $pnf->nombre_pnf }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('id_pnf')
                                    <div class="invalid-feedback d-block fw-bold">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Nivel Académico <span class="text-danger">*</span></label>
                                <select class="form-select select2-buscador @error('nivel_asignado') is-invalid @enderror" name="nivel_asignado" required>
                                    <option value="" disabled {{ !old('nivel_asignado', $nivelActual ?? null) ? 'selected' : '' }}>Seleccione...</option>
                                    @foreach(\App\Enums\NivelAcademico::cases() as $nivel)
                                        <option value="{{ $nivel->value }}" {{ old('nivel_asignado', $nivelActual ?? null) === $nivel->value ? 'selected' : '' }}>
                                            {{ $nivel->value }} — {{ $nivel->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('nivel_asignado')
                                    <div class="invalid-feedback d-block fw-bold">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold small text-muted">Fecha de Asignación <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('fecha_asignacion_profesor') is-invalid @enderror" name="fecha_asignacion_profesor"
                                    value="{{ old('fecha_asignacion_profesor', $user->profesor ? $user->profesor->fecha_asignacion_profesor : date('Y-m-d')) }}" required>
                                @error('fecha_asignacion_profesor')
                                    <div class="invalid-feedback fw-bold">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning fw-bold text-dark py-2 shadow-sm">
                                    <i class="bi bi-save me-1"></i> {{ ($user->profesor && $user->profesor->id_pnf && isset($nivelActual) && $nivelActual) ? 'Actualizar Perfil' : 'Registrar Perfil' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card-footer bg-light py-2 text-muted small">
                    Control de asignación académica del docente.
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@section('styles')
<style>
    .card {
        border: 1px solid #dee2e6 !important;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
        background-color: #ffffff !important;
    }
    .card .card-header {
        background-color: #ffffff !important;
        border-bottom: 1px solid #dee2e6 !important;
    }
    .card .card-footer {
        background-color: #f8f9fa !important;
        border-top: 1px solid #dee2e6 !important;
    }
</style>
@endsection

@push('scripts')
<script type="module">
    $(document).ready(function() {
        $('.select2-buscador').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: 'Seleccione una opción...'
        });
    });
</script>
@endpush