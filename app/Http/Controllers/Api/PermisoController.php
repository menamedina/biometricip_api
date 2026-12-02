<?php

namespace App\Http\Controllers\Api;

use App\Helpers\TenantHelper;
use App\Http\Controllers\Controller;
use App\Mail\PermisoSolicitadoMail;
use App\Models\Permiso;
use App\Models\TipoPermiso;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PermisoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $authUser = $request->user();
        Log::info('[Permisos.index] inicio', ['user_id' => $authUser->id, 'role' => $authUser->role]);

        // Scope de visibilidad: empleado → solo suyos; líder → su equipo; admin → todos
        $scopeIds = null;
        if ($authUser->cannot('permisos.ver')) {
            $scopeIds = [$authUser->id];
            Log::info('[Permisos.index] scope: solo suyos', ['scopeIds' => $scopeIds]);
        } else {
            $equipoIds = $authUser->equipoIds();
            if ($authUser->ver_todos || count($equipoIds) > 1) {
                $scopeIds = $equipoIds;
            } else {
                // Tiene el permiso Spatie pero no es líder ni admin total → solo los suyos
                $scopeIds = [$authUser->id];
            }
        }

        $query = Permiso::with('tipoPermiso')
            ->orderByRaw('COALESCE(fecha_inicio, fecha) DESC');

        if ($scopeIds !== null) {
            if ($request->filled('user_id') && in_array((int) $request->user_id, $scopeIds)) {
                $query->where('user_id', $request->user_id);
            } else {
                // Ver los permisos del equipo + los que el usuario creó (aunque sean de fuera del equipo)
                $query->where(function ($q) use ($scopeIds, $authUser) {
                    $q->whereIn('user_id', $scopeIds)
                      ->orWhere('creado_por', $authUser->id);
                });
            }
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('estado'))   $query->where('estado', $request->estado);
        // Filtro por solapamiento de rango: muestra permisos que cubren algún día del periodo buscado
        // Condición: fecha_inicio <= date_to AND fecha_fin >= date_from
        if ($request->filled('date_from')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('fecha_fin', '>=', $request->date_from)
                  ->orWhere(function ($q2) use ($request) {
                      $q2->whereNull('fecha_fin')->whereDate('fecha', '>=', $request->date_from);
                  });
            });
        }
        if ($request->filled('date_to')) {
            $query->where(function ($q) use ($request) {
                $q->whereDate('fecha_inicio', '<=', $request->date_to)
                  ->orWhere(function ($q2) use ($request) {
                      $q2->whereNull('fecha_inicio')->whereDate('fecha', '<=', $request->date_to);
                  });
            });
        }

        try {
            $permisos = $query->paginate($request->per_page ?? 30);
            Log::info('[Permisos.index] query ok', ['total' => $permisos->total()]);
        } catch (\Throwable $e) {
            Log::error('[Permisos.index] query falló', ['error' => $e->getMessage()]);
            throw $e;
        }

        // Adjuntar datos de usuarios desde BD central
        $allUserIds = $permisos->pluck('user_id')
            ->merge($permisos->pluck('creado_por'))
            ->merge($permisos->pluck('aprobado_por'))
            ->filter()->unique()->toArray();
        $users = User::whereIn('id', $allUserIds)->get(['id','name','codigo_empleado'])->keyBy('id');

        $permisos->getCollection()->transform(function ($p) use ($users) {
            $p->user        = $users[$p->user_id] ?? null;
            $p->creador     = $users[$p->creado_por] ?? null;
            $p->aprobador   = $users[$p->aprobado_por] ?? null;
            return $p;
        });

        return response()->json($permisos);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id'         => 'required|integer',
            'tipo_permiso_id' => 'required|integer',
            'fecha_inicio'    => 'required|date',
            'fecha_fin'       => 'required|date|after:fecha_inicio',
            'motivo'          => 'nullable|string|max:500',
        ]);
        $data['fecha']      = Carbon::parse($data['fecha_inicio'])->toDateString();
        $data['estado']     = 'pendiente';
        $data['creado_por'] = $request->user()->id;

        $permiso = Permiso::create($data);
        $permiso->load('tipoPermiso');
        $empleado = User::find($data['user_id'], ['id','name','codigo_empleado','lider_id','empresa_id']);
        $permiso->user = $empleado;

        // Notificar al jefe inmediato del empleado asignado al permiso
        if ($empleado && $empleado->lider_id) {
            $lider = User::find($empleado->lider_id, ['id','name','email']);
            if ($lider && $lider->email) {
                $permisoData = [
                    'id'          => $permiso->id,
                    'tipo'        => $permiso->tipoPermiso->nombre ?? ($permiso->tipo ?? '—'),
                    'fecha_inicio' => $permiso->fecha_inicio
                        ? $permiso->fecha_inicio->format('d/m/Y H:i')
                        : ($permiso->fecha ? $permiso->fecha->format('d/m/Y') : '—'),
                    'fecha_fin'   => $permiso->fecha_fin
                        ? $permiso->fecha_fin->format('d/m/Y H:i')
                        : '—',
                    'motivo'      => $permiso->motivo,
                ];
                $empresaId = $empleado->empresa_id;
                try {
                    Mail::to($lider->email)->send(
                        new PermisoSolicitadoMail($lider, $empleado, $permisoData, $empresaId)
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('PermisoController: fallo envío email al lider', [
                        'lider_id' => $lider->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json(['data' => $permiso], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $permiso = Permiso::findOrFail($id);
        $data = $request->validate([
            'user_id'         => 'sometimes|integer',
            'tipo_permiso_id' => 'sometimes|integer',
            'fecha_inicio'    => 'sometimes|date',
            'fecha_fin'       => 'sometimes|date|after:fecha_inicio',
            'motivo'          => 'nullable|string|max:500',
        ]);
        $permiso->update($data);
        $permiso->load('tipoPermiso');
        return response()->json(['data' => $permiso]);
    }

    public function aprobar(Request $request, int $id): JsonResponse
    {
        $permiso = Permiso::findOrFail($id);
        $permiso->update([
            'estado'       => 'aprobado',
            'aprobado_por' => $request->user()->id,
        ]);
        return response()->json(['message' => 'Permiso aprobado.', 'data' => $permiso]);
    }

    public function rechazar(Request $request, int $id): JsonResponse
    {
        $permiso = Permiso::findOrFail($id);
        $permiso->update([
            'estado'       => 'rechazado',
            'aprobado_por' => $request->user()->id,
        ]);
        return response()->json(['message' => 'Permiso rechazado.', 'data' => $permiso]);
    }

    public function destroy(int $id): JsonResponse
    {
        Permiso::findOrFail($id)->delete();
        return response()->json(['message' => 'Permiso eliminado.']);
    }

    public function tiposPermiso(): JsonResponse
    {
        $tipos = TipoPermiso::where('is_active', true)->orderBy('nombre')->get();
        return response()->json($tipos);
    }

    public function aprobarEmail(Request $request, int $id)
    {
        return $this->resolverEmail($request, $id, 'aprobado', 'Permiso aprobado correctamente.');
    }

    public function rechazarEmail(Request $request, int $id)
    {
        return $this->resolverEmail($request, $id, 'rechazado', 'Permiso rechazado.');
    }

    private function resolverEmail(Request $request, int $id, string $estado, string $mensaje)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'El enlace no es valido o ha expirado.');
        }

        $empresaId = (int) $request->query('empresa_id');
        $liderId   = (int) $request->query('lider_id');

        if (! $empresaId) {
            abort(400, 'Parametros invalidos.');
        }

        TenantHelper::switchTenant($empresaId);

        $permiso = Permiso::find($id);

        if (! $permiso) {
            return response()->view('emails.permiso-email-resultado', [
                'mensaje' => 'El permiso no existe.',
                'tipo'    => 'error',
            ]);
        }

        if ($permiso->estado !== 'pendiente') {
            return response()->view('emails.permiso-email-resultado', [
                'mensaje' => 'Este permiso ya fue procesado (estado actual: ' . $permiso->estado . ').',
                'tipo'    => 'info',
            ]);
        }

        $permiso->update([
            'estado'       => $estado,
            'aprobado_por' => $liderId ?: null,
        ]);

        return response()->view('emails.permiso-email-resultado', [
            'mensaje' => $mensaje,
            'tipo'    => $estado === 'aprobado' ? 'success' : 'danger',
        ]);
    }
}
