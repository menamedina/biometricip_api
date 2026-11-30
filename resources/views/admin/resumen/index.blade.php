@extends('layouts.admin')
@section('title', 'Resumen Marcación')

@section('content')
<div class="container-fluid">
    <div class="row mb-3 mt-3">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1"><i class="fa-solid fa-calendar-check me-2 text-primary"></i>Resumen Marcación</h4>
                    <p class="text-muted mb-0">Entradas y salidas agrupadas por empleado y día</p>
                </div>
                <div>
                    @can('reportes.crear')
                    <button class="btn btn-primary btn-sm me-2" onclick="abrirModalManual()">
                        <i class="fa-solid fa-plus me-1"></i> Registro Manual
                    </button>
                    @else
                    <button class="btn btn-primary btn-sm me-2" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;">
                        <i class="fa-solid fa-plus me-1"></i> Registro Manual
                    </button>
                    @endcan
                    @can('reportes.exportar')
                    <button class="btn btn-success btn-sm" onclick="exportar()">
                        <i class="fa-solid fa-file-csv me-1"></i> Exportar CSV
                    </button>
                    @else
                    <button class="btn btn-success btn-sm" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;">
                        <i class="fa-solid fa-file-csv me-1"></i> Exportar CSV
                    </button>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card mb-3 shadow-lg border-0">
        <div class="card-body p-2">
            <div class="row g-2 mb-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" class="form-control form-control-sm" id="filterSearch" placeholder="Buscar...">
                </div>
                <div class="col-md-2">
                    <label class="form-label form-label-sm mb-1">Desde</label>
                    <input type="date" id="dateFrom" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label form-label-sm mb-1">Hasta</label>
                    <input type="date" id="dateTo" class="form-control form-control-sm">
                </div>
                <div class="col-md-auto d-flex align-items-end gap-2">
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#filtrosExtraRes" title="Más filtros">
                        <i class="fa-solid fa-sliders"></i>
                    </button>
                    <button class="btn btn-primary btn-sm" onclick="cargarResumen()">
                        <i class="fa-solid fa-search me-1"></i> Buscar
                    </button>
                    <button class="btn btn-secondary btn-sm" onclick="limpiarFiltros()">
                        <i class="fa-solid fa-xmark me-1"></i> Limpiar
                    </button>
                </div>
            </div>
            <div class="collapse" id="filtrosExtraRes">
                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <select id="filterEmpleado" class="form-select form-select-sm">
                            <option value="">Todos los empleados</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="filterDepto" class="form-select form-select-sm">
                            <option value="">Todos los departamentos</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="filterHorario" class="form-select form-select-sm">
                            <option value="">Todos los horarios</option>
                            @foreach($horarios as $h)
                                <option value="{{ $h->id }}">{{ $h->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="filterSede" class="form-select form-select-sm">
                            <option value="">Todas las sedes</option>
                            @foreach($sedes as $s)
                                <option value="{{ $s->id }}">{{ $s->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="filterRuta" class="form-select form-select-sm">
                            <option value="">Todas las rutas</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Cards por sede --}}
    <div id="sedeCardsContainer" class="row g-2 mb-3" style="display:none;"></div>

    {{-- Tabla resumen --}}
    <div class="card shadow-lg border-0">
        <div class="card-body p-0">
            <table class="table table-hover table-sm mb-0 w-100" id="resumenTable">
                <thead class="table-light">
                    <tr>
                        <th class="col-res-empleado">Empleado</th>
                        <th class="col-res-codigo">Código</th>
                        <th class="col-res-depto">Departamento</th>
                        <th class="col-res-horario">Horario</th>
                        <th class="col-res-ruta">Ruta</th>
                        <th class="col-res-fecha text-center">Fecha</th>
                        <th class="col-res-e1">Entrada 1</th>
                        <th class="col-res-s1">Salida 1</th>
                        <th class="col-res-e2">Entrada 2</th>
                        <th class="col-res-s2">Salida 2</th>
                        <th class="col-res-e3">Entrada 3</th>
                        <th class="col-res-s3">Salida 3</th>
                        <th class="col-res-e4">Entrada 4</th>
                        <th class="col-res-s4">Salida 4</th>
                        <th class="col-res-total text-end">Total Horas</th>
                        <th class="col-res-acciones text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="resumenTbody">
                    <tr id="trLoadingRes">
                        <td colspan="16" class="text-center py-5">
                            <div class="spinner-border text-primary" role="status" style="width:2rem;height:2rem;"></div>
                            <p class="text-muted mt-2 mb-0 small">Cargando registros...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Editar Tipo --}}
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Editar Registro</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editId">
                <div class="mb-3">
                    <label class="form-label">Empleado</label>
                    <input type="text" id="editEmpleado" class="form-control form-control-sm" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Sede</label>
                    <select id="editSede" class="form-select form-select-sm">
                        <option value="">Seleccionar sede...</option>
                        @foreach($sedes as $s)
                            <option value="{{ $s->id }}">{{ $s->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Fecha y hora <span class="text-danger">*</span></label>
                    <input type="datetime-local" id="editFechaHora" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label">Tipo <span class="text-danger">*</span></label>
                    <select id="editTipo" class="form-select form-select-sm">
                        <option value="entrada">Entrada</option>
                        <option value="salida">Salida</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Observaciones <span class="text-danger">*</span></label>
                    <textarea id="editObservacion" class="form-control form-control-sm" rows="2"
                        placeholder="Observación sobre este registro..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                @if(auth()->user()->elimina_registro)
                <button type="button" class="btn btn-danger btn-sm me-auto" onclick="eliminarRegistro()">Eliminar registro</button>
                @else
                <button type="button" class="btn btn-danger btn-sm me-auto" disabled title="No tienes permiso para eliminar registros">Eliminar registro</button>
                @endif
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="guardarEdicion()">Guardar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Registro Manual --}}
<div class="modal fade" id="modalManual" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Crear Registro Manual</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Empleado <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="text" id="manualEmpleadoInput" class="form-control form-control-sm"
                            placeholder="Buscar por nombre o código..." autocomplete="off"
                            oninput="filtrarEmpleados(this.value)">
                        <input type="hidden" id="manualEmpleado">
                        <div id="manualEmpleadoDropdown"
                            class="d-none position-absolute w-100 bg-white border rounded shadow-lg"
                            style="z-index:1060;max-height:200px;overflow-y:auto;top:100%"></div>
                    </div>
                    <div id="manualEmpleadoSeleccionado" class="form-text text-success d-none"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Sede <span class="text-danger">*</span></label>
                    <select id="manualSede" class="form-select form-select-sm" required>
                        <option value="">Seleccionar sede...</option>
                        @foreach($sedes as $s)
                            <option value="{{ $s->id }}">{{ $s->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tipo</label>
                    <select id="manualTipo" class="form-select form-select-sm">
                        <option value="entrada">Entrada</option>
                        <option value="salida">Salida</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha <span class="text-danger">*</span></label>
                        <input type="date" id="manualFecha" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Hora <span class="text-danger">*</span></label>
                        <input type="time" id="manualHora" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Observaciones <span class="text-danger">*</span></label>
                    <textarea id="manualObservacion" class="form-control form-control-sm"
                        rows="2" placeholder="Motivo del registro manual u observación..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="guardarManual()">Crear Registro</button>
            </div>
        </div>
    </div>
</div>
{{-- Modal previsualización foto de perfil --}}
<div class="modal fade" id="modalFotoPerfil" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="modalFotoPerfilNombre"></h6>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 text-center">
                <img id="modalFotoPerfilImg" src="" alt="Foto de perfil"
                     style="width:100%;max-width:260px;border-radius:12px;object-fit:cover;">
            </div>
        </div>
    </div>
</div>

{{-- Botón flotante visibilidad de columnas --}}
<div id="colVisBtnRes" title="Mostrar / ocultar columnas"
     style="position:fixed;bottom:106px;right:20px;z-index:1055;cursor:pointer;
            width:48px;height:48px;border-radius:50%;background:#1ab394;
            display:flex;align-items:center;justify-content:center;
            box-shadow:0 4px 14px rgba(0,0,0,.25);transition:background .2s;"
     onmouseenter="this.style.background='#17a07d'" onmouseleave="this.style.background='#1ab394'"
     onclick="toggleColVisPanelRes()">
    <i class="ti ti-settings text-white" style="font-size:22px;"></i>
</div>

<div id="colVisPanelRes"
     style="display:none;position:fixed;bottom:166px;right:20px;z-index:1056;
            background:#fff;border-radius:10px;box-shadow:0 6px 24px rgba(0,0,0,.18);
            min-width:220px;padding:14px 16px;">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="fw-semibold small">Columnas visibles</span>
        <button class="btn btn-link btn-sm p-0 text-muted" onclick="toggleColVisPanelRes()">
            <i class="ti ti-x"></i>
        </button>
    </div>
    <div id="colVisChecksRes"></div>
    <div class="mt-2 pt-2 border-top d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary flex-fill" onclick="colVisResTodos(true)">Todos</button>
        <button class="btn btn-sm btn-outline-secondary flex-fill" onclick="colVisResTodos(false)">Ninguno</button>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
#filterEmpleado + .select2-container { width: 100% !important; }
#filterEmpleado + .select2-container .select2-selection--single { height: 31px; border-color: #dee2e6; border-radius: .25rem; }
#filterEmpleado + .select2-container .select2-selection__rendered { line-height: 29px; font-size: .875rem; }
#filterEmpleado + .select2-container .select2-selection__arrow { height: 29px; }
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
#resumenTable th, #resumenTable td {
    font-size: 13px;
    vertical-align: middle;
    white-space: nowrap;
}
</style>
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
const csrfToken   = '{{ csrf_token() }}';
const isEmpleado  = {{ auth()->user()->cannot('empleados.ver') ? 'true' : 'false' }};
const isLider     = {{ \App\Models\User::where('lider_id', auth()->id())->exists() ? 'true' : 'false' }};
const canCrearReg = {{ auth()->user()->can('reportes.crear')  ? 'true' : 'false' }};
const canEditarReg = {{ auth()->user()->can('reportes.editar') ? 'true' : 'false' }};
const isAdmin     = canEditarReg;
const myUserId    = {{ auth()->id() }};
let deptoMap = {};
let allRegistros = [];
let _cargandoResumen = false;

// ── Inicialización ────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const hoy   = new Date().toISOString().slice(0, 10);
    const lunes = inicioSemana();
    document.getElementById('dateFrom').value = lunes;
    document.getElementById('dateTo').value   = hoy;

    if (!isEmpleado) {
        $('#filterEmpleado').select2({
            placeholder: 'Todos los empleados',
            allowClear: true,
            width: '100%',
            language: { noResults: function() { return 'No se encontraron empleados'; } }
        });
    }

    if (isEmpleado) {
        document.getElementById('filterEmpleado').closest('.col-md-3').style.display = 'none';
        document.getElementById('filterDepto').closest('.col-md-3').style.display    = 'none';
        document.getElementById('filterHorario').closest('.col-md-3').style.display  = 'none';
        document.getElementById('filterSede').closest('.col-md-3').style.display     = 'none';
        document.getElementById('filterRuta').closest('.col-md-3').style.display     = 'none';
    }

    cargarFiltros();
    cargarResumen();

    // Cargar empleados al expandir filtros extra
    document.getElementById('filtrosExtraRes').addEventListener('show.bs.collapse', function() {
        cargarEmpleadosParaModal();
    });
    colVisResApply(colVisResGetState());
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#colVisPanelRes, #colVisBtnRes')) {
            document.getElementById('colVisPanelRes').style.display = 'none';
        }
    });
});

function inicioSemana() {
    const d = new Date();
    const day = d.getDay() || 7;
    d.setDate(d.getDate() - day + 1);
    return d.toISOString().slice(0, 10);
}

let _filtrosCargados = false;

async function cargarFiltros() {
    // Solo catalogos (departamentos) al inicio — los empleados se cargan al abrir el modal
    const resCat = await fetch('/admin/catalogos', { headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' } });
    const dataCat = await resCat.json();

    const deptos = dataCat.departamentos || [];
    deptoMap = Object.fromEntries(deptos.map(d => [d.id, d.nombre]));

    const selD = document.getElementById('filterDepto');
    deptos.forEach(d => {
        selD.innerHTML += `<option value="${d.id}">${d.nombre}</option>`;
    });
}

async function cargarEmpleadosParaModal() {
    if (_filtrosCargados) return;
    _filtrosCargados = true;

    let empleadosUrl = '/admin/empleados/list?per_page=500&fields=id,name,codigo_empleado,departamento_id,ruta';
    if (isLider) empleadosUrl += `&lider_id=${myUserId}`;
    const resE = await fetch(empleadosUrl, {
        headers: { 'X-CSRF-TOKEN': csrfToken }
    });
    const dataE = await resE.json();
    const empleados = dataE.data || [];
    window._empleadosList = empleados;

    const selE = document.getElementById('filterEmpleado');
    empleados.forEach(e => {
        selE.innerHTML += `<option value="${e.id}">${e.name} (${e.codigo_empleado || ''})</option>`;
    });

    const rutas = [...new Set(empleados.map(e => e.ruta).filter(Boolean))].sort();
    const selRuta = document.getElementById('filterRuta');
    rutas.forEach(r => {
        selRuta.innerHTML += `<option value="${r}">${r}</option>`;
    });
}

// ── Cargar resumen ────────────────────────────────────────────────────────────
async function cargarResumen() {
    if (_cargandoResumen) return;
    _cargandoResumen = true;

    const from    = document.getElementById('dateFrom').value;
    const to      = document.getElementById('dateTo').value;
    const userId  = isEmpleado ? myUserId : document.getElementById('filterEmpleado').value;
    const deptoId = isEmpleado ? ''       : document.getElementById('filterDepto').value;

    if (!from || !to) { alert('Selecciona el rango de fechas.'); return; }

    let url = `/admin/resumen/records?date_from=${from}&date_to=${to}`;
    if (userId)  url += `&user_id=${userId}`;

    const tbody = document.getElementById('resumenTbody');
    if ($.fn.DataTable.isDataTable('#resumenTable')) {
        $('#resumenTable').DataTable().destroy();
    }
    tbody.innerHTML = '<tr id="trLoadingRes"><td colspan="16" class="text-center py-5"><div class="spinner-border text-primary" role="status" style="width:2rem;height:2rem;"></div><p class="text-muted mt-2 mb-0 small">Cargando registros...</p></td></tr>';

    try {
        const res  = await fetch(url, { headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' } });
        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            throw new Error(err.message || `HTTP ${res.status}`);
        }
        const data = await res.json();
        let registros = data.data || [];
        const permisosData = data.permisos || [];

        if (deptoId) {
            registros = registros.filter(r => r.user?.departamento_id == deptoId);
        }

        const horarioId = isEmpleado ? '' : document.getElementById('filterHorario').value;
        if (horarioId) {
            registros = registros.filter(r => r.horario_id == horarioId);
        }

        const sedeId = isEmpleado ? '' : document.getElementById('filterSede').value;
        if (sedeId) {
            registros = registros.filter(r => r.sede_id == sedeId);
        }

        const rutaId = isEmpleado ? '' : document.getElementById('filterRuta').value;
        if (rutaId) {
            registros = registros.filter(r => r.user?.ruta === rutaId);
        }

        const search = document.getElementById('filterSearch').value.trim().toLowerCase();
        if (search) {
            registros = registros.filter(r =>
                (r.user?.name || '').toLowerCase().includes(search) ||
                (r.user?.cedula || '').toLowerCase().includes(search) ||
                (r.user?.codigo_empleado || '').toLowerCase().includes(search)
            );
        }

        allRegistros = registros;

        // Indexar permisos por user_id_fecha
        const permisosIdx = {};
        permisosData.forEach(p => {
            if (p.fecha_inicio && p.fecha_fin) {
                let cur = new Date(p.fecha_inicio.slice(0,10));
                const end = new Date(p.fecha_fin.slice(0,10));
                while (cur <= end) {
                    const key = `${p.user_id}_${cur.toISOString().slice(0,10)}`;
                    permisosIdx[key] = p;
                    cur.setDate(cur.getDate() + 1);
                }
            } else if (p.fecha) {
                permisosIdx[`${p.user_id}_${p.fecha}`] = p;
            }
        });

        renderSedeCards(registros);

        // Agrupar por empleado + fecha
        // Si registros está vacío, grupos queda {}, filas queda '' y DataTable
        // muestra su mensaje zeroRecords — sin return temprano que rompería el init.
        const grupos = {};
        registros.forEach(r => {
            const fecha = r.fecha_hora.slice(0, 10);
            const key   = `${r.user_id}_${fecha}`;
            if (!grupos[key]) grupos[key] = { user: r.user, fecha, thumbnail: r.foto_perfil_thumbnail, registros: [], sedes: new Set() };
            if (r.sede?.nombre) grupos[key].sedes.add(r.sede.nombre);
            grupos[key].registros.push(r);
        });

        let filas = '';
        let totalMinGlobal = 0;
        let totalDias      = 0;

        Object.values(grupos).sort((a, b) => {
            const na = a.user?.name ?? '';
            const nb = b.user?.name ?? '';
            return na.localeCompare(nb) || a.fecha.localeCompare(b.fecha);
        }).forEach(g => {
            const sorted = g.registros.sort((a, b) => a.fecha_hora.localeCompare(b.fecha_hora));

            const sessions = [];
            let openEntrada = null;
            for (const r of sorted) {
                if (r.tipo === 'entrada') {
                    if (openEntrada) sessions.push({ e: openEntrada, s: null });
                    openEntrada = r;
                } else if (r.tipo === 'salida') {
                    sessions.push({ e: openEntrada, s: r });
                    openEntrada = null;
                }
            }
            if (openEntrada) sessions.push({ e: openEntrada, s: null });

            const toDate = str => new Date(str.replace(' ', 'T'));
            let totalMin = 0;
            for (const s of sessions) {
                if (s.e && s.s) {
                    totalMin += Math.round((toDate(s.s.fecha_hora) - toDate(s.e.fecha_hora)) / 60000);
                }
            }

            // Descuento de almuerzo — una sola vez por día, comparando el TOTAL acumulado
            // (no cada sesión individualmente, para manejar correctamente días con múltiples marcaciones)
            const primeraSesion = sessions.find(s => s.e && s.s);
            if (primeraSesion) {
                const fechaEntrada = toDate(primeraSesion.e.fecha_hora);
                const isoDay = fechaEntrada.getDay() === 0 ? 7 : fechaEntrada.getDay();
                const horario = primeraSesion.e.horario;
                const dia = (horario?.dias || []).find(d => d.dia_semana === isoDay);
                if (dia?.duracion_almuerzo_min) {
                    let umbralMin = dia.duracion_almuerzo_min;
                    if (dia.hora_entrada && dia.hora_salida) {
                        const [eH, eM] = dia.hora_entrada.split(':').map(Number);
                        const [sH, sM] = dia.hora_salida.split(':').map(Number);
                        const jornadaTotal = (sH * 60 + sM) - (eH * 60 + eM);
                        umbralMin = jornadaTotal - dia.duracion_almuerzo_min;
                    }
                    if (totalMin >= umbralMin) {
                        totalMin -= dia.duracion_almuerzo_min;
                    }
                }
            }

            // Construir celdas clickeables (hasta 4 pares entrada/salida)
            const fmtHora = str => toDate(str).toLocaleTimeString('es-CO', {hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'America/Bogota'});
            const celdas = [];
            for (let i = 0; i < 4; i++) {
                const s = sessions[i];
                if (s?.e) {
                    const penE = isAdmin ? ` onclick="editarRegistro(${s.e.id})" title="Click para editar" style="cursor:pointer"` : '';
                    const iconE = isAdmin ? ' <i class="fa-solid fa-pen fa-xs text-muted"></i>' : '';
                    celdas.push(`<span class="text-success fw-semibold"${penE}>${fmtHora(s.e.fecha_hora)}${iconE}</span>`);
                } else {
                    celdas.push('<span class="text-muted">—</span>');
                }
                if (s?.s) {
                    const penS = isAdmin ? ` onclick="editarRegistro(${s.s.id})" title="Click para editar" style="cursor:pointer"` : '';
                    const iconS = isAdmin ? ' <i class="fa-solid fa-pen fa-xs text-muted"></i>' : '';
                    celdas.push(`<span class="text-danger fw-semibold"${penS}>${fmtHora(s.s.fecha_hora)}${iconS}</span>`);
                } else {
                    celdas.push('<span class="text-muted">—</span>');
                }
            }

            totalMinGlobal += totalMin;
            totalDias++;

            // Verificar permiso para este empleado+fecha
            const permisoKey = `${g.user?.id}_${g.fecha}`;
            const permiso = permisosIdx[permisoKey] || null;
            const permisoBadge = permiso
                ? `<br><span class="badge ${permiso.es_remunerado ? 'bg-info' : 'bg-warning'} mt-1" style="font-size:9px;" title="${permiso.motivo || ''}">${permiso.tipo}</span>`
                : '';

            const totalStr = totalMin > 0
                ? `<strong>${Math.floor(totalMin/60)}h ${String(totalMin%60).padStart(2,'0')}m</strong>${permisoBadge}`
                : (permiso ? `<span class="text-info"><i class="ti ti-clipboard-check"></i></span>${permisoBadge}` : '<span class="text-muted">—</span>');

            const deptoNombre   = deptoMap[g.user?.departamento_id] || g.user?.departamento || '—';
            const horarioNombre = g.registros[0]?.horario?.nombre || '—';
            const rutaNombre    = g.sedes.size ? [...g.sedes].join(', ') : '—';
            const fechaFmt      = g.fecha.split('-').reverse().join('/');

            // Botón para agregar registro en ese día para ese usuario (solo admin/supervisor)
            const btnAdd = !isEmpleado
                ? (canCrearReg
                    ? `<button class="btn btn-outline-primary btn-sm py-0 px-1" onclick="abrirModalManualPre(${g.user?.id}, '${g.fecha}')" title="Agregar registro"><i class="fa-solid fa-plus fa-xs"></i></button>`
                    : `<button class="btn btn-outline-primary btn-sm py-0 px-1" disabled data-bs-toggle="tooltip" title="No tiene permiso" style="pointer-events:auto;cursor:not-allowed;"><i class="fa-solid fa-plus fa-xs"></i></button>`)
                : '';

            const colCls = ['col-res-e1','col-res-s1','col-res-e2','col-res-s2','col-res-e3','col-res-s3','col-res-e4','col-res-s4'];
            const nombreEsc = (g.user?.name ?? '').replace(/'/g, "\\'");
            const avatarHtml = g.thumbnail
                ? `<img src="${g.thumbnail}" onclick="verFotoPerfil('${nombreEsc}','${g.thumbnail}',${g.user?.id})" style="width:32px;height:32px;object-fit:cover;border-radius:50%;border:2px solid #1ab394;flex-shrink:0;cursor:pointer;" title="Ver foto de perfil" alt="">`
                : `<span style="width:32px;height:32px;border-radius:50%;background:#e9ecef;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fa-solid fa-user text-muted" style="font-size:14px;"></i></span>`;

            filas += `<tr>
                <td class="col-res-empleado"><div class="d-flex align-items-center gap-2">${avatarHtml}<span>${g.user?.name ?? 'N/A'}</span></div></td>
                <td class="col-res-codigo"><span class="badge bg-primary">${g.user?.codigo_empleado ?? '—'}</span></td>
                <td class="col-res-depto"><small class="text-muted">${deptoNombre}</small></td>
                <td class="col-res-horario"><small class="text-muted text-truncate d-inline-block" style="max-width:90px;vertical-align:middle;" title="${horarioNombre}">${horarioNombre}</small></td>
                <td class="col-res-ruta"><small class="text-muted text-truncate d-inline-block" style="max-width:100px;vertical-align:middle;" title="${rutaNombre}">${rutaNombre}</small></td>
                <td class="col-res-fecha text-center">${fechaFmt}</td>
                ${celdas.map((c, i) => `<td class="${colCls[i]}">${c}</td>`).join('')}
                <td class="col-res-total text-end">${totalStr}</td>
                <td class="col-res-acciones text-center">${btnAdd}</td>
            </tr>`;
        });

        tbody.innerHTML = filas;

        // Doble check: por si otra llamada concurrente ya inicializó la tabla
        if ($.fn.DataTable.isDataTable('#resumenTable')) {
            $('#resumenTable').DataTable().destroy();
        }

        $('#resumenTable').DataTable({
            paging:    true,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            ordering:  true,
            order:     [[0, 'asc'], [5, 'asc']],
            columnDefs: [{ orderable: false, targets: 15 }],
            scrollX:   true,
            language: {
                lengthMenu: 'Mostrar _MENU_ registros',
                zeroRecords: 'Sin registros para el período seleccionado',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                infoEmpty: 'Mostrando 0 registros',
                infoFiltered: '(filtrado de _MAX_ registros)',
                search: 'Buscar:',
                paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
            },
            initComplete: function() {
                $('#resumenTable_length select').addClass('form-select form-select-sm d-inline-block w-auto');
                $('#resumenTable_filter input').addClass('form-control form-control-sm d-inline-block w-auto');
                $('#resumenTable_filter').prepend(
                    '<button class="btn btn-sm btn-outline-secondary me-2" onclick="cargarResumen()" title="Recargar tabla"><i class="ti ti-refresh"></i></button>'
                );
            },
        });

        colVisResApply(colVisResGetState());


    } catch(e) {
        tbody.innerHTML = `<tr><td colspan="16" class="text-center text-danger py-3">Error al cargar datos: ${e.message}</td></tr>`;
        console.error('cargarResumen error:', e);
    } finally {
        _cargandoResumen = false;
    }
}

// ── Editar registro (cambiar tipo) ───────────────────────────────────────────
function editarRegistro(id) {
    const reg = allRegistros.find(r => r.id === id);
    if (!reg) return;

    // Convertir ISO a formato datetime-local (YYYY-MM-DDTHH:mm) en hora Colombia
    const dt = new Date(reg.fecha_hora);
    const local = new Date(dt.getTime() - dt.getTimezoneOffset() * 60000)
        .toISOString().slice(0, 16);

    document.getElementById('editId').value          = id;
    document.getElementById('editEmpleado').value    = reg.user?.name || 'N/A';
    document.getElementById('editSede').value        = reg.sede_id  ?? '';
    document.getElementById('editFechaHora').value   = local;
    document.getElementById('editTipo').value        = reg.tipo;
    document.getElementById('editObservacion').value = reg.observacion ?? '';

    new bootstrap.Modal(document.getElementById('modalEditar')).show();
}

async function guardarEdicion() {
    const id          = document.getElementById('editId').value;
    const tipo        = document.getElementById('editTipo').value;
    const fechaHora   = document.getElementById('editFechaHora').value;
    const sedeId      = document.getElementById('editSede').value;
    const observacion = document.getElementById('editObservacion').value.trim();

    if (!fechaHora || !observacion) { alert('Completa todos los campos obligatorios.'); return; }

    try {
        const res = await fetch(`/admin/attendance/${id}`, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                tipo,
                fecha_hora:   fechaHora.replace('T', ' ') + ':00',
                sede_id:      sedeId    || null,
                observacion:  observacion || null,
            }),
        });

        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            throw new Error(err.message || `HTTP ${res.status}`);
        }

        bootstrap.Modal.getInstance(document.getElementById('modalEditar')).hide();
        cargarResumen();
    } catch(e) {
        alert('Error al guardar: ' + e.message);
    }
}

async function eliminarRegistro() {
    const id          = document.getElementById('editId').value;
    const observacion = document.getElementById('editObservacion').value.trim();

    if (!observacion) {
        Swal.fire({ icon: 'warning', title: 'Observación requerida', text: 'Debes escribir una observación antes de eliminar el registro.' });
        return;
    }

    const { isConfirmed } = await Swal.fire({
        title: '¿Eliminar registro?',
        text: 'Esta acción no se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc3545',
    });

    if (!isConfirmed) return;

    Swal.fire({
        title: 'Eliminando...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading(),
    });

    try {
        const res = await fetch(`/admin/attendance/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ observacion: observacion.trim() }),
        });

        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            throw new Error(err.message || `HTTP ${res.status}`);
        }

        bootstrap.Modal.getInstance(document.getElementById('modalEditar')).hide();
        cargarResumen();
        Swal.fire({ icon: 'success', title: 'Eliminado', text: 'Registro eliminado correctamente.', timer: 2000, showConfirmButton: false });
    } catch(e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al eliminar: ' + e.message });
    }
}

// ── Autocomplete empleados ────────────────────────────────────────────────────
function filtrarEmpleados(query) {
    const dropdown = document.getElementById('manualEmpleadoDropdown');
    const hidden   = document.getElementById('manualEmpleado');
    const info     = document.getElementById('manualEmpleadoSeleccionado');

    // Al escribir, limpiar selección previa
    hidden.value = '';
    info.classList.add('d-none');

    const lista = window._empleadosList || [];
    const q = query.trim().toLowerCase();

    if (!q) { dropdown.classList.add('d-none'); return; }

    const coinciden = lista.filter(e =>
        e.name.toLowerCase().includes(q) ||
        (e.codigo_empleado || '').toLowerCase().includes(q)
    ).slice(0, 10);

    if (!coinciden.length) { dropdown.classList.add('d-none'); return; }

    dropdown.innerHTML = coinciden.map(e => `
        <div class="px-3 py-2 small" style="cursor:pointer"
            onmousedown="seleccionarEmpleado(${e.id}, '${e.name.replace(/'/g,"\\'")} (${e.codigo_empleado || ''})')"
            onmouseover="this.style.background='#f0f4ff'"
            onmouseout="this.style.background=''">
            <strong>${e.name}</strong>
            <span class="text-muted ms-1">${e.codigo_empleado || ''}</span>
        </div>`).join('');
    dropdown.classList.remove('d-none');
}

function seleccionarEmpleado(id, label) {
    document.getElementById('manualEmpleado').value        = id;
    document.getElementById('manualEmpleadoInput').value   = label;
    document.getElementById('manualEmpleadoDropdown').classList.add('d-none');
    const info = document.getElementById('manualEmpleadoSeleccionado');
    info.textContent = '✓ ' + label;
    info.classList.remove('d-none');
}

function resetAutocomplete() {
    document.getElementById('manualEmpleado').value      = '';
    document.getElementById('manualEmpleadoInput').value = '';
    document.getElementById('manualEmpleadoDropdown').classList.add('d-none');
    document.getElementById('manualEmpleadoSeleccionado').classList.add('d-none');
}

// Cerrar dropdown al hacer click fuera
document.addEventListener('click', e => {
    if (!e.target.closest('#manualEmpleadoInput') && !e.target.closest('#manualEmpleadoDropdown')) {
        document.getElementById('manualEmpleadoDropdown')?.classList.add('d-none');
    }
});

// ── Registro Manual ──────────────────────────────────────────────────────────
async function abrirModalManual() {
    await cargarEmpleadosParaModal();
    resetAutocomplete();
    document.getElementById('manualSede').value = '';
    document.getElementById('manualTipo').value = 'entrada';
    document.getElementById('manualFecha').value = new Date().toISOString().slice(0, 10);
    document.getElementById('manualHora').value = '';
    document.getElementById('manualObservacion').value = '';
    new bootstrap.Modal(document.getElementById('modalManual')).show();
}

async function abrirModalManualPre(userId, fecha) {
    await cargarEmpleadosParaModal();
    resetAutocomplete();
    const emp = (window._empleadosList || []).find(e => e.id == userId);
    if (emp) seleccionarEmpleado(emp.id, `${emp.name} (${emp.codigo_empleado || ''})`);
    document.getElementById('manualSede').value = '';
    document.getElementById('manualTipo').value = 'entrada';
    document.getElementById('manualFecha').value = fecha;
    document.getElementById('manualHora').value = '';
    document.getElementById('manualObservacion').value = '';
    new bootstrap.Modal(document.getElementById('modalManual')).show();
}

async function guardarManual() {
    const userId      = document.getElementById('manualEmpleado').value;
    const sedeId      = document.getElementById('manualSede').value;
    const tipo        = document.getElementById('manualTipo').value;
    const fecha       = document.getElementById('manualFecha').value;
    const hora        = document.getElementById('manualHora').value;
    const observacion = document.getElementById('manualObservacion').value.trim();

    if (!userId || !sedeId || !fecha || !hora || !observacion) {
        alert('Completa todos los campos obligatorios.');
        return;
    }

    const fechaHora = `${fecha} ${hora}:00`;

    try {
        const res = await fetch('/admin/attendance/manual', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ user_id: parseInt(userId), sede_id: parseInt(sedeId), tipo, fecha_hora: fechaHora, observacion: observacion || null }),
        });

        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            throw new Error(err.message || `HTTP ${res.status}`);
        }

        bootstrap.Modal.getInstance(document.getElementById('modalManual')).hide();
        cargarResumen();
    } catch(e) {
        alert('Error al crear registro: ' + e.message);
    }
}

// ── Cards por sede ────────────────────────────────────────────────────────────
function renderSedeCards(registros) {
    const container = document.getElementById('sedeCardsContainer');
    if (!registros.length) {
        container.style.display = 'none';
        container.innerHTML = '';
        return;
    }

    // Contar empleados únicos por sede
    const sedeCounts = {};
    registros.forEach(r => {
        const nombre = r.sede?.nombre || 'Sin sede';
        if (!sedeCounts[nombre]) sedeCounts[nombre] = new Set();
        sedeCounts[nombre].add(r.user_id);
    });

    const colors = ['primary', 'success', 'info', 'warning', 'secondary', 'danger'];
    const icons  = ['fa-building', 'fa-map-marker-alt', 'fa-location-dot', 'fa-warehouse', 'fa-store', 'fa-city'];
    let html = '';
    let i = 0;

    // Ordenar por cantidad descendente
    const sorted = Object.entries(sedeCounts).sort((a, b) => b[1].size - a[1].size);

    sorted.forEach(([sede, users]) => {
        const color = colors[i % colors.length];
        const icon  = icons[i % icons.length];
        html += `
        <div class="col-6 col-md-3 col-lg-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-2 d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-${color} bg-opacity-10 d-flex align-items-center justify-content-center" style="width:36px;height:36px;flex-shrink:0;">
                        <i class="fa-solid ${icon} text-${color}" style="font-size:14px;"></i>
                    </div>
                    <div style="min-width:0;">
                        <div class="fw-bold" style="font-size:18px;line-height:1;">${users.size}</div>
                        <div class="text-muted text-truncate" style="font-size:11px;" title="${sede}">${sede}</div>
                    </div>
                </div>
            </div>
        </div>`;
        i++;
    });

    container.innerHTML = html;
    container.style.display = 'flex';
}

// ── Visibilidad de columnas (resumen) ─────────────────────────────────────────
var COL_VIS_KEY_RES = 'resumen_col_vis';
var COL_VIS_DEFS_RES = [
    { cls: 'col-res-empleado',  label: 'Empleado',    default: true  },
    { cls: 'col-res-codigo',    label: 'Código',       default: true  },
    { cls: 'col-res-depto',     label: 'Departamento', default: false },
    { cls: 'col-res-horario',   label: 'Horario',      default: true  },
    { cls: 'col-res-ruta',      label: 'Ruta',         default: true  },
    { cls: 'col-res-fecha',     label: 'Fecha',        default: true  },
    { cls: 'col-res-e1',        label: 'Entrada 1',    default: true  },
    { cls: 'col-res-s1',        label: 'Salida 1',     default: true  },
    { cls: 'col-res-e2',        label: 'Entrada 2',    default: true  },
    { cls: 'col-res-s2',        label: 'Salida 2',     default: true  },
    { cls: 'col-res-e3',        label: 'Entrada 3',    default: false },
    { cls: 'col-res-s3',        label: 'Salida 3',     default: false },
    { cls: 'col-res-e4',        label: 'Entrada 4',    default: false },
    { cls: 'col-res-s4',        label: 'Salida 4',     default: false },
    { cls: 'col-res-total',     label: 'Total Horas',  default: true  },
    { cls: 'col-res-acciones',  label: 'Acciones',     default: true  },
];

function colVisResGetState() {
    try {
        var stored = localStorage.getItem(COL_VIS_KEY_RES);
        if (stored) return JSON.parse(stored);
    } catch(e) {}
    var state = {};
    COL_VIS_DEFS_RES.forEach(function(c) { state[c.cls] = c.default; });
    return state;
}

function colVisResSaveState(state) {
    localStorage.setItem(COL_VIS_KEY_RES, JSON.stringify(state));
}

function colVisResApply(state) {
    COL_VIS_DEFS_RES.forEach(function(c) {
        var visible = !!state[c.cls];
        document.querySelectorAll('.' + c.cls).forEach(function(el) {
            el.style.display = visible ? '' : 'none';
        });
    });
}

function colVisResBuildPanel() {
    var state = colVisResGetState();
    var container = document.getElementById('colVisChecksRes');
    container.innerHTML = '';
    COL_VIS_DEFS_RES.forEach(function(c) {
        var checked = state[c.cls] ? 'checked' : '';
        var div = document.createElement('div');
        div.className = 'form-check form-switch mb-1';
        div.innerHTML =
            '<input class="form-check-input" type="checkbox" id="colvisRes_' + c.cls + '" ' + checked + ' onchange="colVisResToggle(\'' + c.cls + '\', this.checked)">' +
            '<label class="form-check-label small" for="colvisRes_' + c.cls + '">' + c.label + '</label>';
        container.appendChild(div);
    });
}

function colVisResToggle(cls, visible) {
    var state = colVisResGetState();
    state[cls] = visible;
    colVisResSaveState(state);
    colVisResApply(state);
}

function colVisResTodos(visible) {
    var state = colVisResGetState();
    COL_VIS_DEFS_RES.forEach(function(c) { state[c.cls] = visible; });
    colVisResSaveState(state);
    colVisResApply(state);
    COL_VIS_DEFS_RES.forEach(function(c) {
        var el = document.getElementById('colvisRes_' + c.cls);
        if (el) el.checked = visible;
    });
}

function toggleColVisPanelRes() {
    var panel = document.getElementById('colVisPanelRes');
    if (panel.style.display === 'none') {
        colVisResBuildPanel();
        panel.style.display = 'block';
    } else {
        panel.style.display = 'none';
    }
}

// ── Foto de perfil ────────────────────────────────────────────────────────────
async function verFotoPerfil(nombre, thumbnail, userId) {
    const img = document.getElementById('modalFotoPerfilImg');
    document.getElementById('modalFotoPerfilNombre').textContent = nombre;
    img.src = thumbnail;
    new bootstrap.Modal(document.getElementById('modalFotoPerfil')).show();
    try {
        const res  = await fetch(`/admin/empleados/${userId}/imagen-perfil`);
        const data = await res.json();
        if (data.imagen_base64) img.src = data.imagen_base64;
    } catch(e) {}
}

// ── Limpiar filtros ───────────────────────────────────────────────────────────
function limpiarFiltros() {
    const hoy = new Date().toISOString().slice(0, 10);
    document.getElementById('filterSearch').value   = '';
    document.getElementById('dateFrom').value       = hoy;
    document.getElementById('dateTo').value         = hoy;
    document.getElementById('filterEmpleado').value = '';
    document.getElementById('filterDepto').value    = '';
    document.getElementById('filterHorario').value  = '';
    document.getElementById('filterSede').value     = '';
    document.getElementById('filterRuta').value     = '';
    cargarResumen();
}

// ── Exportar CSV ──────────────────────────────────────────────────────────────
function exportar() {
    const from = document.getElementById('dateFrom').value;
    const to   = document.getElementById('dateTo').value;
    if (!from || !to) { alert('Selecciona el rango de fechas primero.'); return; }
    const userId = document.getElementById('filterEmpleado').value;
    let url = `/admin/reports/export?date_from=${from}&date_to=${to}`;
    if (userId) url += `&user_id=${userId}`;
    window.location.href = url;
}
</script>
<style>
.cursor-pointer { cursor: pointer; }
.cursor-pointer:hover { opacity: 0.7; }
</style>
@endpush
