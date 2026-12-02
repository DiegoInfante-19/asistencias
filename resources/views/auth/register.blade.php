@extends('layouts.app')

@section('content')
<div class="d-flex align-items-center justify-content-center min-vh-100 bg-body-secondary py-5">
  <main class="register-box" style="width: 750px; max-width: 95%;">
    
    <!-- Tarjeta Principal con diseño unificado (Ecosystem Card) -->
    <div class="card shadow-sm ecosystem-card">
      <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
        <h1 class="card-title text-dark mb-0 fs-5">
          <b>Registro de Usuario</b>
        </h1>
      </div>

      <div class="card-body bg-white p-4">
        <p class="login-box-msg mb-4 text-muted small">Complete los datos requeridos para registrar una nueva cuenta en el sistema</p>

        <form method="POST" action="{{ route('register') }}" id="registerForm">
          @csrf

          <div class="row g-3">
            <!-- Nombre de Usuario -->
            <div class="col-md-6">
              <label for="username" class="form-label fw-bold small text-muted text-uppercase">Nombre de Usuario <span class="text-danger">*</span></label>
              <input id="username" type="text" name="username" value="{{ old('username') }}" required autocomplete="off" placeholder="este campo es obligatorio"
                  class="form-control bg-light border-secondary-subtle shadow-sm @error('username') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('username')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>

            <!-- Correo Electrónico -->
            <div class="col-md-6">
              <label for="email" class="form-label fw-bold small text-muted text-uppercase">Correo Electrónico <span class="text-danger">*</span></label>
              <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="off" placeholder="este campo es obligatorio"
                  class="form-control bg-light border-secondary-subtle shadow-sm @error('email') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('email')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>
          </div>

          <div class="row g-3 mt-1">
            <!-- Nombres -->
            <div class="col-md-6">
              <label for="name" class="form-label fw-bold small text-muted text-uppercase">Nombres <span class="text-danger">*</span></label>
              <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="off" placeholder="este campo es obligatorio"
                  oninput="this.value = this.value.toUpperCase()"
                  class="form-control bg-light border-secondary-subtle shadow-sm text-uppercase @error('name') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('name')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>

            <!-- Apellidos -->
            <div class="col-md-6">
              <label for="last_name" class="form-label fw-bold small text-muted text-uppercase">Apellidos <span class="text-danger">*</span></label>
              <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required autocomplete="off" placeholder="este campo es obligatorio"
                  oninput="this.value = this.value.toUpperCase()"
                  class="form-control bg-light border-secondary-subtle shadow-sm text-uppercase @error('last_name') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('last_name')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>
          </div>

          <div class="row g-3 mt-1">
            <!-- Cédula de Identidad -->
            <div class="col-md-6">
              <label for="cedula" class="form-label fw-bold small text-muted text-uppercase">Cédula de Identidad <span class="text-danger">*</span></label>
              <input id="cedula" type="text" name="cedula" value="{{ old('cedula') }}" required autocomplete="off" placeholder="este campo es obligatorio"
                  class="form-control bg-light border-secondary-subtle shadow-sm @error('cedula') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('cedula')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>

            <!-- Teléfono -->
            <div class="col-md-6">
              <label for="phone" class="form-label fw-bold small text-muted text-uppercase">Teléfono</label>
              <input id="phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="off" placeholder="este campo es Opcional"
                  class="form-control bg-light border-secondary-subtle shadow-sm @error('phone') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('phone')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>
          </div>

          <div class="row g-3 mt-1 mb-2">
            <!-- Contraseña -->
            <div class="col-md-6">
              <label for="password" class="form-label fw-bold small text-muted text-uppercase">Contraseña <span class="text-danger">*</span></label>
              <input id="password" type="password" name="password" required autocomplete="off" placeholder="este campo es obligatorio"
                  class="form-control bg-light border-secondary-subtle shadow-sm @error('password') is-invalid @enderror">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
              @error('password')
                <div class="invalid-feedback fw-bold">{{ $message }}</div>
              @enderror
            </div>

            <!-- Confirmar Contraseña -->
            <div class="col-md-6">
              <label for="password-confirm" class="form-label fw-bold small text-muted text-uppercase">Confirmar Contraseña <span class="text-danger">*</span></label>
              <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="off" placeholder="este campo es obligatorio"
                  class="form-control bg-light border-secondary-subtle shadow-sm">
              <div class="invalid-feedback dynamic-feedback fw-bold" style="display: none;"></div>
            </div>
          </div>
        </form>

        <div class="text-center mt-3 pt-2 border-top">
          <p class="mb-0 text-muted small fw-semibold">
            ¿Ya tienes una cuenta? <a href="{{ route('login') }}" class="text-decoration-none fw-bold text-primary">Inicia sesión</a>
          </p>
        </div>
      </div>

      <!-- Footer de la Tarjeta con los Botones de Acción -->
      <div class="card-footer bg-light py-3 d-flex justify-content-end gap-2 border-top">
        <a href="{{ route('login') }}" class="btn btn-secondary shadow-sm">
          <i class="bi bi-x-circle me-1"></i> Cancelar
        </a>
        <button type="submit" form="registerForm" class="btn btn-primary fw-bold shadow-sm">
          <i class="bi bi-save-fill me-1"></i> Completar Registro
        </button>
      </div>
    </div>
  </main>
</div>
@endsection

@section('styles')
<style>
    .ecosystem-card {
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.05) !important;
        background-color: #ffffff !important;
        border-radius: 0.5rem !important;
        overflow: hidden !important;
    }

    .ecosystem-card .card-header {
        background-color: #ffffff !important;
        border-top-left-radius: 0.5rem !important;
        border-top-right-radius: 0.5rem !important;
    }

    .ecosystem-card .card-footer {
        background-color: #f8f9fa !important;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom-left-radius: 0.5rem !important;
        border-bottom-right-radius: 0.5rem !important;
    }

    .form-control:focus {
        background-color: #ffffff !important;
        border-color: #86b7fe !important;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
    }
</style>
@endsection

@section('scripts')
<script src="{{ asset('js/core-validations.js') }}" defer></script>
<script src="{{ asset('js/auth-validations.js') }}" defer></script>
@endsection