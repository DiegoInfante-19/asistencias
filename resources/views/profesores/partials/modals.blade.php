<!-- ========================================== -->
<!-- MODAL: VER FICHA DEL PROFESOR (SHOW)       -->
<!-- ========================================== -->
<div class="modal fade" id="viewUserModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom">
                <h1 class="modal-title fs-5 text-dark" id="viewUserModalLabel" style="font-weight: 500;">
                    <i class="bi bi-person-badge text-primary me-2"></i> Ficha del Profesor
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-white p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-3 border-bottom gap-3">
                    <div class="d-flex align-items-center">
                        <div class="me-4 text-secondary">
                            <i class="bi bi-person-circle" style="font-size: 5.5rem; line-height: 1;"></i>
                        </div>
                        <div>
                            <div class="fs-3 fw-bold text-dark" id="modal-username"></div>
                            <div class="fs-5 text-primary mb-2" id="modal-email"></div>
                            <div id="modal-status"></div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-tabla shadow-sm">
                            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-tabla shadow-sm">
                            <i class="bi bi-file-earmark-excel me-1"></i> Excel
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-tabla shadow-sm">
                            <i class="bi bi-printer me-1"></i> Imprimir
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-tabla shadow-sm">
                            <i class="bi bi-clipboard me-1"></i> Copiar
                        </button>
                    </div>
                </div>
                <div class="row g-4 text-dark mt-2">
                    <div class="col-md-3">
                        <label class="text-muted small fw-bold text-uppercase">Nombres</label>
                        <div class="fs-5 fw-semibold" id="modal-name"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small fw-bold text-uppercase">Apellidos</label>
                        <div class="fs-5 fw-semibold" id="modal-lastname"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small fw-bold text-uppercase">Cédula</label>
                        <div class="fs-5 fw-semibold" id="modal-cedula"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small fw-bold text-uppercase">Teléfono</label>
                        <div class="fs-5 fw-semibold" id="modal-phone"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: MODIFICAR DATOS DEL PROFESOR        -->
<!-- ========================================== -->
<div class="modal fade" id="editUserModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom text-dark">
                <h1 class="modal-title fs-5" id="editUserModalLabel" style="font-weight: 500;">
                    <i class="bi bi-pencil-square text-warning me-2"></i> Modificar Datos del Profesor
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-white p-4">
                <form id="editUserForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_url" id="edit_url" value="{{ old('edit_url') }}">
                    <div class="row g-4">

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Nombre de Usuario <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('username') is-invalid @enderror" name="username" id="edit-username" value="{{ old('_method') == 'PUT' ? old('username') : '' }}" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email" class="form-control bg-light border-secondary-subtle shadow-sm @error('email_users') is-invalid @enderror" name="email_users" id="edit-email" value="{{ old('_method') == 'PUT' ? old('email_users') : '' }}" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Nombres <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm text-uppercase @error('name_users') is-invalid @enderror" name="name_users" id="edit-name" value="{{ old('_method') == 'PUT' ? old('name_users') : '' }}" oninput="this.value = this.value.toUpperCase()" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Apellidos <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm text-uppercase @error('last_name_users') is-invalid @enderror" name="last_name_users" id="edit-lastname" value="{{ old('_method') == 'PUT' ? old('last_name_users') : '' }}" oninput="this.value = this.value.toUpperCase()" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Cédula <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('cedula_users') is-invalid @enderror" name="cedula_users" id="edit-cedula" value="{{ old('_method') == 'PUT' ? old('cedula_users') : '' }}" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Teléfono</label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('phone_users') is-invalid @enderror" name="phone_users" id="edit-phone" value="{{ old('_method') == 'PUT' ? old('phone_users') : '' }}" autocomplete="off">
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        @if(auth()->user()->isAdmin())
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Estado <span class="text-danger">*</span></label>
                                <select class="form-select bg-light border-secondary-subtle shadow-sm @error('status_users') is-invalid @enderror" name="status_users" id="edit-status" required>
                                    <option value="Activo" {{ old('_method') == 'PUT' && old('status_users') == 'Activo' ? 'selected' : '' }}>Activo</option>
                                    <option value="Inactivo" {{ old('_method') == 'PUT' && old('status_users') == 'Inactivo' ? 'selected' : '' }}>Inactivo</option>
                                    <option value="Suspendido" {{ old('_method') == 'PUT' && old('status_users') == 'Suspendido' ? 'selected' : '' }}>Suspendido</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Rol del Sistema <span class="text-danger">*</span></label>
                                <select class="form-select bg-light border-secondary-subtle shadow-sm @error('id_rol') is-invalid @enderror" name="id_rol" id="edit-rol" required style="color: black;">
                                    <option value="" disabled>Seleccione un rol...</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id_rol }}" {{ old('_method') == 'PUT' && old('id_rol') == $role->id_rol ? 'selected' : '' }}>{{ $role->nombre_rol }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                            </div>
                        @else
                            <input type="hidden" name="id_rol" id="edit-rol" value="{{ App\Models\User::ROLE_PROFESOR }}">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Estado <span class="text-danger">*</span></label>
                                <select class="form-select bg-light border-secondary-subtle shadow-sm @error('status_users') is-invalid @enderror" name="status_users" id="edit-status" required>
                                    <option value="Activo" {{ old('_method') == 'PUT' && old('status_users') == 'Activo' ? 'selected' : '' }}>Activo</option>
                                    <option value="Inactivo" {{ old('_method') == 'PUT' && old('status_users') == 'Inactivo' ? 'selected' : '' }}>Inactivo</option>
                                    <option value="Suspendido" {{ old('_method') == 'PUT' && old('status_users') == 'Suspendido' ? 'selected' : '' }}>Suspendido</option>
                                </select>
                            </div>
                        @endif
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancelar
                </button>
                <button type="submit" form="editUserForm" class="btn btn-warning fw-bold text-dark shadow-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Actualizar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: REGISTRAR PROFESOR / USUARIO        -->
<!-- ========================================== -->
<div class="modal fade" id="createUserModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-white border-bottom">
                <h1 class="modal-title fs-5 text-dark" id="createUserModalLabel" style="font-weight: 500;">
                    <i class="bi bi-person-plus text-success me-2"></i> {{ auth()->user()->isAdmin() ? 'Registrar Usuario' : 'Registrar Profesor' }}
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body bg-white p-4">
                <form id="createUserForm" method="POST" action="{{ route('usuarios.store') }}">
                    @csrf
                    <input type="hidden" name="origen" value="modal">
                    <div class="row g-4">

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Nombre de Usuario <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('username') is-invalid @enderror" name="username" value="{{ old('origen') == 'modal' ? old('username') : '' }}" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email" class="form-control bg-light border-secondary-subtle shadow-sm @error('email_users') is-invalid @enderror" name="email_users" value="{{ old('origen') == 'modal' ? old('email_users') : '' }}" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Nombres <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm text-uppercase @error('name_users') is-invalid @enderror" name="name_users" value="{{ old('origen') == 'modal' ? old('name_users') : '' }}" oninput="this.value = this.value.toUpperCase()" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Apellidos <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm text-uppercase @error('last_name_users') is-invalid @enderror" name="last_name_users" value="{{ old('origen') == 'modal' ? old('last_name_users') : '' }}" oninput="this.value = this.value.toUpperCase()" autocomplete="off" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>

                        @if(auth()->user()->isAdmin())
                            <div class="col-md-4">
                                <label class="form-label fw-bold small text-muted text-uppercase">Cédula <span class="text-danger">*</span></label>
                                <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('cedula_users') is-invalid @enderror" name="cedula_users" value="{{ old('origen') == 'modal' ? old('cedula_users') : '' }}" autocomplete="off" required>
                                <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small text-muted text-uppercase">Teléfono</label>
                                <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('phone_users') is-invalid @enderror" name="phone_users" value="{{ old('origen') == 'modal' ? old('phone_users') : '' }}" autocomplete="off" pattern="^\d{10,11}$">
                                <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small text-muted text-uppercase">Rol del Sistema <span class="text-danger">*</span></label>
                                <select class="form-select bg-light border-secondary-subtle shadow-sm @error('id_rol') is-invalid @enderror" name="id_rol" required style="color: black;">
                                    <option value="" disabled {{ !old('id_rol') ? 'selected' : '' }}>Seleccione un rol...</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id_rol }}" {{ old('origen') == 'modal' && old('id_rol') == $role->id_rol ? 'selected' : '' }}>{{ $role->nombre_rol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="id_rol" value="{{ App\Models\User::ROLE_PROFESOR }}">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Cédula <span class="text-danger">*</span></label>
                                <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('cedula_users') is-invalid @enderror" name="cedula_users" value="{{ old('origen') == 'modal' ? old('cedula_users') : '' }}" autocomplete="off" required>
                                <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Teléfono</label>
                                <input type="text" class="form-control bg-light border-secondary-subtle shadow-sm @error('phone_users') is-invalid @enderror" name="phone_users" value="{{ old('origen') == 'modal' ? old('phone_users') : '' }}" autocomplete="off" pattern="^\d{10,11}$">
                                <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                            </div>
                        @endif

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" class="form-control bg-light border-secondary-subtle shadow-sm @error('password') is-invalid @enderror" name="password" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-muted text-uppercase">Confirmar Contraseña <span class="text-danger">*</span></label>
                            <input type="password" class="form-control bg-light border-secondary-subtle shadow-sm" name="password_confirmation" required>
                            <div class="invalid-feedback dynamic-feedback fw-bold"></div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancelar
                </button>
                <button type="submit" form="createUserForm" class="btn btn-primary fw-bold shadow-sm">
                    <i class="bi bi-save-fill me-1"></i> Guardar Registro
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: CAMBIAR CONTRASEÑA DE USUARIO       -->
<!-- ========================================== -->
<div class="modal fade" id="changePasswordModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white border-bottom text-dark">
                <h1 class="modal-title fs-5" id="changePasswordModalLabel" style="font-weight: 500;">
                    <i class="bi bi-key-fill text-primary me-2"></i> Cambiar Contraseña de Usuario
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-white p-4">
                <form id="changePasswordForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="change_pwd_url" id="change_pwd_url" value="{{ old('change_pwd_url') }}">
                    
                    <div class="mb-4 p-3 bg-light border rounded-3 shadow-sm d-flex align-items-center">
                        <div class="fs-3 text-primary me-3">
                            <i class="bi bi-person-badge-fill"></i>
                        </div>
                        <div>
                            <span class="d-block text-muted small fw-bold text-uppercase">Usuario Seleccionado</span>
                            <span class="fs-6 fw-bold text-dark" id="display-username">Cargando...</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Nueva Contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control bg-light border-secondary-subtle shadow-sm @error('password') is-invalid @enderror" name="password" required autocomplete="new-password">
                        <div class="form-text text-muted small">Mínimo 8 caracteres, al menos una mayúscula, una minúscula, un número y un símbolo.</div>
                        @error('password')
                            <div class="invalid-feedback fw-bold">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Confirmar Nueva Contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control bg-light border-secondary-subtle shadow-sm" name="password_confirmation" required autocomplete="new-password">
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancelar
                </button>
                <button type="submit" form="changePasswordForm" class="btn btn-primary fw-bold shadow-sm">
                    <i class="bi bi-check-circle me-1"></i> Actualizar Contraseña
                </button>
            </div>
        </div>
    </div>
</div>