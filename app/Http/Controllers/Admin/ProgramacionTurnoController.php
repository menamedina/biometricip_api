<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ProgramacionTurnoExport;
use App\Exports\SimpleCollectionExport;
use App\Http\Controllers\Controller;
use App\Models\Cargo;
use App\Models\Departamento;
use App\Models\Empresa;
use App\Models\Horario;
use App\Models\Permiso;
use App\Models\ProgramacionTurno;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ProgramacionTurnoController extends Controller
{
    /**
     * Calcula la fecha del próximo día de ejecución configurado en la empresa.
     * Si hoy es ese día, devuelve el de la semana siguiente.
     */
    private function proximoDiaEjecucion(int $empresaId): Carbon
    {
        $empresa  = Empresa::find($empresaId);
        $diaConfig = $empresa?->dia_ejecucion_turno ?? 2; // default: martes

        $hoy       = Carbon::today();
        $diasHasta = ($hoy->dayOfWeek === $diaConfig) ? 7 : ($diaConfig - $hoy->dayOfWeek + 7) % 7;

        return $hoy->copy()->addDays($diasHasta);
    }

    /**
     * Vista principal del módulo.
     */
    public function index(): View
    {
        abort_unless(Auth::user()->can('programacion_turno.ver'), 403);

        $semanaInicio = $this->proximoDiaEjecucion(Auth::user()->empresa_id);
        $semanaFin    = $semanaInicio->copy()->addDays(6);

        $horariosData = Horario::where('is_active', true)
            ->orderBy('nombre')
            ->with('dias')
            ->get()
            ->map(fn($h) => [
                'id'     => $h->id,
                'nombre' => $h->nombre,
                'dias'   => $h->dias->map(fn($d) => [
                    'dia'          => $d->dia_semana,
                    'hora_entrada' => $d->hora_entrada ? substr($d->hora_entrada, 0, 5) : null,
                    'hora_salida'  => $d->hora_salida  ? substr($d->hora_salida,  0, 5) : null,
                ])->values(),
            ])
            ->values();

        return view('admin.programacion_turno.index', compact('semanaInicio', 'semanaFin', 'horariosData'));
    }

    /**
     * Devuelve en JSON el equipo del líder con su horario actual
     * y el horario programado para la próxima semana (si existe).
     */
    public function data(): JsonResponse
    {
        abort_unless(Auth::user()->can('programacion_turno.ver'), 403);

        $lider        = Auth::user();
        $semanaInicio = $this->proximoDiaEjecucion($lider->empresa_id)->toDateString();

        // Equipo visible para este líder (respeta ver_todos)
        $equipo = $lider->equipoQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'cedula', 'foto_url', 'cargo_id', 'departamento_id', 'horario_id']);

        if ($equipo->isEmpty()) {
            return response()->json(['equipo' => [], 'semana_inicio' => $semanaInicio]);
        }

        // Cargar nombres de cargo y departamento desde tenant
        $cargoIds = $equipo->pluck('cargo_id')->filter()->unique();
        $deptIds  = $equipo->pluck('departamento_id')->filter()->unique();
        $horIds   = $equipo->pluck('horario_id')->filter()->unique();

        $cargos   = Cargo::whereIn('id', $cargoIds)->pluck('nombre', 'id');
        $deptos   = Departamento::whereIn('id', $deptIds)->pluck('nombre', 'id');
        $horNombres = Horario::whereIn('id', $horIds)->pluck('nombre', 'id');

        // Programaciones existentes del líder para esta semana
        $programaciones = ProgramacionTurno::where('lider_id', $lider->id)
            ->where('semana_inicio', $semanaInicio)
            ->get()
            ->keyBy('user_id');

        // Permisos aprobados desde hoy hasta el fin de la semana objetivo
        $hoy       = Carbon::today()->toDateString();
        $semanaFin = Carbon::parse($semanaInicio)->addDays(6)->toDateString();
        $userIds   = $equipo->pluck('id')->all();

        $permisosRaw = Permiso::whereIn('user_id', $userIds)
            ->where('estado', 'aprobado')
            ->where(function ($q) use ($hoy, $semanaFin) {
                // Permiso de rango que se solapa con [hoy .. semanaFin]
                $q->where(function ($q2) use ($hoy, $semanaFin) {
                    $q2->whereNotNull('fecha_inicio')
                       ->where('fecha_inicio', '<=', $semanaFin . ' 23:59:59')
                       ->where('fecha_fin',    '>=', $hoy . ' 00:00:00');
                })
                // Permiso puntual dentro de [hoy .. semanaFin]
                ->orWhere(function ($q2) use ($hoy, $semanaFin) {
                    $q2->whereNull('fecha_inicio')
                       ->whereBetween('fecha', [$hoy, $semanaFin]);
                });
            })
            ->with('tipoPermiso')
            ->get();

        $permisosMap = $permisosRaw
            ->groupBy('user_id')
            ->map(fn($permisos) => $permisos->map(fn($p) => [
                'tipo'        => $p->tipoPermiso?->nombre ?? '—',
                'fecha_inicio' => $p->fecha_inicio?->format('d/m'),
                'fecha_fin'    => $p->fecha_fin?->format('d/m'),
            ])->values());

        $result = $equipo->map(function (User $u) use ($cargos, $deptos, $horNombres, $programaciones, $permisosMap) {
            $prog = $programaciones->get($u->id);
            return [
                'id'                    => $u->id,
                'name'                  => $u->name,
                'cedula'                => $u->cedula ?? '',
                'foto_url'              => $u->foto_url,
                'cargo'                 => $cargos[$u->cargo_id] ?? '—',
                'departamento'          => $deptos[$u->departamento_id] ?? '—',
                'horario_id'            => $u->horario_id,
                'horario_nombre'        => $horNombres[$u->horario_id] ?? '—',
                'horario_programado_id' => $prog?->horario_id,
                'programacion_id'       => $prog?->id,
                'permisos'              => $permisosMap->get($u->id, collect())->all(),
            ];
        });

        return response()->json([
            'equipo'       => $result,
            'semana_inicio' => $semanaInicio,
        ]);
    }

    /**
     * Guarda (upsert) la programación de turno del equipo del líder.
     * Recibe un array de {user_id, horario_id} para la semana_inicio.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->can('programacion_turno.crear'), 403);

        $lider = Auth::user();

        $request->validate([
            'semana_inicio'          => 'required|date|date_format:Y-m-d',
            'programaciones'         => 'required|array|min:1',
            'programaciones.*.user_id'   => 'required|integer',
            'programaciones.*.horario_id' => 'required|integer',
        ]);

        $semanaInicio = $request->semana_inicio;

        // Validar que todos los user_id pertenecen al equipo visible del líder
        $equipoIds = $lider->equipoQuery()->pluck('id')->toArray();

        $horarioIds = Horario::where('is_active', true)->pluck('id')->toArray();

        $guardados = 0;

        foreach ($request->programaciones as $item) {
            $userId   = (int) $item['user_id'];
            $horarioId = (int) $item['horario_id'];

            // Seguridad: solo empleados del equipo del líder y horarios válidos
            if (!in_array($userId, $equipoIds)) continue;
            if (!in_array($horarioId, $horarioIds)) continue;

            ProgramacionTurno::updateOrCreate(
                [
                    'lider_id'      => $lider->id,
                    'user_id'       => $userId,
                    'semana_inicio' => $semanaInicio,
                ],
                [
                    'horario_id' => $horarioId,
                ]
            );

            $guardados++;
        }

        return response()->json([
            'message'  => "Programación guardada ({$guardados} empleados).",
            'guardados' => $guardados,
        ]);
    }

    /**
     * Exporta a Excel las programaciones guardadas del líder autenticado.
     */
    public function exportExcel()
    {
        abort_unless(Auth::user()->can('programacion_turno.ver'), 403);

        $lider        = Auth::user();
        $semanaInicio = $this->proximoDiaEjecucion($lider->empresa_id)->toDateString();

        $programaciones = ProgramacionTurno::where('lider_id', $lider->id)
            ->where('semana_inicio', $semanaInicio)
            ->get();

        if ($programaciones->isEmpty()) {
            return back()->with('warning', 'No hay programaciones guardadas para exportar.');
        }

        $userIds    = $programaciones->pluck('user_id');
        $horarioIds = $programaciones->pluck('horario_id')->unique();

        $usuarios = User::whereIn('id', $userIds)->get()->keyBy('id');

        $horActualIds = $usuarios->pluck('horario_id')->filter()->unique();
        $todosHorIds  = $horarioIds->merge($horActualIds)->unique();

        $horarios = Horario::whereIn('id', $todosHorIds)->pluck('nombre', 'id');
        $cargos   = Cargo::whereIn('id', $usuarios->pluck('cargo_id')->filter()->unique())->pluck('nombre', 'id');
        $deptos   = Departamento::whereIn('id', $usuarios->pluck('departamento_id')->filter()->unique())->pluck('nombre', 'id');

        // Permisos aprobados que se solapan con la semana
        $hoy       = Carbon::today()->toDateString();
        $semanaFin = Carbon::parse($semanaInicio)->addDays(6)->toDateString();

        $permisosMap = Permiso::whereIn('user_id', $userIds)
            ->where('estado', 'aprobado')
            ->where(function ($q) use ($hoy, $semanaFin) {
                $q->where(function ($q2) use ($hoy, $semanaFin) {
                    $q2->whereNotNull('fecha_inicio')
                       ->where('fecha_inicio', '<=', $semanaFin . ' 23:59:59')
                       ->where('fecha_fin',    '>=', $hoy . ' 00:00:00');
                })->orWhere(function ($q2) use ($hoy, $semanaFin) {
                    $q2->whereNull('fecha_inicio')
                       ->whereBetween('fecha', [$hoy, $semanaFin]);
                });
            })
            ->with('tipoPermiso')
            ->get()
            ->groupBy('user_id');

        $highlightRows = [];
        $rows = $programaciones->map(function ($prog) use ($usuarios, $horarios, $cargos, $deptos, $permisosMap) {
            $user = $usuarios->get($prog->user_id);
            if (!$user) return null;

            $permisos     = $permisosMap->get($user->id, collect());
            $permisoTexto = $permisos->map(fn($p) =>
                ($p->tipoPermiso?->nombre ?? 'Permiso') .
                ($p->fecha_inicio ? ' ' . $p->fecha_inicio->format('d/m') . '-' . $p->fecha_fin?->format('d/m') : '')
            )->implode(', ');

            return [
                'Empleado'         => $user->name,
                'Cargo'            => $cargos[$user->cargo_id] ?? '—',
                'Departamento'     => $deptos[$user->departamento_id] ?? '—',
                'Turno Actual'     => $horarios[$user->horario_id] ?? '—',
                'Turno Programado' => $horarios[$prog->horario_id] ?? '—',
                'Semana Inicio'    => $prog->semana_inicio,
                'Permiso'          => $permisoTexto ?: '—',
            ];
        })->filter()->values()->toArray();

        // Detectar índices (0-based) de filas con permiso activo
        foreach ($rows as $i => $row) {
            if (($row['Permiso'] ?? '—') !== '—') {
                $highlightRows[] = $i;
            }
        }

        $filename = 'programacion_turno_' . $semanaInicio . '.xlsx';

        return Excel::download(new ProgramacionTurnoExport($rows, $highlightRows), $filename);
    }

    /**
     * Elimina una entrada individual de programación.
     * Solo puede eliminar entradas propias del líder autenticado.
     */
    public function destroy(int $id): JsonResponse
    {
        abort_unless(Auth::user()->can('programacion_turno.eliminar'), 403);

        $deleted = ProgramacionTurno::where('id', $id)
            ->where('lider_id', Auth::id())
            ->delete();

        if (!$deleted) {
            return response()->json(['message' => 'Programación no encontrada.'], 404);
        }

        return response()->json(['message' => 'Programación eliminada.']);
    }
}
