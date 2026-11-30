@extends('layouts.admin')
@section('title', 'Empleados')

@section('content')
<div class="container-fluid">
    <div class="row mb-3 mt-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1"><i class="fa-solid fa-users me-2 text-primary"></i>Empleados</h4>
                    <p class="text-muted mb-0">Gestión del personal</p>
                </div>
                <div class="d-flex gap-2">
                    @can('empleados.exportar')
                    <button class="btn btn-outline-success" onclick="exportarEmpleados()">
                        <i class="fa-solid fa-file-export me-1"></i> Exportar
                    </button>
                    @else
                    <button class="btn btn-outline-success" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;">
                        <i class="fa-solid fa-file-export me-1"></i> Exportar
                    </button>
                    @endcan
                    @can('empleados.importar')
                    <button class="btn btn-outline-secondary" onclick="openImportEmpleados()">
                        <i class="fa-solid fa-file-import me-1"></i> Importar
                    </button>
                    @else
                    <button class="btn btn-outline-secondary" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;">
                        <i class="fa-solid fa-file-import me-1"></i> Importar
                    </button>
                    @endcan
                    @can('empleados.crear')
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#empleadoModal" onclick="resetForm()">
                        <i class="fa-solid fa-plus me-1"></i> Nuevo Empleado
                    </button>
                    @else
                    <button class="btn btn-primary" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;">
                        <i class="fa-solid fa-plus me-1"></i> Nuevo Empleado
                    </button>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card mb-3 shadow-lg border-0">
        <div class="card-body p-2">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label form-label-sm mb-1">Buscar</label>
                    <input type="text" class="form-control form-control-sm" id="filterSearch" placeholder="Nombre, cédula, email...">
                </div>
                @if(auth()->user()->admin_tenant)
                <div class="col-md-2">
                    <label class="form-label form-label-sm mb-1">Empresa</label>
                    <select class="form-select form-select-sm" id="filterEmpresa">
                        <option value="">Todas las empresas</option>
                    </select>
                </div>
                @endif
                <div class="col-md-2">
                    <label class="form-label form-label-sm mb-1">Departamento</label>
                    <select class="form-select form-select-sm" id="filterDepto">
                        <option value="">Todos los deptos.</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label form-label-sm mb-1">Sede</label>
                    <select class="form-select form-select-sm" id="filterSede">
                        <option value="">Todas las sedes</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label form-label-sm mb-1">Estado</label>
                    <select class="form-select form-select-sm" id="filterEstado">
                        <option value="">Todos</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex align-items-end gap-2">
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#filtrosExtra" title="Más filtros">
                        <i class="fa-solid fa-sliders"></i>
                    </button>
                    <button class="btn btn-sm btn-primary" onclick="loadEmpleados()">
                        <i class="fa-solid fa-search me-1"></i> Filtrar
                    </button>
                    <button class="btn btn-sm btn-secondary" onclick="limpiarFiltros()">
                        <i class="fa-solid fa-xmark me-1"></i> Limpiar
                    </button>
                </div>
            </div>
            <div class="collapse mt-2" id="filtrosExtra">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label form-label-sm mb-1">Cargo</label>
                        <select class="form-select form-select-sm" id="filterCargo">
                            <option value="">Todos los cargos</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label form-label-sm mb-1">Horario</label>
                        <select class="form-select form-select-sm" id="filterHorario">
                            <option value="">Todos los horarios</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label form-label-sm mb-1">Empleador</label>
                        <select class="form-select form-select-sm" id="filterEmpleador">
                            <option value="">Todos los empleadores</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label form-label-sm mb-1">Líder</label>
                        <select class="form-select form-select-sm" id="filterLider">
                            <option value="">Todos los líderes</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="card shadow-lg border-0">
        <div class="card-body p-0">
            <table class="table table-hover mb-0 w-100" id="empleadosTable">
                <thead class="table-light">
                    <tr>
                        <th class="col-emp-codigo">Código</th>
                        <th class="col-emp-nombre">Nombre</th>
                        <th class="col-emp-cedula">Cédula</th>
                        <th class="col-emp-email">Email</th>
                        <th class="col-emp-telefono">Teléfono</th>
                        @if(auth()->user()->admin_tenant)
                        <th class="col-emp-empresa">Empresa</th>
                        @endif
                        <th class="col-emp-rol">Rol</th>
                        <th class="col-emp-cargo">Cargo / Departamento</th>
                        <th class="col-emp-sede">Sede</th>
                        <th class="col-emp-horario">Horario</th>
                        <th class="col-emp-empleador">Empleador</th>
                        <th class="col-emp-lider">Líder</th>
                        <th class="col-emp-centro-costo">Centro de costo</th>
                        <th class="col-emp-ruta">Ruta</th>
                        <th class="col-emp-estado">Estado</th>
                        <th class="col-emp-rostros">Rostros</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="empleadosTbody">
                    <tr id="trLoadingEmp">
                        <td colspan="17" class="text-center py-5">
                            <div class="spinner-border text-primary" role="status" style="width:2rem;height:2rem;"></div>
                            <p class="text-muted mt-2 mb-0 small">Cargando empleados...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Botón flotante para visibilidad de columnas --}}
<div id="colVisBtnEmp" title="Mostrar / ocultar columnas"
     style="position:fixed;bottom:106px;right:20px;z-index:1055;cursor:pointer;
            width:48px;height:48px;border-radius:50%;background:#1ab394;
            display:flex;align-items:center;justify-content:center;
            box-shadow:0 4px 14px rgba(0,0,0,.25);transition:background .2s;"
     onmouseenter="this.style.background='#17a07d'" onmouseleave="this.style.background='#1ab394'"
     onclick="toggleColVisPanelEmp()">
    <i class="ti ti-settings text-white" style="font-size:22px;"></i>
</div>

<div id="colVisPanelEmp"
     style="display:none;position:fixed;bottom:166px;right:20px;z-index:1056;
            background:#fff;border-radius:10px;box-shadow:0 6px 24px rgba(0,0,0,.18);
            min-width:220px;padding:14px 16px;">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="fw-semibold small">Columnas visibles</span>
        <button class="btn btn-link btn-sm p-0 text-muted" onclick="toggleColVisPanelEmp()">
            <i class="ti ti-x"></i>
        </button>
    </div>
    <div id="colVisChecksEmp"></div>
    <div class="mt-2 pt-2 border-top d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary flex-fill" onclick="colVisEmpTodos(true)">Todos</button>
        <button class="btn btn-sm btn-outline-secondary flex-fill" onclick="colVisEmpTodos(false)">Ninguno</button>
    </div>
</div>

<div class="modal fade" id="empleadoModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="empleadoModalTitle">Nuevo Empleado</h5>
                <span id="conteoUsuariosBadge" class="badge bg-info ms-2 d-none"></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <div id="empleadoModalLoader" class="d-none text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="text-muted mt-2 small">Cargando datos...</div>
                </div>
                <form id="empleadoForm">
                    <input type="hidden" id="empleadoId">

                    {{-- Fila superior: foto + empresa (admin_tenant) --}}
                    <div class="row align-items-center mb-3">
                        <div class="col-auto">
                            <div id="empFotoPerfilRow" class="d-none d-flex align-items-center gap-3">
                                <div id="empFotoAvatar" style="width:64px;height:64px;border-radius:50%;background:#e9ecef;display:flex;align-items:center;justify-content:center;color:#adb5bd;font-size:28px;flex-shrink:0;">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                                <img id="empFotoImg" src="" alt="Foto" style="display:none;width:64px;height:64px;object-fit:cover;border-radius:50%;border:3px solid #1ab394;flex-shrink:0;">
                                <div class="d-flex flex-column gap-1">
                                    <label class="form-label mb-0 small fw-semibold">Foto de perfil</label>
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="file" id="empFotoInput" accept="image/*" class="form-control form-control-sm" style="max-width:200px" onchange="empPrevisualizarFoto(this)">
                                        <button type="button" id="empBtnEliminarFoto" class="btn btn-sm btn-outline-danger" onclick="empEliminarFoto()" title="Eliminar foto">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                        <button type="button" id="empBtnGuardarFoto" class="btn btn-sm btn-success d-none" onclick="empGuardarFoto()">
                                            <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if(auth()->user()->admin_tenant)
                        <div class="col">
                            <label class="form-label mb-1">Empresa <span class="text-danger">*</span></label>
                            <select id="empEmpresaId" class="form-select form-select-sm" required>
                                <option value="">— Seleccionar empresa —</option>
                            </select>
                        </div>
                        @endif
                    </div>

                    {{-- Sección: Datos personales --}}
                    <div class="border-start border-primary border-3 ps-2 mb-2">
                        <span class="text-primary fw-semibold small text-uppercase">Datos personales</span>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label mb-1">Cédula <span class="text-danger">*</span></label>
                            <input type="text" id="empCedula" class="form-control form-control-sm" required placeholder="Ej: 1234567890" inputmode="numeric">
                        </div>
                        <div class="col-md-4" id="empCodigoRow" style="display:none">
                            <label class="form-label mb-1">Código Empleado</label>
                            <input type="text" id="empCodigo" class="form-control form-control-sm" readonly style="background-color:#f8f9fa;font-weight:600;">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Teléfono</label>
                            <input type="text" id="empTelefono" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Nombre completo</label>
                            <input type="text" id="empName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Email <span class="text-danger">*</span></label>
                            <input type="email" id="empEmail" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Contraseña <small class="text-muted">(vacío = mantener)</small></label>
                            <input type="password" id="empPassword" class="form-control form-control-sm" minlength="6">
                        </div>
                    </div>

                    {{-- Sección: Organización --}}
                    <div class="border-start border-primary border-3 ps-2 mb-2">
                        <span class="text-primary fw-semibold small text-uppercase">Organización</span>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label mb-1">Departamento</label>
                            <select id="empDepartamento" class="form-select form-select-sm">
                                <option value="">— Sin departamento —</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Cargo</label>
                            <select id="empCargo" class="form-select form-select-sm">
                                <option value="">— Sin cargo —</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Horario <span class="text-danger">*</span></label>
                            <select id="empHorario" class="form-select form-select-sm" required>
                                <option value="">— Seleccionar horario —</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Empleador</label>
                            <select id="empEmpleador" class="form-select form-select-sm">
                                <option value="">— Sin empleador —</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Líder</label>
                            <select id="empLider" class="form-select form-select-sm">
                                <option value="">— Sin líder —</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Centro de costo</label>
                            <input type="text" id="empCentroCosto" class="form-control form-control-sm" placeholder="Ej: CC-001">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Ruta</label>
                            <input type="text" id="empRuta" class="form-control form-control-sm" placeholder="Ej: Ruta Norte">
                        </div>
                    </div>

                    {{-- Sección: Acceso y sedes --}}
                    <div class="border-start border-primary border-3 ps-2 mb-2">
                        <span class="text-primary fw-semibold small text-uppercase">Acceso y sedes</span>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label mb-1">Rol</label>
                            <select id="empRole" class="form-select form-select-sm" @cannot('empleados.editar') disabled @endcannot>
                                <option value="">— Sin rol —</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex flex-column justify-content-end pb-1 gap-2">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="empActivo" checked>
                                <label class="form-check-label small" for="empActivo">Activo</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="empVerTodos" role="switch">
                                <label class="form-check-label small" for="empVerTodos">
                                    Ver todos
                                    <i class="fa-solid fa-circle-info text-muted ms-1" style="font-size:11px;" title="Acceso a toda la empresa sin filtro de líder"></i>
                                </label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="empMarcacionGlobal" role="switch">
                                <label class="form-check-label small" for="empMarcacionGlobal">
                                    Marcación global
                                    <i class="fa-solid fa-circle-info text-muted ms-1" style="font-size:11px;" title="Permite marcar asistencia desde cualquier ubicación en sedes habilitadas"></i>
                                </label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="empEliminaRegistro" role="switch">
                                <label class="form-check-label small" for="empEliminaRegistro">
                                    Elimina registro
                                    <i class="fa-solid fa-circle-info text-muted ms-1" style="font-size:11px;" title="Permite eliminar registros de asistencia desde el resumen"></i>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Sedes asignadas</label>
                            <div id="empSedesContainer" class="border rounded p-2" style="min-height:36px; max-height:100px; overflow-y:auto; background:#fff;">
                                <span class="text-muted small" id="empSedesVacio">Sin sedes disponibles</span>
                            </div>
                        </div>
                    </div>

                    {{-- Tratamiento de datos --}}
                    <div class="col-12 d-none" id="empTratamientoInfo">
                        <div id="empTratamientoAlert" class="alert d-flex align-items-start gap-2 py-2 px-3 mb-2" role="alert">
                            <span id="empTratamientoIcon" class="fs-5"></span>
                            <div>
                                <div class="fw-semibold small" id="empTratamientoTitulo"></div>
                                <div class="small text-muted" id="empTratamientoDetalle"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-1">
                        <small class="text-muted">Los permisos se gestionan desde <strong>Roles y Permisos</strong>.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnGuardarEmpleado" class="btn btn-primary btn-sm" onclick="saveEmpleado()">Guardar</button>
            </div>
        </div>
    </div>
</div>
{{-- Modal Import Empleados --}}
<div class="modal fade" id="importEmpleadosModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-file-import me-2"></i>Importar Empleados</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">
                    El archivo debe seguir la plantilla. Si el <strong>email ya existe</strong> el empleado se <strong>actualiza</strong>; si no existe se <strong>crea</strong>.<br>
                    La hoja <em>Listas</em> contiene los valores válidos para los campos con desplegable.
                </p>
                @if(auth()->user()->admin_tenant)
                <div class="mb-3">
                    <label class="form-label">Empresa <span class="text-danger">*</span></label>
                    <select id="importEmpresaId" class="form-select form-select-sm">
                        <option value="">— Seleccionar empresa —</option>
                        @foreach($empresas as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="mb-3">
                    <a id="importEmpleadosTemplateLink" href="{{ route('admin.empleados.template') }}"
                        class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-download me-1"></i> Descargar plantilla Excel
                    </a>
                </div>
                <div class="mb-0">
                    <label class="form-label">Archivo Excel <span class="text-danger">*</span></label>
                    <input type="file" id="importEmpleadosFile" class="form-control" accept=".xlsx,.xls,.csv">
                </div>
                <div id="importEmpleadosResult" class="mt-3" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" id="importEmpleadosCancelBtn" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="importEmpleadosSubmitBtn" class="btn btn-primary" onclick="ejecutarImportEmpleados()">
                    <i class="fa-solid fa-file-import me-1"></i> Importar
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Rostros --}}
<div class="modal fade" id="rostrosModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-face-smile me-2 text-primary"></i>Rostros registrados — <span id="rostrosNombre"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="rostrosContent" class="text-center text-muted py-3">Cargando...</div>
            </div>
        </div>
    </div>
</div>
{{-- Modal Foto de Perfil --}}
<div class="modal fade" id="fotoPerfilModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-camera me-2 text-success"></i>Foto de perfil — <span id="fotoPerfilNombre"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div id="fotoPerfilPreview" class="mb-3">
                    <span id="fotoPerfilAvatar" style="display:inline-flex;align-items:center;justify-content:center;width:120px;height:120px;border-radius:50%;background:#e9ecef;color:#adb5bd;font-size:48px;">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <img id="fotoPerfilImg" src="" alt="Foto" style="display:none;width:120px;height:120px;object-fit:cover;border-radius:50%;border:3px solid #1ab394;">
                </div>
                <input type="file" id="fotoPerfilInput" accept="image/*" class="form-control form-control-sm mb-2" onchange="previsualizarFoto(this)">
                <button id="btnEliminarFoto" class="btn btn-sm btn-outline-danger mt-1 d-none" onclick="eliminarFotoPerfil()">
                    <i class="fa-solid fa-trash me-1"></i> Eliminar foto
                </button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success btn-sm" id="btnGuardarFoto" onclick="guardarFotoPerfil()" disabled>
                    <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>
{{-- Modal previsualización foto de perfil --}}
<div class="modal fade" id="modalFotoPerfilEmp" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="modalFotoPerfilEmpNombre"></h6>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 text-center">
                <img id="modalFotoPerfilEmpImg" src="" alt="Foto de perfil"
                     style="width:100%;max-width:260px;border-radius:12px;object-fit:cover;">
            </div>
        </div>
    </div>
</div>
{{-- Modal Log Empleado --}}
<div class="modal fade" id="modalLogEmpleado" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-clock-rotate-left me-2"></i>Historial de cambios</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div id="logEmpleadoSpinner" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
                <div id="logEmpleadoContent" class="d-none">
                    <div class="card border mb-0">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:130px">Fecha</th>
                                            <th style="width:80px">Evento</th>
                                            <th style="width:140px">Usuario</th>
                                            <th>Campo</th>
                                            <th>Anterior</th>
                                            <th>Nuevo</th>
                                        </tr>
                                    </thead>
                                    <tbody id="logEmpleadoTbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div id="logEmpleadoVacio" class="text-center text-muted py-4 d-none">Sin registros de cambios.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<style>
div.dataTables_wrapper div.dataTables_length,
div.dataTables_wrapper div.dataTables_filter {
    padding: 12px 16px 0;
}
div.dataTables_wrapper div.dataTables_info,
div.dataTables_wrapper div.dataTables_paginate {
    padding: 10px 16px 12px;
    border-top: 1px solid #e9ecef;
}
div.dataTables_wrapper div.dataTables_length label,
div.dataTables_wrapper div.dataTables_filter label {
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 8px;
}
div.dataTables_wrapper div.dataTables_info {
    font-size: 13px;
    color: #6c757d;
}
#empleadosTable th, #empleadosTable td {
    font-size: 13px;
    vertical-align: middle;
    white-space: nowrap;
}
</style>
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>

const csrfToken     = '{{ csrf_token() }}';
const isAdminTenant = {{ auth()->user()->admin_tenant ? 'true' : 'false' }};
const isLider       = {{ \App\Models\User::where('lider_id', auth()->id())->exists() ? 'true' : 'false' }};
const verTodos      = {{ auth()->user()->ver_todos ? 'true' : 'false' }};
const myUserId      = {{ auth()->id() }};
const canDeleteEmpleado   = {{ auth()->user()->can('empleados.eliminar') ? 'true' : 'false' }};
const canEditEmpleado     = {{ auth()->user()->can('empleados.editar') ? 'true' : 'false' }};
const canHistorialEmpleado = {{ auth()->user()->can('empleados.historial') ? 'true' : 'false' }};
var tablaEmpleados = null;

let deptoMap      = {};
let cargoMap      = {};
let sedeMap       = {};
let empresaMap    = {};
let horarioMap    = {};
let empleadorMap  = {};
let liderMap      = {};
let currentEmpleadoId = null;
let fotoPerfilMap     = {};   // { userId: thumbnail_base64 }
let fotoPerfilUserId  = null;
let fotoPerfilBase64  = null;

async function fetchConteoUsuarios(empresaId) {
    const badge = document.getElementById('conteoUsuariosBadge');
    if (!empresaId) { badge.classList.add('d-none'); return; }
    try {
        const res = await fetch(`/admin/empleados/conteo-usuarios?empresa_id=${empresaId}`, {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        badge.textContent = `Activos: ${data.activos} / ${data.max}`;
        badge.className = 'badge ms-2 ' + (data.activos >= data.max ? 'bg-danger' : 'bg-info');
        badge.classList.remove('d-none');
    } catch(e) { badge.classList.add('d-none'); }
}

function resetForm() {
    currentEmpleadoId = null;
    document.getElementById('btnGuardarEmpleado').onclick = () => saveEmpleado(null);
    document.getElementById('empleadoForm').reset();
    document.getElementById('empleadoId').value = '';
    document.getElementById('empPassword').required = true;
    document.getElementById('empRole').value = '';
    document.getElementById('empCodigoRow').style.display = 'none';
    document.getElementById('empActivo').checked = true;
    document.getElementById('empExportarEmpleados').checked = false;
    document.getElementById('empImportarEmpleados').checked = false;
    document.getElementById('empCrearEmpleado').checked = false;
    document.getElementById('empEditarEmpleado').checked = false;
    document.getElementById('empleadoModalTitle').textContent = 'Nuevo Usuario';
    document.getElementById('conteoUsuariosBadge').classList.add('d-none');
    document.getElementById('empFotoPerfilRow').classList.add('d-none');
    document.getElementById('empTratamientoInfo').classList.add('d-none');
    document.querySelectorAll('.emp-sede-check').forEach(cb => cb.checked = false);
    if (isAdminTenant) {
        document.getElementById('empEmpresaId').value = '';
        renderSedeOptions([], []);
    } else {
        cargarLideres();
        fetchConteoUsuarios({{ auth()->user()->empresa_id ?? 'null' }});
    }
}

async function cargarRoles() {
    const res = await fetch('/admin/roles/list', { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;
    const roles = await res.json();
    const sel = document.getElementById('empRole');
    sel.innerHTML = '<option value="">— Sin rol —</option>';
    (roles || []).forEach(r => {
        sel.innerHTML += `<option value="${r.name}">${r.name}</option>`;
    });
}

async function initCatalogos() {
    if (isAdminTenant) {
        @foreach($empresas as $emp)
        empresaMap[{{ $emp->id }}] = '{{ addslashes($emp->nombre) }}';
        document.getElementById('empEmpresaId').innerHTML  += `<option value="{{ $emp->id }}">{{ $emp->nombre }}</option>`;
        document.getElementById('filterEmpresa').innerHTML += `<option value="{{ $emp->id }}">{{ $emp->nombre }}</option>`;
        @endforeach
        document.getElementById('empEmpresaId').addEventListener('change', e => loadCatalogosParaEmpresa(e.target.value));
        await Promise.all([cargarLideres(), cargarRoles()]);
        return;
    }

    poblarCatalogos({
        departamentos: @json($deptos),
        cargos:        @json($cargos),
        horarios:      @json($horarios),
        sedes:         @json($sedes),
        empleadores:   @json($empleadores),
    });
    await Promise.all([cargarLideres(), cargarRoles()]);
}

async function loadCatalogosParaEmpresa(empresaId) {
    if (!empresaId) { renderSedeOptions([], []); fetchConteoUsuarios(null); return; }

    const [resCat, resSedes] = await Promise.all([
        fetch(`/admin/empleados/tenant-catalogs?empresa_id=${empresaId}`),
        fetch(`/admin/empleados/tenant-sedes?empresa_id=${empresaId}`),
    ]);
    if (resCat.ok)   poblarCatalogos(await resCat.json(), true);
    if (resSedes.ok) {
        const sedes = (await resSedes.json()).data || [];
        sedeMap = { ...sedeMap, ...Object.fromEntries(sedes.map(s => [s.id, s.nombre])) };
        renderSedeOptions(sedes, []);
    }
    await cargarLideres(empresaId);
    fetchConteoUsuarios(empresaId);
}

async function cargarLideres(empresaId = null, selectedId = null) {
    const url = empresaId
        ? `/admin/empleados/lideres?empresa_id=${empresaId}`
        : '/admin/empleados/lideres';
    const res = await fetch(url);
    if (!res.ok) return;
    const response = await res.json();
    const lideres = response.data || [];
    const lideresFiltro = response.filter_data || lideres;
    liderMap = Object.fromEntries(lideres.map(l => [l.id, l.name]));
    const sel = document.getElementById('empLider');
    sel.innerHTML = '<option value="">— Sin líder —</option>';
    lideres.forEach(l => {
        sel.innerHTML += `<option value="${l.id}" ${l.id == selectedId ? 'selected' : ''}>${l.name}${l.codigo_empleado ? ' ('+l.codigo_empleado+')' : ''}</option>`;
    });
    const filterLider = document.getElementById('filterLider');
    if (filterLider) {
        filterLider.innerHTML = '<option value="">Todos los líderes</option>';
        lideresFiltro.forEach(l => { filterLider.innerHTML += `<option value="${l.id}">${l.name}</option>`; });
    }
}

function poblarCatalogos(data, soloModal = false) {
    const deptos      = data.departamentos || [];
    const cargos      = data.cargos        || [];
    const horarios    = data.horarios      || [];
    const sedes       = data.sedes         || [];
    const empleadores = data.empleadores   || [];

    deptoMap     = Object.fromEntries(deptos.map(d => [d.id, d.nombre]));
    cargoMap     = Object.fromEntries(cargos.map(c => [c.id, c.nombre]));
    sedeMap      = Object.fromEntries(sedes.map(s => [s.id, s.nombre]));
    horarioMap   = Object.fromEntries(horarios.map(h => [h.id, h.nombre]));
    empleadorMap = Object.fromEntries(empleadores.map(e => [e.id, e.nombre]));

    const selDepto     = document.getElementById('empDepartamento');
    const selCargo     = document.getElementById('empCargo');
    const selHorario   = document.getElementById('empHorario');
    const selEmpleador = document.getElementById('empEmpleador');
    selDepto.innerHTML     = '<option value="">— Sin departamento —</option>';
    selCargo.innerHTML     = '<option value="">— Sin cargo —</option>';
    selHorario.innerHTML   = '<option value="">— Sin horario —</option>';
    selEmpleador.innerHTML = '<option value="">— Sin empleador —</option>';

    deptos.forEach(d => selDepto.innerHTML     += `<option value="${d.id}">${d.nombre}</option>`);
    cargos.forEach(c => selCargo.innerHTML     += `<option value="${c.id}">${c.nombre}</option>`);
    horarios.forEach(h => selHorario.innerHTML += `<option value="${h.id}">${h.nombre}</option>`);
    empleadores.forEach(e => selEmpleador.innerHTML += `<option value="${e.id}">${e.nombre}</option>`);

    if (!soloModal) {
        renderSedeOptions(sedes, []);
        const filterDepto     = document.getElementById('filterDepto');
        const filterCargo     = document.getElementById('filterCargo');
        const filterHorario   = document.getElementById('filterHorario');
        const filterEmpleador = document.getElementById('filterEmpleador');
        filterDepto.innerHTML     = '<option value="">Todos los deptos.</option>';
        filterCargo.innerHTML     = '<option value="">Todos los cargos</option>';
        filterHorario.innerHTML   = '<option value="">Todos los horarios</option>';
        filterEmpleador.innerHTML = '<option value="">Todos los empleadores</option>';
        deptos.forEach(d      => filterDepto.innerHTML     += `<option value="${d.id}">${d.nombre}</option>`);
        cargos.forEach(c      => filterCargo.innerHTML     += `<option value="${c.id}">${c.nombre}</option>`);
        horarios.forEach(h    => filterHorario.innerHTML   += `<option value="${h.id}">${h.nombre}</option>`);
        empleadores.forEach(e => filterEmpleador.innerHTML += `<option value="${e.id}">${e.nombre}</option>`);
    }
}

function renderSedeOptions(sedes, selectedIds = []) {
    const container  = document.getElementById('empSedesContainer');
    const vacio      = document.getElementById('empSedesVacio');
    const filterSede = document.getElementById('filterSede');

    filterSede.innerHTML = '<option value="">Todas las sedes</option>';

    if (!sedes.length) {
        container.innerHTML = '<span class="text-muted small" id="empSedesVacio">Sin sedes disponibles</span>';
        return;
    }

    container.innerHTML = sedes.map(s => `
        <div class="form-check">
            <input class="form-check-input emp-sede-check" type="checkbox"
                   value="${s.id}" id="sedeCheck${s.id}"
                   ${selectedIds.includes(s.id) ? 'checked' : ''}>
            <label class="form-check-label" for="sedeCheck${s.id}">${s.nombre}</label>
        </div>
    `).join('');

    sedes.forEach(s => {
        filterSede.innerHTML += `<option value="${s.id}">${s.nombre}</option>`;
    });
}

function getSelectedSedeIds() {
    return [...document.querySelectorAll('.emp-sede-check:checked')]
        .map(cb => parseInt(cb.value));
}

async function loadSedesParaEmpresa(empresaId, selectedIds = []) {
    const container = document.getElementById('empSedesContainer');
    container.innerHTML = '<span class="text-muted small">Cargando sedes...</span>';
    if (!empresaId) { renderSedeOptions([], []); return; }
    try {
        const res   = await fetch(`/admin/empleados/tenant-sedes?empresa_id=${empresaId}`);
        const sedes = (await res.json()).data || [];
        sedeMap = { ...sedeMap, ...Object.fromEntries(sedes.map(s => [s.id, s.nombre])) };
        renderSedeOptions(sedes, selectedIds);
    } catch (e) {
        container.innerHTML = '<span class="text-danger small">Error al cargar sedes</span>';
    }
}

async function loadEmpleados() {
    const search      = document.getElementById('filterSearch').value;
    const deptoId     = document.getElementById('filterDepto').value;
    const sedeId      = document.getElementById('filterSede').value;
    const estado      = document.getElementById('filterEstado').value;
    const cargoId     = document.getElementById('filterCargo')?.value || '';
    const horarioId   = document.getElementById('filterHorario')?.value || '';
    const empleadorId = document.getElementById('filterEmpleador')?.value || '';
    const liderId     = document.getElementById('filterLider')?.value || '';
    const empresaId   = isAdminTenant ? document.getElementById('filterEmpresa').value : '';

    let url = `/admin/empleados/list?per_page=1000&sort=name&dir=asc`;
    if (search)      url += `&search=${encodeURIComponent(search)}`;
    if (deptoId)     url += `&departamento_id=${deptoId}`;
    if (cargoId)     url += `&cargo_id=${cargoId}`;
    if (sedeId)      url += `&sede_id=${sedeId}`;
    if (estado)      url += `&is_active=${estado}`;
    if (horarioId)   url += `&horario_id=${horarioId}`;
    if (empleadorId) url += `&empleador_id=${empleadorId}`;
    if (liderId) url += `&lider_id=${liderId}`;
    if (empresaId)   url += `&empresa_id=${empresaId}`;

    try {
        const res = await fetch(url);
        if (!res.ok) throw new Error('Error ' + res.status);
        const data = await res.json();
        const items = data.data || [];

        var trLoading = document.getElementById('trLoadingEmp');
        if (trLoading) trLoading.remove();

        if ($.fn.DataTable.isDataTable('#empleadosTable')) {
            tablaEmpleados.clear().rows.add(items).draw();
            tablaEmpleados.columns.adjust();
        } else {
            var cols = [
                {
                    title: 'Código', data: 'codigo_empleado', className: 'col-emp-codigo',
                    render: function(d) { return d ? '<span class="badge bg-primary">' + d + '</span>' : '—'; }
                },
                {
                    title: 'Nombre', data: 'name', className: 'col-emp-nombre',
                    render: function(d, type, row) {
                        if (type !== 'display') return d || '';
                        var foto = row.foto_perfil_thumbnail
                            ? '<img src="' + row.foto_perfil_thumbnail + '" onclick="verFotoPerfilEmp(\'' + (row.name||'').replace(/'/g,'') + '\',' + row.id + ')" style="width:32px;height:32px;object-fit:cover;border-radius:50%;border:2px solid #1ab394;flex-shrink:0;cursor:pointer;" title="Ver foto" alt="">'
                            : '<span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:#e9ecef;color:#adb5bd;font-size:15px;flex-shrink:0;"><i class="fa-solid fa-user"></i></span>';
                        var lider = row.lider_nombre ? '<div class="text-muted" style="font-size:.75rem;"><i class="fa-solid fa-user-tie me-1"></i>' + row.lider_nombre + '</div>' : '';
                        return '<div class="d-flex align-items-center gap-2">' + foto + '<div><strong>' + (d || 'N/A') + '</strong>' + lider + '</div></div>';
                    }
                },
                { title: 'Cédula',    data: 'cedula',   className: 'col-emp-cedula',   render: function(d) { return d || '—'; } },
                { title: 'Email',     data: 'email',    className: 'col-emp-email',    render: function(d) { return d || 'N/A'; } },
                { title: 'Teléfono', data: 'telefono', className: 'col-emp-telefono', render: function(d) { return d || '—'; } },
            ];

            if (isAdminTenant) {
                cols.push({
                    title: 'Empresa', data: 'empresa_id', className: 'col-emp-empresa',
                    render: function(d) { return '<span class="badge bg-light text-dark border">' + (empresaMap[d] || '—') + '</span>'; }
                });
            }

            cols = cols.concat([
                {
                    title: 'Rol', data: 'spatie_role', className: 'col-emp-rol',
                    render: function(d, type, row) {
                        if (type !== 'display') return d || '';
                        if (!d) return '<span class="badge bg-secondary">Sin rol</span>';
                        return '<span class="badge bg-primary">' + d + '</span>';
                    }
                },
                {
                    title: 'Cargo / Departamento', data: 'cargo_id', className: 'col-emp-cargo',
                    render: function(d, type, row) {
                        var cargo = row.cargo_nombre || (d ? cargoMap[d] : null) || '—';
                        var depto = row.departamento_nombre || (row.departamento_id ? deptoMap[row.departamento_id] : null) || '';
                        if (type !== 'display') return cargo;
                        return '<div>' + cargo + '</div>' + (depto ? '<small class="text-muted">' + depto + '</small>' : '');
                    }
                },
                {
                    title: 'Sede', data: 'sede_ids', className: 'col-emp-sede', orderable: false,
                    render: function(d, type, row) {
                        if (type !== 'display') return (row.sede_nombres || []).join(', ');
                        if (row.sede_nombres && row.sede_nombres.length)
                            return row.sede_nombres.map(function(n) { return '<span class="badge bg-info text-dark me-1">' + n + '</span>'; }).join('');
                        if (d && d.length)
                            return d.map(function(id) { return '<span class="badge bg-info text-dark me-1">' + (sedeMap[id] || id) + '</span>'; }).join('');
                        return '—';
                    }
                },
                { title: 'Horario',        data: 'horario_id',   className: 'col-emp-horario',      render: function(d) { return d ? (horarioMap[d]   || d) : '—'; } },
                { title: 'Empleador',      data: 'empleador_id', className: 'col-emp-empleador',    render: function(d) { return d ? (empleadorMap[d] || '—') : '—'; } },
                { title: 'Líder',         data: 'lider_id',     className: 'col-emp-lider',        render: function(d) { return d ? (liderMap[d]     || '—') : '—'; } },
                { title: 'Centro de costo', data: 'centro_costo', className: 'col-emp-centro-costo', render: function(d) { return d || '—'; } },
                { title: 'Ruta',           data: 'ruta',         className: 'col-emp-ruta',         render: function(d) { return d || '—'; } },
                {
                    title: 'Estado', data: 'is_active', className: 'col-emp-estado',
                    render: function(d, type) {
                        if (type !== 'display') return d ? 1 : 0;
                        return '<span class="badge ' + (d ? 'bg-success' : 'bg-danger') + '">' + (d ? 'Activo' : 'Inactivo') + '</span>';
                    }
                },
                {
                    title: 'Rostros', data: 'has_face_descriptor', className: 'col-emp-rostros', orderable: false,
                    render: function(d, type, row) {
                        if (type !== 'display') return d ? 1 : 0;
                        return '<button class="btn btn-sm ' + (d ? 'btn-success' : 'btn-outline-secondary') + '" onclick="verRostros(' + row.id + ',\'' + (row.name||'').replace(/'/g,'') + '\')">'
                            + '<i class="fa-solid fa-face-smile"></i><span class="ms-1">' + (d ? '✓' : '—') + '</span></button>';
                    }
                },
                {
                    title: 'Acciones', data: 'id', orderable: false,
                    render: function(d, type, row) {
                        var enc = row.encrypted_id;
                        var e = canEditEmpleado
                            ? '<button class="btn btn-sm btn-outline-primary" onclick="this.disabled=true;editEmpleado(' + d + ',\'' + enc + '\').finally(()=>this.disabled=false)"><i class="fa-solid fa-pen"></i></button>'
                            : '<button class="btn btn-sm btn-outline-primary" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;"><i class="fa-solid fa-pen"></i></button>';
                        var l = canHistorialEmpleado
                            ? '<button class="btn btn-sm btn-outline-secondary" onclick="verLogEmpleado(' + d + ')" title="Historial"><i class="fa-solid fa-clock-rotate-left"></i></button>'
                            : '<button class="btn btn-sm btn-outline-secondary" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;"><i class="fa-solid fa-clock-rotate-left"></i></button>';
                        var x = canDeleteEmpleado
                            ? '<button class="btn btn-sm btn-outline-danger" onclick="deleteEmpleado(\'' + enc + '\')"><i class="fa-solid fa-trash"></i></button>'
                            : '<button class="btn btn-sm btn-outline-danger" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;"><i class="fa-solid fa-trash"></i></button>';
                        return '<div class="d-flex flex-nowrap gap-1">' + e + l + x + '</div>';
                    }
                }
            ]);

            tablaEmpleados = $('#empleadosTable').DataTable({
                data: items,
                processing: true,
                order: [[1, 'asc']],
                scrollX: true,
                autoWidth: false,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                language: {
                    lengthMenu: 'Mostrar _MENU_ registros',
                    zeroRecords: 'Sin empleados',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Mostrando 0 registros',
                    infoFiltered: '(filtrado de _MAX_ registros)',
                    search: 'Buscar:',
                    paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
                    processing: 'Procesando...',
                },
                drawCallback: function() {
                    this.api().columns.adjust();
                    colVisEmpApply(colVisEmpGetState());
                    document.querySelectorAll('#empleadosTable [data-bs-toggle="tooltip"]').forEach(el => {
                        bootstrap.Tooltip.getOrCreateInstance(el);
                    });
                },
                initComplete: function() {
                    $('#empleadosTable_length select').addClass('form-select form-select-sm d-inline-block w-auto');
                    $('#empleadosTable_filter input').addClass('form-control form-control-sm d-inline-block w-auto');
                    $('#empleadosTable_filter').prepend(
                        '<button class="btn btn-sm btn-outline-secondary me-2" onclick="loadEmpleados()" title="Recargar tabla"><i class="ti ti-refresh"></i></button>'
                    );
                },
                columns: cols
            });
        }
    } catch(e) {
        console.error(e);
    }
}

function limpiarFiltros() {
    document.getElementById('filterSearch').value  = '';
    document.getElementById('filterDepto').value   = '';
    document.getElementById('filterSede').value    = '';
    document.getElementById('filterEstado').value  = '';
    if (document.getElementById('filterCargo'))     document.getElementById('filterCargo').value     = '';
    if (document.getElementById('filterHorario'))   document.getElementById('filterHorario').value   = '';
    if (document.getElementById('filterEmpleador')) document.getElementById('filterEmpleador').value = '';
    if (document.getElementById('filterLider'))     document.getElementById('filterLider').value     = '';
    if (isAdminTenant && document.getElementById('filterEmpresa')) document.getElementById('filterEmpresa').value = '';
    loadEmpleados();
}

async function editEmpleado(id, encryptedId) {
    const loader = document.getElementById('empleadoModalLoader');
    const form   = document.getElementById('empleadoForm');
    loader.classList.remove('d-none');
    form.classList.add('d-none');
    document.getElementById('empleadoModalTitle').textContent = 'Cargando...';
    new bootstrap.Modal(document.getElementById('empleadoModal')).show();
    try {
        const res = await fetch(`/admin/empleados/${id}/detail`);
        if (!res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('empleadoModal')).hide();
            alert('Error ' + res.status + ' al cargar empleado');
            return;
        }
        const data = await res.json();
        const e = data.data;
        currentEmpleadoId = encryptedId || e.encrypted_id;
        document.getElementById('btnGuardarEmpleado').onclick = () => saveEmpleado(currentEmpleadoId);
        document.getElementById('empleadoId').value      = currentEmpleadoId;

        if (isAdminTenant) {
            const selEmp = document.getElementById('empEmpresaId');
            selEmp.value = e.empresa_id || '';
            selEmp.disabled = false;
            selEmp.title = '';
            // Verificar movimientos en background (no bloquea apertura del modal)
            fetch(`/admin/empleados/${id}/movimientos`)
                .then(r => r.json())
                .then(m => {
                    if (m.tiene_movimientos) {
                        selEmp.disabled = true;
                        selEmp.title = 'No se puede cambiar: el empleado tiene registros de asistencia';
                    }
                });
            // Cargar catálogos y sedes del tenant de la empresa del empleado
            await loadCatalogosParaEmpresa(e.empresa_id);
            await loadSedesParaEmpresa(e.empresa_id, e.sede_ids || []);
            await cargarLideres(e.empresa_id, e.lider_id);
        } else {
            // Para usuarios no-admin_tenant la empresa se toma del usuario logueado, no se muestra
            await cargarLideres(null, e.lider_id);
        }

        document.getElementById('empName').value         = e.name || '';
        document.getElementById('empEmail').value        = e.email || '';
        document.getElementById('empPassword').value     = '';
        document.getElementById('empPassword').required  = false;
        document.getElementById('empCodigo').value        = e.codigo_empleado;
        document.getElementById('empCodigoRow').style.display = '';
        document.getElementById('empCedula').value       = e.cedula || '';
        document.getElementById('empTelefono').value     = e.telefono || '';
        document.getElementById('empDepartamento').value = e.departamento_id || '';
        document.getElementById('empCargo').value        = e.cargo_id || '';
        document.getElementById('empHorario').value      = e.horario_id || '';
        document.getElementById('empEmpleador').value    = e.empleador_id || '';
        if (!isAdminTenant) document.getElementById('empLider').value = e.lider_id || '';
        // Para admin no-tenant, marcar las sedes ya asignadas
        if (!isAdminTenant) {
            document.querySelectorAll('.emp-sede-check').forEach(cb => {
                cb.checked = (e.sede_ids || []).includes(parseInt(cb.value));
            });
        }
        document.getElementById('empCentroCosto').value  = e.centro_costo || '';
        document.getElementById('empRuta').value         = e.ruta || '';
        document.getElementById('empRole').value         = e.spatie_role || '';
        document.getElementById('empActivo').checked          = !!e.is_active;
        document.getElementById('empVerTodos').checked        = !!e.ver_todos;
        document.getElementById('empMarcacionGlobal').checked = !!e.marcacion_global;
        document.getElementById('empEliminaRegistro').checked = !!e.elimina_registro;
        document.getElementById('empleadoModalTitle').textContent = 'Editar Usuario';

        // Tratamiento de datos
        const tratWrap  = document.getElementById('empTratamientoInfo');
        const tratAlert = document.getElementById('empTratamientoAlert');
        const tratIcon  = document.getElementById('empTratamientoIcon');
        const tratTit   = document.getElementById('empTratamientoTitulo');
        const tratDet   = document.getElementById('empTratamientoDetalle');
        tratAlert.className = 'alert d-flex align-items-start gap-2 py-2 px-3 mb-3';
        if (!e.tratamiento_datos) {
            tratAlert.classList.add('alert-secondary');
            tratIcon.textContent = '🔒';
            tratTit.textContent  = 'Sin tratamiento de datos';
            tratDet.textContent  = 'El usuario aún no ha aceptado la política de tratamiento de datos.';
        } else {
            const dias     = e.dias_tratamiento_dato ?? 365;
            const aceptoMs = e.tratamiento_datos_at ? new Date(e.tratamiento_datos_at).getTime() : null;
            if (!aceptoMs) {
                tratAlert.classList.add('alert-warning');
                tratIcon.textContent = '⚠️';
                tratTit.textContent  = 'Tratamiento aceptado (fecha desconocida)';
                tratDet.textContent  = `Vigencia configurada: ${dias} día(s).`;
            } else {
                const vence     = new Date(aceptoMs + dias * 86400000);
                const hoy       = new Date();
                const diffMs    = vence - hoy;
                const diffDias  = Math.ceil(diffMs / 86400000);
                const fmtVence  = vence.toLocaleDateString('es-CO', { day:'2-digit', month:'short', year:'numeric' });
                if (diffDias < 0) {
                    tratAlert.classList.add('alert-danger');
                    tratIcon.textContent = '❌';
                    tratTit.textContent  = 'Tratamiento VENCIDO';
                    tratDet.textContent  = `Venció el ${fmtVence} (hace ${Math.abs(diffDias)} día(s)). Debe renovarlo al iniciar sesión.`;
                } else if (diffDias <= 30) {
                    tratAlert.classList.add('alert-warning');
                    tratIcon.textContent = '⚠️';
                    tratTit.textContent  = `Tratamiento próximo a vencer — ${diffDias} día(s) restantes`;
                    tratDet.textContent  = `Vence el ${fmtVence}.`;
                } else {
                    tratAlert.classList.add('alert-success');
                    tratIcon.textContent = '✅';
                    tratTit.textContent  = `Tratamiento vigente — ${diffDias} día(s) restantes`;
                    tratDet.textContent  = `Vence el ${fmtVence}.`;
                }
            }
        }
        tratWrap.classList.remove('d-none');

        fetchConteoUsuarios(e.empresa_id || {{ auth()->user()->empresa_id ?? 'null' }});

        // Mostrar sección de foto de perfil y cargarla
        empCargarFotoPerfil(e.id);

        loader.classList.add('d-none');
        form.classList.remove('d-none');
    } catch(e) {
        bootstrap.Modal.getInstance(document.getElementById('empleadoModal')).hide();
        console.error(e);
    }
}

async function saveEmpleado(id) {
    if (id === undefined) id = currentEmpleadoId || document.getElementById('empleadoId').value || null;
    const deptoVal     = document.getElementById('empDepartamento').value;
    const cargoVal     = document.getElementById('empCargo').value;
    const horarioVal   = document.getElementById('empHorario').value;
    if (!horarioVal) {
        Swal.fire({ icon: 'warning', title: 'Campo requerido', text: 'Debes seleccionar un horario para el empleado.' });
        return;
    }
    const empleadorVal = document.getElementById('empEmpleador').value;
    const payload = {
        name:             document.getElementById('empName').value,
        email:            document.getElementById('empEmail').value,
        cedula:           document.getElementById('empCedula').value,
        telefono:         document.getElementById('empTelefono').value,
        departamento_id:  deptoVal     ? parseInt(deptoVal)     : null,
        cargo_id:         cargoVal     ? parseInt(cargoVal)     : null,
        horario_id:       horarioVal   ? parseInt(horarioVal)   : null,
        empleador_id:     empleadorVal ? parseInt(empleadorVal) : null,
        lider_id:         document.getElementById('empLider').value ? parseInt(document.getElementById('empLider').value) : null,
        centro_costo:     document.getElementById('empCentroCosto').value || null,
        ruta:             document.getElementById('empRuta').value || null,
        sede_ids:         getSelectedSedeIds(),
        spatie_role:      document.getElementById('empRole').value || null,
        is_active:        document.getElementById('empActivo').checked,
        ver_todos:        document.getElementById('empVerTodos').checked,
        marcacion_global: document.getElementById('empMarcacionGlobal').checked,
        elimina_registro: document.getElementById('empEliminaRegistro').checked,
    };
    if (isAdminTenant) {
        const selEmp = document.getElementById('empEmpresaId');
        if (!selEmp.disabled) {
            payload.empresa_id = selEmp.value ? parseInt(selEmp.value) : null;
        }
    }
    const pass = document.getElementById('empPassword').value;
    if (pass) payload.password = pass;
    if (!id) payload.password = pass || 'password123';

    const url    = id ? `/admin/empleados/${id}/update` : '/admin/empleados';
    const method = 'POST';
    const headers = { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' };

    try {
        const res = await fetch(url, { method, headers, body: JSON.stringify(payload) });
        const text = await res.text();
        if (res.ok) {
            bootstrap.Modal.getInstance(document.getElementById('empleadoModal')).hide();
            loadEmpleados();
            Swal.fire({ icon: 'success', title: 'Guardado', text: 'Empleado actualizado correctamente.', timer: 1800, showConfirmButton: false });
        } else {
            try {
                const err = JSON.parse(text);
                const msg = Object.values(err.errors || {}).flat().join('\n') || err.message || 'Error';
                Swal.fire({ icon: 'error', title: 'Error', text: msg });
            } catch(_) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Error del servidor: ' + res.status });
            }
        }
    } catch(e) { console.error('[saveEmpleado] excepción:', e); }
}

async function deleteEmpleado(id) {
    const result = await Swal.fire({
        title: '¿Desactivar empleado?',
        text: 'El empleado quedará inactivo. Puedes reactivarlo después.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, desactivar',
        cancelButtonText: 'Cancelar',
    });
    if (!result.isConfirmed) return;
    try {
        const res = await fetch(`/admin/empleados/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        if (res.ok) {
            loadEmpleados();
            Swal.fire({ icon: 'success', title: 'Desactivado', text: 'El empleado ha sido desactivado correctamente.', timer: 1800, showConfirmButton: false });
        } else {
            const text = await res.text();
            let msg = 'Error ' + res.status;
            try { const err = JSON.parse(text); msg = err.message || msg; } catch(_) {}
            Swal.fire({ icon: 'error', title: 'Error', text: msg });
        }
    } catch(e) { console.error(e); }
}

// ── Rostros ──────────────────────────────────────────────────────────────────
let rostrosEmpleadoId = null;

async function verRostros(empleadoId, nombre) {
    rostrosEmpleadoId = empleadoId;
    document.getElementById('rostrosNombre').textContent = nombre;
    document.getElementById('rostrosContent').innerHTML = '<div class="py-3">Cargando...</div>';
    new bootstrap.Modal(document.getElementById('rostrosModal')).show();
    await cargarRostros();
}

async function cargarRostros() {
    try {
        const res = await fetch(`/admin/empleados/${rostrosEmpleadoId}/imagenes-rostro?con_imagen=true`);
        const data = await res.json();
        const imgs = data.data || [];
        const container = document.getElementById('rostrosContent');

        if (imgs.length === 0) {
            container.innerHTML = `
                <div class="py-4 text-muted">
                    <i class="fa-solid fa-face-meh fa-2x mb-2 d-block"></i>
                    No hay rostros registrados para este empleado.
                </div>`;
            return;
        }

        container.innerHTML = `
            <p class="text-muted mb-3">${imgs.length}/5 imágenes registradas</p>
            <div class="row g-3" id="rostrosGrid"></div>`;

        const grid = document.getElementById('rostrosGrid');
        imgs.forEach(img => {
            const src = img.imagen_base64 || '';
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4';
            col.innerHTML = `
                <div class="card h-100 border">
                    <div class="position-relative">
                        ${src
                            ? `<img src="${src}" class="card-img-top" style="height:180px;object-fit:cover;border-radius:4px 4px 0 0;image-orientation:from-image;" alt="Rostro ${img.orden}">`
                            : `<div class="d-flex align-items-center justify-content-center bg-light" style="height:180px;">
                                   <i class="fa-solid fa-image fa-3x text-muted"></i>
                               </div>`
                        }
                        <span class="badge bg-primary position-absolute top-0 start-0 m-2">#${img.orden}</span>
                    </div>
                    <div class="card-body p-2 text-center">
                        <button class="btn btn-sm btn-outline-danger w-100" onclick="eliminarRostro(${img.id})">
                            <i class="fa-solid fa-trash me-1"></i> Eliminar
                        </button>
                    </div>
                </div>`;
            grid.appendChild(col);
        });
    } catch(e) {
        document.getElementById('rostrosContent').innerHTML =
            `<div class="text-danger py-3">Error al cargar: ${e.message}</div>`;
    }
}

async function eliminarRostro(imageId) {
    if (!confirm('¿Eliminar esta imagen de rostro?')) return;
    try {
        const res = await fetch(`/admin/empleados/${rostrosEmpleadoId}/imagenes-rostro/${imageId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken },
        });
        if (res.ok) {
            await cargarRostros();
            loadEmpleados(); // actualizar badge en tabla
        } else {
            const err = await res.json();
            alert(err.message || 'Error al eliminar');
        }
    } catch(e) { alert('Error: ' + e.message); }
}

// ── Export Empleados ──────────────────────────────────────────────────────────
function exportarEmpleados() {
    let url = '{{ route('admin.empleados.export') }}';
    @if(auth()->user()->admin_tenant)
    const empresaId = document.getElementById('filterEmpresa').value;
    if (!empresaId) {
        alert('Selecciona una empresa antes de exportar.');
        return;
    }
    url += `?empresa_id=${empresaId}`;
    @endif
    window.location.href = url;
}

// ── Import Empleados ──────────────────────────────────────────────────────────
function openImportEmpleados() {
    document.getElementById('importEmpleadosFile').value = '';
    const result = document.getElementById('importEmpleadosResult');
    result.style.display = 'none';
    result.innerHTML = '';
    new bootstrap.Modal(document.getElementById('importEmpleadosModal')).show();
}

@if(auth()->user()->admin_tenant)
document.addEventListener('change', function (e) {
    if (e.target && e.target.id === 'importEmpresaId') {
        const empresaId = e.target.value;
        const link = document.getElementById('importEmpleadosTemplateLink');
        link.href = empresaId
            ? `/admin/empleados/template?empresa_id=${empresaId}`
            : '{{ route('admin.empleados.template') }}';
    }
});
@endif

async function ejecutarImportEmpleados() {
    const fileInput = document.getElementById('importEmpleadosFile');
    const result    = document.getElementById('importEmpleadosResult');

    @if(auth()->user()->admin_tenant)
    const empresaId = document.getElementById('importEmpresaId').value;
    if (!empresaId) {
        result.style.display = '';
        result.innerHTML = '<div class="alert alert-warning mb-0">Selecciona una empresa antes de importar.</div>';
        return;
    }
    @endif

    if (!fileInput.files.length) {
        result.style.display = '';
        result.innerHTML = '<div class="alert alert-warning mb-0">Selecciona un archivo Excel para importar.</div>';
        return;
    }

    const btn       = document.getElementById('importEmpleadosSubmitBtn');
    const cancelBtn = document.getElementById('importEmpleadosCancelBtn');
    btn.disabled       = true;
    cancelBtn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Importando...';
    result.style.display = 'none';

    try {
        const fd = new FormData();
        fd.append('file', fileInput.files[0]);
        @if(auth()->user()->admin_tenant)
        fd.append('empresa_id', document.getElementById('importEmpresaId').value);
        @endif

        const res  = await fetch('/admin/empleados/import', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            body: fd,
        });
        const data = await res.json();

        if (res.ok) {
            const listHtml = (label, color, icon, list) => list.length
                ? `<details class="mt-1"><summary class="text-${color} small fw-semibold" style="cursor:pointer;">
                    <i class="fa-solid ${icon} me-1"></i>${label} (${list.length})</summary>
                    <ul class="mb-0 mt-1 ps-3 small">${list.map(e => `<li>${e}</li>`).join('')}</ul>
                   </details>` : '';

            let html = `<div class="alert alert-success mb-2">
                <strong>Importación completada</strong><br>
                <i class="fa-solid fa-plus-circle text-success me-1"></i>Creados: <strong>${data.created}</strong>
                &nbsp;|&nbsp;
                <i class="fa-solid fa-pen text-primary me-1"></i>Actualizados: <strong>${data.updated}</strong>
                &nbsp;|&nbsp;
                <i class="fa-solid fa-ban text-warning me-1"></i>Omitidos: <strong>${data.skipped}</strong>
            </div>`;
            html += listHtml('Creados', 'success', 'fa-plus-circle', data.createdList || []);
            html += listHtml('Actualizados', 'primary', 'fa-pen', data.updatedList || []);
            html += listHtml('Omitidos', 'warning', 'fa-ban', data.skippedList || []);
            result.innerHTML = html;
            loadEmpleados();
        } else {
            const msg = data.errors
                ? Object.values(data.errors).flat().join('<br>')
                : (data.message || 'Error al importar');
            result.innerHTML = `<div class="alert alert-danger mb-0">${msg}</div>`;
        }
    } catch(e) {
        result.innerHTML = `<div class="alert alert-danger mb-0">Error: ${e.message}</div>`;
    } finally {
        result.style.display = '';
        btn.disabled       = false;
        cancelBtn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-file-import me-1"></i> Importar';
    }
}

// ── Log de cambios ────────────────────────────────────────────────────────────
const LOG_LABELS_EMP = {
    name: 'Nombre', cedula: 'Cédula', email: 'Email', role: 'Rol', tipo: 'Tipo',
    admin_tenant: 'Admin multi-empresa', is_active: 'Activo', empresa_id: 'Empresa',
    empleador_id: 'Empleador', lider_id: 'Líder', codigo_empleado: 'Código',
    departamento_id: 'Departamento', cargo_id: 'Cargo', horario_id: 'Horario', telefono: 'Teléfono',
    centro_costo: 'Centro de costo', ruta: 'Ruta',
};

async function verLogEmpleado(id) {
    var spinner = document.getElementById('logEmpleadoSpinner');
    var content = document.getElementById('logEmpleadoContent');
    var tbody   = document.getElementById('logEmpleadoTbody');
    var vacio   = document.getElementById('logEmpleadoVacio');

    spinner.classList.remove('d-none');
    content.classList.add('d-none');
    new bootstrap.Modal(document.getElementById('modalLogEmpleado')).show();

    var res  = await fetch('/admin/empleados/' + id + '/log');
    var logs = await res.json();

    spinner.classList.add('d-none');
    content.classList.remove('d-none');

    if (!logs.length) {
        tbody.innerHTML = '';
        vacio.classList.remove('d-none');
        return;
    }
    vacio.classList.add('d-none');

    var rows = [];
    logs.forEach(function(log) {
        var badgeClass = log.evento === 'DELETE' ? 'bg-danger' : 'bg-warning text-dark';
        var anterior = log.anterior || {};
        var nuevo    = log.nuevo    || {};
        var campos   = Object.keys(Object.assign({}, anterior, nuevo));
        var cambios  = log.evento === 'DELETE'
            ? campos
            : campos.filter(function(k) {
                var a = anterior[k] == null ? '' : String(anterior[k]);
                var b = nuevo[k]    == null ? '' : String(nuevo[k]);
                return a !== b;
            });
        if (!cambios.length) return;

        cambios.forEach(function(campo, i) {
            rows.push(
                '<tr>' +
                (i === 0
                    ? '<td rowspan="' + cambios.length + '" class="align-middle small text-muted">' + (log.created_at || '') + '</td>' +
                      '<td rowspan="' + cambios.length + '" class="align-middle"><span class="badge ' + badgeClass + '">' + log.evento + '</span></td>' +
                      '<td rowspan="' + cambios.length + '" class="align-middle small">' + log.usuario + '</td>'
                    : '') +
                '<td class="small fw-semibold">' + (LOG_LABELS_EMP[campo] || campo) + '</td>' +
                '<td class="small text-danger">' + (anterior[campo] != null ? anterior[campo] : '—') + '</td>' +
                '<td class="small text-success">' + (nuevo[campo]    != null ? nuevo[campo]    : '—') + '</td>' +
                '</tr>'
            );
        });
    });

    tbody.innerHTML = rows.join('');
}

document.addEventListener('DOMContentLoaded', () => {
    initCatalogos().then(() => loadEmpleados());
    colVisEmpApply(colVisEmpGetState());
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
    document.getElementById('filterSearch').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') loadEmpleados();
    });
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#colVisPanelEmp, #colVisBtnEmp')) {
            document.getElementById('colVisPanelEmp').style.display = 'none';
        }
    });
});

// ── Visibilidad de columnas (empleados) ─────────────────────────────────────
var COL_VIS_KEY_EMP = 'empleados_col_vis';
var COL_VIS_DEFS_EMP = [
    { cls: 'col-emp-codigo',       label: 'Código',               default: true,  adminOnly: false },
    { cls: 'col-emp-nombre',       label: 'Nombre',               default: true,  adminOnly: false },
    { cls: 'col-emp-cedula',       label: 'Cédula',               default: true,  adminOnly: false },
    { cls: 'col-emp-email',        label: 'Email',                default: true,  adminOnly: false },
    { cls: 'col-emp-telefono',     label: 'Teléfono',             default: false, adminOnly: false },
    { cls: 'col-emp-empresa',      label: 'Empresa',              default: true,  adminOnly: true  },
    { cls: 'col-emp-rol',          label: 'Rol',                  default: true,  adminOnly: false },
    { cls: 'col-emp-cargo',        label: 'Cargo / Departamento', default: true,  adminOnly: false },
    { cls: 'col-emp-sede',         label: 'Sede',                 default: true,  adminOnly: false },
    { cls: 'col-emp-horario',      label: 'Horario',              default: false, adminOnly: false },
    { cls: 'col-emp-empleador',    label: 'Empleador',            default: false, adminOnly: false },
    { cls: 'col-emp-lider',        label: 'Líder',                default: false, adminOnly: false },
    { cls: 'col-emp-centro-costo', label: 'Centro de costo',      default: false, adminOnly: false },
    { cls: 'col-emp-ruta',         label: 'Ruta',                 default: false, adminOnly: false },
    { cls: 'col-emp-estado',       label: 'Estado',               default: true,  adminOnly: false },
    { cls: 'col-emp-rostros',      label: 'Rostros',              default: false, adminOnly: false },
];

function colVisEmpGetState() {
    try {
        var stored = localStorage.getItem(COL_VIS_KEY_EMP);
        if (stored) return JSON.parse(stored);
    } catch(e) {}
    var state = {};
    COL_VIS_DEFS_EMP.forEach(function(c) { state[c.cls] = c.default; });
    return state;
}

function colVisEmpSaveState(state) {
    localStorage.setItem(COL_VIS_KEY_EMP, JSON.stringify(state));
}

function colVisEmpApply(state) {
    COL_VIS_DEFS_EMP.forEach(function(c) {
        var visible = !!state[c.cls];
        document.querySelectorAll('.' + c.cls).forEach(function(el) {
            el.style.display = visible ? '' : 'none';
        });
    });
}

function colVisEmpBuildPanel() {
    var state = colVisEmpGetState();
    var container = document.getElementById('colVisChecksEmp');
    container.innerHTML = '';
    COL_VIS_DEFS_EMP.forEach(function(c) {
        if (c.adminOnly && !isAdminTenant) return;
        var checked = state[c.cls] ? 'checked' : '';
        var div = document.createElement('div');
        div.className = 'form-check form-switch mb-1';
        div.innerHTML =
            '<input class="form-check-input" type="checkbox" id="colvisEmp_' + c.cls + '" ' + checked + ' onchange="colVisEmpToggle(\'' + c.cls + '\', this.checked)">' +
            '<label class="form-check-label small" for="colvisEmp_' + c.cls + '">' + c.label + '</label>';
        container.appendChild(div);
    });
}

function colVisEmpToggle(cls, visible) {
    var state = colVisEmpGetState();
    state[cls] = visible;
    colVisEmpSaveState(state);
    colVisEmpApply(state);
}

function colVisEmpTodos(visible) {
    var state = colVisEmpGetState();
    COL_VIS_DEFS_EMP.forEach(function(c) { state[c.cls] = visible; });
    colVisEmpSaveState(state);
    colVisEmpApply(state);
    COL_VIS_DEFS_EMP.forEach(function(c) {
        var el = document.getElementById('colvisEmp_' + c.cls);
        if (el) el.checked = visible;
    });
}

async function verFotoPerfilEmp(nombre, userId) {
    const img = document.getElementById('modalFotoPerfilEmpImg');
    document.getElementById('modalFotoPerfilEmpNombre').textContent = nombre;
    img.src = '';
    new bootstrap.Modal(document.getElementById('modalFotoPerfilEmp')).show();
    try {
        const res  = await fetch(`/admin/empleados/${userId}/imagen-perfil`);
        const data = await res.json();
        if (data.imagen_base64) img.src = data.imagen_base64;
        else if (data.imagen_thumbnail) img.src = data.imagen_thumbnail;
    } catch(e) {}
}

function toggleColVisPanelEmp() {
    var panel = document.getElementById('colVisPanelEmp');
    if (panel.style.display === 'none') {
        colVisEmpBuildPanel();
        panel.style.display = 'block';
    } else {
        panel.style.display = 'none';
    }
}

// ── Foto de perfil (modal edición) ───────────────────────────────────────────

let empFotoUsuarioId  = null;
let empFotoBase64New  = null;

async function empCargarFotoPerfil(userId) {
    empFotoUsuarioId = userId;
    empFotoBase64New = null;
    const row     = document.getElementById('empFotoPerfilRow');
    const avatar  = document.getElementById('empFotoAvatar');
    const img     = document.getElementById('empFotoImg');
    const btnDel  = document.getElementById('empBtnEliminarFoto');
    const btnSave = document.getElementById('empBtnGuardarFoto');
    const input   = document.getElementById('empFotoInput');

    row.classList.remove('d-none');
    img.style.display    = 'none';
    avatar.style.display = 'flex';
    btnSave.classList.add('d-none');
    input.value = '';

    try {
        const res  = await fetch(`/admin/empleados/${userId}/imagen-perfil`);
        const data = await res.json();
        if (data.tiene_imagen && data.imagen_thumbnail) {
            img.src              = data.imagen_thumbnail;
            img.style.display    = 'block';
            avatar.style.display = 'none';
        }
    } catch(e) {}
}

function empPrevisualizarFoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        empFotoBase64New = e.target.result;
        const img    = document.getElementById('empFotoImg');
        const avatar = document.getElementById('empFotoAvatar');
        img.src              = empFotoBase64New;
        img.style.display    = 'block';
        avatar.style.display = 'none';
        document.getElementById('empBtnGuardarFoto').classList.remove('d-none');
    };
    reader.readAsDataURL(input.files[0]);
}

async function empGuardarFoto() {
    if (!empFotoBase64New || !empFotoUsuarioId) return;
    const btn = document.getElementById('empBtnGuardarFoto');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>';
    try {
        const res = await fetch(`/admin/empleados/${empFotoUsuarioId}/imagen-perfil`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ imagen_base64: empFotoBase64New }),
        });
        const data = await res.json();
        if (res.ok) {
            empFotoBase64New = null;
            btn.classList.add('d-none');
            Swal.fire({ icon: 'success', title: 'Guardado', text: 'Foto de perfil actualizada.', timer: 1400, showConfirmButton: false });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo guardar.' });
        }
    } catch(e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e.message });
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i> Guardar foto';
    }
}

async function empEliminarFoto() {
    const result = await Swal.fire({
        title: '¿Eliminar foto de perfil?', icon: 'warning',
        showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
    });
    if (!result.isConfirmed) return;
    try {
        const res = await fetch(`/admin/empleados/${empFotoUsuarioId}/imagen-perfil`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        if (res.ok) {
            document.getElementById('empFotoImg').style.display    = 'none';
            document.getElementById('empFotoAvatar').style.display = 'flex';
            document.getElementById('empBtnGuardarFoto').classList.add('d-none');
            document.getElementById('empFotoInput').value = '';
            empFotoBase64New = null;
            Swal.fire({ icon: 'success', title: 'Eliminada', timer: 1400, showConfirmButton: false });
        }
    } catch(e) {}
}

// ── Foto de perfil (modal independiente) ─────────────────────────────────────

async function cargarFotoPerfilBatch(userIds) {
    await Promise.all(userIds.map(async id => {
        try {
            const res = await fetch(`/admin/empleados/${id}/imagen-perfil`);
            if (!res.ok) return;
            const data = await res.json();
            if (data.tiene_imagen && data.imagen_thumbnail) {
                fotoPerfilMap[id] = data.imagen_thumbnail;
            } else {
                delete fotoPerfilMap[id];
            }
        } catch(e) {}
    }));
}

async function abrirFotoPerfil(userId, nombre) {
    fotoPerfilUserId = userId;
    fotoPerfilBase64 = null;
    document.getElementById('fotoPerfilNombre').textContent = nombre;
    document.getElementById('fotoPerfilInput').value = '';
    document.getElementById('btnGuardarFoto').disabled = true;

    const img    = document.getElementById('fotoPerfilImg');
    const avatar = document.getElementById('fotoPerfilAvatar');
    const btnDel = document.getElementById('btnEliminarFoto');

    img.style.display    = 'none';
    avatar.style.display = 'inline-flex';
    btnDel.classList.add('d-none');

    new bootstrap.Modal(document.getElementById('fotoPerfilModal')).show();

    try {
        const res  = await fetch(`/admin/empleados/${userId}/imagen-perfil`);
        const data = await res.json();
        if (data.tiene_imagen && data.imagen_thumbnail) {
            img.src              = data.imagen_thumbnail;
            img.style.display    = 'inline-block';
            avatar.style.display = 'none';
            btnDel.classList.remove('d-none');
        }
    } catch(e) {}
}

function previsualizarFoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        fotoPerfilBase64 = e.target.result;
        const img    = document.getElementById('fotoPerfilImg');
        const avatar = document.getElementById('fotoPerfilAvatar');
        img.src              = fotoPerfilBase64;
        img.style.display    = 'inline-block';
        avatar.style.display = 'none';
        document.getElementById('btnGuardarFoto').disabled = false;
    };
    reader.readAsDataURL(input.files[0]);
}

async function guardarFotoPerfil() {
    if (!fotoPerfilBase64) return;
    const btn = document.getElementById('btnGuardarFoto');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';
    try {
        const res = await fetch(`/admin/empleados/${fotoPerfilUserId}/imagen-perfil`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ imagen_base64: fotoPerfilBase64 }),
        });
        const data = await res.json();
        if (res.ok) {
            fotoPerfilMap[fotoPerfilUserId] = data.imagen_thumbnail;
            bootstrap.Modal.getInstance(document.getElementById('fotoPerfilModal')).hide();
            loadEmpleados();
            Swal.fire({ icon: 'success', title: 'Guardado', text: 'Foto de perfil actualizada.', timer: 1600, showConfirmButton: false });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo guardar la foto.' });
        }
    } catch(e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e.message });
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i> Guardar';
    }
}

async function eliminarFotoPerfil() {
    const result = await Swal.fire({
        title: '¿Eliminar foto de perfil?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
    });
    if (!result.isConfirmed) return;
    try {
        const res = await fetch(`/admin/empleados/${fotoPerfilUserId}/imagen-perfil`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        if (res.ok) {
            delete fotoPerfilMap[fotoPerfilUserId];
            bootstrap.Modal.getInstance(document.getElementById('fotoPerfilModal')).hide();
            loadEmpleados();
            Swal.fire({ icon: 'success', title: 'Eliminada', text: 'Foto de perfil eliminada.', timer: 1600, showConfirmButton: false });
        } else {
            const data = await res.json();
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo eliminar.' });
        }
    } catch(e) {
        Swal.fire({ icon: 'error', title: 'Error', text: e.message });
    }
}
</script>
@endpush
