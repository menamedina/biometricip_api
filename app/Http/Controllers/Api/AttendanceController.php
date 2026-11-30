<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendancePhoto;
use App\Models\AttendanceRecord;
use App\Models\Cargo;
use App\Models\Departamento;
use App\Models\Horario;
use App\Models\Sede;
use App\Models\User;
use App\Models\UserImagen;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    private function attendanceScopeUserIds(User $user): \Illuminate\Support\Collection
    {
        if ($user->ver_todos) {
            return User::where('empresa_id', $user->empresa_id)->pluck('id');
        }

        return collect([$user->id]);
    }

    public function index(Request $request): JsonResponse
    {
        $scopeUserIds = $this->attendanceScopeUserIds($request->user());
        $query = AttendanceRecord::select(
                'id','user_id','sede_id','horario_id','tipo','fecha_hora','metodo',
                'qr_validado','geocerca_validada','distancia_oficina_mts','observacion','foto_evidencia',
                'lat','lng'
            )
            ->with([
                'user:id,name,cedula,codigo_empleado,role,departamento_id,cargo_id,empresa_id',
                'sede:id,nombre',
                'horario:id,nombre',
                'horario.dias',
            ]);

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('fecha_hora', [
                $request->date_from . ' 00:00:00',
                $request->date_to   . ' 23:59:59',
            ]);
        } else {
            $query->whereDate('fecha_hora', $request->date ?? today());
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('sede_id')) {
            $query->where('sede_id', $request->sede_id);
        }

        if ($request->filled('metodo')) {
            $query->where('metodo', $request->metodo);
        }

        if ($scopeUserIds !== null) {
            $query->whereIn('user_id', $scopeUserIds);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('horario_id')) {
            $query->where('horario_id', $request->horario_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $userIds = User::where('name', 'like', "%{$search}%")
                ->orWhere('cedula', 'like', "%{$search}%")
                ->orWhere('codigo_empleado', 'like', "%{$search}%")
                ->pluck('id');
            $query->whereIn('user_id', $userIds);
        }

        if ($request->boolean('only_mine')) {
            $query->where('user_id', $request->user()->id);
        }

        $records = $query->orderBy('fecha_hora', 'desc')->paginate($request->per_page ?? 50);

        // Adjuntar thumbnail de foto de perfil (1 sola consulta para toda la página)
        $userIds    = $records->pluck('user_id')->filter()->unique()->values()->all();
        $thumbnails = UserImagen::whereIn('user_id', $userIds)
            ->get(['user_id', 'imagen_thumbnail'])
            ->keyBy('user_id');

        $records->getCollection()->transform(function ($record) use ($thumbnails) {
            $record->foto_perfil_thumbnail = $thumbnails->get($record->user_id)?->imagen_thumbnail;
            return $record;
        });

        return response()->json($records);
    }

    public function clock(Request $request): JsonResponse
    {
        Log::info('=== CLOCK REQUEST RECIBIDO ===', [
            'lat' => $request->lat,
            'lng' => $request->lng,
            'tipo' => $request->tipo,
            'metodo' => $request->metodo,
            'user_id' => $request->user()?->id,
        ]);

        $request->validate([
            'qr_value'       => 'nullable|string',
            'lat'            => 'nullable|numeric|between:-90,90',
            'lng'            => 'nullable|numeric|between:-180,180',
            'accuracy'       => 'nullable|integer|min:0',
            'metodo'         => 'required|in:qr,biometrico,reconocimiento_facial,foto',
            'foto_evidencia' => 'nullable|string',
            'tipo'           => 'nullable|in:entrada,salida',
            'kiosco_user_id' => 'nullable|integer',
        ]);

        $authUser = $request->user();

        // En modo kiosco: el usuario autenticado es el kiosco, pero registra
        // la asistencia del empleado identificado por reconocimiento facial.
        if ($authUser->tipo === 'kiosco' && $request->filled('kiosco_user_id')) {
            $user = User::where('id', $request->kiosco_user_id)
                ->where('empresa_id', $authUser->empresa_id)
                ->where('is_active', true)
                ->firstOrFail();
        } else {
            $user = $authUser;
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'Usuario inactivo.'], 403);
        }

        // Cargar horario del empleado (snapshot para guardar en el registro)
        $horario = $user->horario_id ? Horario::find($user->horario_id) : null;

        $qrValidado = false;
        $sede = null;
        $qrData = null;

        if ($request->metodo === 'reconocimiento_facial') {
            // En modo kiosco: usar la sede asignada al kiosco o al empleado
            $sedeId = $authUser->sede_id ?? $user->sede_id;
            if ($sedeId) {
                $sede = Sede::where('id', $sedeId)->where('is_active', true)->first();
            }
            if (!$sede) {
                // Fallback: primera sede activa de la empresa
                $sede = Sede::where('is_active', true)->first();
            }
            if (!$sede) {
                return response()->json(['message' => 'No hay sedes activas registradas.'], 422);
            }
            $qrValidado = false;
        } elseif ($request->metodo === 'foto') {
            // Usar la sede enviada por la app (seleccionada por el usuario)
            if (!$request->filled('sede_id')) {
                return response()->json(['message' => 'Sede no especificada.'], 422);
            }
            $sede = Sede::where('id', $request->sede_id)->where('is_active', true)->first();
            if (!$sede) {
                return response()->json(['message' => 'Sede no encontrada o inactiva.'], 422);
            }
            $qrValidado = false;
        } else {
            $qrData = json_decode($request->qr_value, true);
            if (!$qrData || !isset($qrData['s'])) {
                return response()->json(['message' => 'QR inválido.'], 422);
            }

            $sede = Sede::where('codigo', $qrData['s'])->first();
            if (!$sede || !$sede->is_active) {
                return response()->json(['message' => 'Sede no encontrada o inactiva.'], 422);
            }

            $isStatic   = ($qrData['v'] ?? 1) === 2;
            $isDoble    = $isStatic && ($qrData['dr'] ?? 0) === 1;
            $qrValidado = $isDoble
                ? $sede->validateDobleRegistroStaticQRValue($request->qr_value)
                : ($isStatic
                    ? $sede->validateStaticQRValue($request->qr_value)
                    : $sede->validateQRValue($request->qr_value));
            if (!$qrValidado) {
                return response()->json(['message' => 'El código QR no es válido o ha expirado.'], 422);
            }
        }

        // Sede remota autorizada: omitir geocerca completamente
        $esMarcacionRemota = ($sede->permite_marcacion_remota ?? false)
            && ($user->marcacion_global ?? false);

        if ($esMarcacionRemota) {
            $distancia        = 0;
            $geocercaValidada = true;
            Log::info('=== MARCACION REMOTA (sin geocerca) ===', [
                'user_id'    => $user->id,
                'sede'       => $sede->nombre,
                'user_lat'   => $request->lat,
                'user_lng'   => $request->lng,
            ]);
        } else {
            $distancia = $this->calcularDistancia(
                (float) $request->lat,
                (float) $request->lng,
                (float) $sede->lat,
                (float) $sede->lng
            );

            Log::info('=== GEOCERCA DEBUG ===', [
                'user_lat' => $request->lat,
                'user_lng' => $request->lng,
                'sede_lat' => $sede->lat,
                'sede_lng' => $sede->lng,
                'sede_nombre' => $sede->nombre,
                'distancia_calculada_mts' => round($distancia, 2),
                'radio_permitido_mts' => $sede->radio_mts,
                'dentro_de_geocerca' => $distancia <= $sede->radio_mts,
                'metodo' => $request->metodo,
            ]);

            $accuracy = min((int) $request->input('accuracy', 0), 250);
            $geocercaValidada = $distancia <= ($sede->radio_mts + $accuracy);
            if (!$geocercaValidada && $request->metodo !== 'foto') {
                return response()->json([
                    'message' => 'Estás fuera del rango permitido de la oficina.',
                    'distancia_mts' => round($distancia, 2),
                    'radio_permitido_mts' => $sede->radio_mts,
                ], 422);
            }
        }

        $fotoBase64 = null;
        $thumbBase64 = null;
        if ($request->filled('foto_evidencia')) {
            Log::info('[FOTO] procesando foto', ['empresa_id' => $authUser->empresa_id, 'foto_len' => strlen($request->foto_evidencia)]);
            [$fotoBase64, $thumbBase64] = $this->procesarFoto($request->foto_evidencia, (int) $authUser->empresa_id);
            Log::info('[FOTO] resultado', ['thumb_path' => $thumbBase64 ?? 'null']);
        } else {
            Log::info('[FOTO] sin foto_evidencia en el request');
        }

        $fechaHora = Carbon::now(config('app.timezone'));
        $hoy       = $fechaHora->toDateString();

        // ── Doble registro automático ────────────────────────────────────────
        // Se activa si: QR tiene dr:1, la sede actual es doble_registro=1,
        // o el tipo no fue enviado (app omite tipo en sedes doble registro).
        $qrEsDoble = isset($qrData['dr']) && $qrData['dr'] === 1;

        // ── Último registro del empleado ─────────────────────────────────────
        // Se busca dentro de una ventana de 36 horas para soportar turnos nocturnos
        // que cruzan la medianoche (ej: entrada 22:00 día 1, salida 06:00 día 2).
        // Si se usara solo la fecha de hoy, la entrada nocturna del día anterior
        // no sería encontrada y el sistema crearía otra entrada incorrectamente.
        // Con 36 horas se cubre cualquier turno realista; si el empleado lleva más
        // de 36 horas sin registrar, se trata como inicio de jornada (entrada).
        $ventanaNocturna = Carbon::now(config('app.timezone'))->subHours(36);
        $ultimoRegistro = AttendanceRecord::where('user_id', $user->id)
            ->where('fecha_hora', '>=', $ventanaNocturna)
            ->orderBy('fecha_hora', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        $sedeAnterior = $ultimoRegistro ? Sede::find($ultimoRegistro->sede_id) : null;

        $activarDoble = $qrEsDoble
            || $sede->doble_registro
            || ($sedeAnterior && $sedeAnterior->doble_registro);

        if ($activarDoble && $sedeAnterior && $sedeAnterior->id !== $sede->id) {
            // ── Caso A: Cambio de sede ──
            // Salida automática de la sede anterior + Entrada a la sede nueva
            $recordSalida = AttendanceRecord::create([
                'user_id'               => $user->id,
                'sede_id'               => $sedeAnterior->id,
                'horario_id'            => $horario?->id,
                'tipo'                  => 'salida',
                'lat'                   => $request->lat,
                'lng'                   => $request->lng,
                'foto_evidencia'        => null,
                'metodo'                => $request->metodo,
                'qr_validado'           => $qrValidado,
                'geocerca_validada'     => $geocercaValidada,
                'distancia_oficina_mts' => round($distancia, 2),
                'fecha_hora'            => $fechaHora,
            ]);

            $record = AttendanceRecord::create([
                'user_id'               => $user->id,
                'sede_id'               => $sede->id,
                'horario_id'            => $horario?->id,
                'tipo'                  => 'entrada',
                'lat'                   => $request->lat,
                'lng'                   => $request->lng,
                'foto_evidencia'        => $thumbBase64 ? 'base64' : null,
                'metodo'                => $request->metodo,
                'qr_validado'           => $qrValidado,
                'geocerca_validada'     => $geocercaValidada,
                'distancia_oficina_mts' => round($distancia, 2),
                'fecha_hora'            => $fechaHora,
            ]);

            if ($thumbBase64) {
                AttendancePhoto::create([
                    'attendance_record_id' => $record->id,
                    // 'foto_base64'       => null, // ya no se almacena la foto completa
                    'thumbnail_path'       => $thumbBase64,
                ]);
            }

            $record->load(['user', 'sede']);

            return response()->json([
                'message'        => 'Asistencia registrada correctamente.',
                'doble_registro' => true,
                'data'           => $record,
                'data_salida'    => $recordSalida,
            ], 201);
        }

        if ($activarDoble && $ultimoRegistro && $ultimoRegistro->sede_id === $sede->id
            && $ultimoRegistro->tipo === 'entrada') {
            // ── Caso B: Misma sede doble, último fue entrada → solo salida ──
            // La entrada a otra sede se hace cuando el usuario seleccione otra sede
            $record = AttendanceRecord::create([
                'user_id'               => $user->id,
                'sede_id'               => $sede->id,
                'horario_id'            => $horario?->id,
                'tipo'                  => 'salida',
                'lat'                   => $request->lat,
                'lng'                   => $request->lng,
                'foto_evidencia'        => $thumbBase64 ? 'base64' : null,
                'metodo'                => $request->metodo,
                'qr_validado'           => $qrValidado,
                'geocerca_validada'     => $geocercaValidada,
                'distancia_oficina_mts' => round($distancia, 2),
                'fecha_hora'            => $fechaHora,
            ]);

            if ($thumbBase64) {
                AttendancePhoto::create([
                    'attendance_record_id' => $record->id,
                    // 'foto_base64'       => null, // ya no se almacena la foto completa
                    'thumbnail_path'       => $thumbBase64,
                ]);
            }

            $record->load(['user', 'sede']);

            return response()->json([
                'message' => 'Salida registrada correctamente.',
                'data'    => $record,
            ], 201);
        }

        // ── Registro normal (un solo registro) ──────────────────────────────
        // Doble registro misma sede con último=salida → solo entrada (re-ingreso).
        // O registro normal con tipo explícito desde la app.
        $tipoFinal = $request->tipo;
        if ($tipoFinal === null) {
            if ($ultimoRegistro && $ultimoRegistro->tipo === 'entrada' && $ultimoRegistro->sede_id === $sede->id) {
                $tipoFinal = 'salida';
            } else {
                $tipoFinal = 'entrada';
            }
        }

        // ── Validación: no permitir entrada si hay entrada abierta en otra sede ──
        if ($tipoFinal === 'entrada' && $ultimoRegistro
            && $ultimoRegistro->tipo === 'entrada'
            && $ultimoRegistro->sede_id !== $sede->id) {
            $sedeAbierta = Sede::find($ultimoRegistro->sede_id);
            $nombreSedeAbierta = $sedeAbierta ? $sedeAbierta->nombre : 'otra sede';
            return response()->json([
                'message' => "Debes registrar salida de {$nombreSedeAbierta} antes de entrar a otra sede.",
            ], 422);
        }

        $record = AttendanceRecord::create([
            'user_id'               => $user->id,
            'sede_id'               => $sede->id,
            'horario_id'            => $horario?->id,
            'tipo'                  => $tipoFinal,
            'lat'                   => $request->lat,
            'lng'                   => $request->lng,
            'foto_evidencia'        => $thumbBase64 ? 'base64' : null,
            'metodo'                => $request->metodo,
            'qr_validado'           => $qrValidado,
            'geocerca_validada'     => $geocercaValidada,
            'distancia_oficina_mts' => round($distancia, 2),
            'fecha_hora'            => $fechaHora,
        ]);

        if ($thumbBase64) {
            AttendancePhoto::create([
                'attendance_record_id' => $record->id,
                // 'foto_base64'       => null, // ya no se almacena la foto completa
                'thumbnail_path'       => $thumbBase64,
            ]);
        }

        $record->load(['user', 'sede']);

        return response()->json([
            'message' => 'Asistencia registrada correctamente.',
            'data'    => $record,
        ], 201);
    }

    public function offlineSync(Request $request): JsonResponse
    {
        $request->validate([
            'qr_value'         => 'required|string',
            'tipo'             => 'required|in:entrada,salida',
            'client_timestamp' => 'nullable|integer',
            'client_lat'       => 'nullable|numeric',
            'client_lng'       => 'nullable|numeric',
        ]);

        $user = $request->user();

        if (!$user->is_active) {
            return response()->json(['message' => 'Usuario inactivo.'], 403);
        }

        // Extraer datos del QR
        $qrData = json_decode($request->qr_value, true);
        if (!$qrData || !isset($qrData['s'])) {
            return response()->json(['message' => 'QR invalido o incompleto.'], 422);
        }

        $isStatic = ($qrData['v'] ?? 1) === 2;

        // Para QR dinámico se requieren los campos de tiempo y hash
        if (!$isStatic && !isset($qrData['t'], $qrData['h'], $qrData['lat'], $qrData['lng'])) {
            return response()->json(['message' => 'QR invalido o incompleto.'], 422);
        }

        $sede = Sede::where('codigo', $qrData['s'])->first();
        if (!$sede || !$sede->is_active) {
            return response()->json(['message' => 'Sede no encontrada o inactiva.'], 422);
        }

        // Determinar timestamp del registro
        if ($isStatic) {
            if (!$request->filled('client_timestamp')) {
                return response()->json(['message' => 'client_timestamp requerido para QR estático.'], 422);
            }
            $qrTimestamp = (int) $request->client_timestamp;
        } else {
            $qrTimestamp = (int) $qrData['t'] * 30;
        }

        $fechaHoraQr = Carbon::createFromTimestamp($qrTimestamp);

        // Rechazar si el QR tiene mas de 24 horas
        if ($fechaHoraQr->diffInHours(now(), false) > 24) {
            return response()->json(['message' => 'Registro offline demasiado antiguo (mayor a 24 horas).'], 422);
        }

        // Deteccion de duplicados: mismo usuario, tipo y hora del QR dentro de 2 minutos
        $duplicate = AttendanceRecord::where('user_id', $user->id)
            ->where('tipo', $request->tipo)
            ->where('fecha_hora', '>=', $fechaHoraQr->copy()->subMinutes(2))
            ->where('fecha_hora', '<=', $fechaHoraQr->copy()->addMinutes(2))
            ->exists();

        if ($duplicate) {
            return response()->json(['message' => 'Registro duplicado.'], 422);
        }

        // Validar QR según su tipo
        if ($isStatic) {
            $qrValidado = $sede->validateStaticQRValue($request->qr_value);
        } else {
            $qrValidado = $sede->validateQRValueAtTime($request->qr_value, $qrTimestamp);
        }
        if (!$qrValidado) {
            return response()->json(['message' => 'El codigo QR no es valido.'], 422);
        }

        // Validar secuencia contra registros anteriores a la hora del QR
        $ultimoTipo = AttendanceRecord::where('user_id', $user->id)
            ->where('fecha_hora', '<', $fechaHoraQr)
            ->orderBy('fecha_hora', 'desc')
            ->orderBy('id', 'desc')
            ->value('tipo');

        $permitidos = match ($ultimoTipo) {
            null, 'salida' => ['entrada'],
            'entrada'      => ['salida'],
            default        => ['entrada'],
        };

        if (!in_array($request->tipo, $permitidos)) {
            $esperado = $permitidos[0] === 'entrada' ? 'Entrada' : 'Salida';
            return response()->json([
                'message' => "Marcacion no permitida. El siguiente paso era: {$esperado}.",
            ], 422);
        }

        $horario = $user->horario_id ? Horario::find($user->horario_id) : null;

        // Para QR estático: usar coordenadas del cliente si vienen, si no las de la sede
        // Para QR dinámico: las coordenadas vienen en el propio QR (kiosco)
        $recordLat = $isStatic
            ? ($request->filled('client_lat') ? (float) $request->client_lat : (float) $qrData['lat'])
            : (float) $qrData['lat'];
        $recordLng = $isStatic
            ? ($request->filled('client_lng') ? (float) $request->client_lng : (float) $qrData['lng'])
            : (float) $qrData['lng'];

        $record = AttendanceRecord::create([
            'user_id'                   => $user->id,
            'sede_id'                   => $sede->id,
            'horario_id'                => $horario?->id,
            'tipo'                      => $request->tipo,
            'lat'                       => $recordLat,
            'lng'                       => $recordLng,
            'metodo'                    => 'qr',
            'qr_validado'               => true,
            'geocerca_validada'         => true,
            'distancia_oficina_mts'     => 0,
            'fecha_hora'                => $fechaHoraQr,
            'es_sincronizacion_offline' => true,
        ]);

        $record->load(['user', 'sede']);

        return response()->json([
            'message' => 'Registro offline sincronizado correctamente.',
            'data'    => $record,
        ], 201);
    }

    public function getPhoto(int $id): JsonResponse
    {
        $scopeUserIds = $this->attendanceScopeUserIds(request()->user());
        $photo = AttendancePhoto::where('attendance_record_id', $id)
            ->when($scopeUserIds !== null, function ($query) use ($scopeUserIds) {
                $query->whereHas('attendanceRecord', fn ($recordQuery) =>
                    $recordQuery->whereIn('user_id', $scopeUserIds)
                );
            })
            ->first();

        if (!$photo) {
            return response()->json(['message' => 'Sin foto'], 404);
        }

        // Leer desde disco si tiene thumbnail_path
        if ($photo->thumbnail_path && Storage::disk('local')->exists($photo->thumbnail_path)) {
            $ext        = pathinfo($photo->thumbnail_path, PATHINFO_EXTENSION);
            $mime       = match ($ext) { 'png' => 'image/png', 'webp' => 'image/webp', default => 'image/jpeg' };
            $content    = Storage::disk('local')->get($photo->thumbnail_path);
            $fotoBase64 = 'data:' . $mime . ';base64,' . base64_encode($content);
            return response()->json(['foto_base64' => $fotoBase64]);
        }

        // Fallback para registros antiguos con base64 en BD
        return response()->json(['foto_base64' => $photo->foto_base64]);
    }

    public function myReport(Request $request): JsonResponse
    {
        $user  = $request->user();
        $year  = (int) ($request->year  ?? now()->year);
        $month = (int) ($request->month ?? now()->month);

        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end   = $start->copy()->endOfMonth()->endOfDay();

        // Mes anterior para comparativas
        $prevStart = $start->copy()->subMonth()->startOfDay();
        $prevEnd   = $start->copy()->subMonth()->endOfMonth()->endOfDay();

        $records = AttendanceRecord::with(['horario.dias'])->where('user_id', $user->id)
            ->whereBetween('fecha_hora', [$start, $end])
            ->orderBy('fecha_hora')
            ->get();

        $prevRecords = AttendanceRecord::with(['horario.dias'])->where('user_id', $user->id)
            ->whereBetween('fecha_hora', [$prevStart, $prevEnd])
            ->get();

        // Días laborados (días con al menos una entrada)
        $diasLaborados = $records->where('tipo', 'entrada')
            ->groupBy(fn($r) => Carbon::parse($r->fecha_hora)->toDateString())
            ->count();

        $prevDiasLaborados = $prevRecords->where('tipo', 'entrada')
            ->groupBy(fn($r) => Carbon::parse($r->fecha_hora)->toDateString())
            ->count();

        // Entradas y salidas
        $entradas     = $records->where('tipo', 'entrada')->count();
        $salidas      = $records->where('tipo', 'salida')->count();
        $prevEntradas = $prevRecords->where('tipo', 'entrada')->count();
        $prevSalidas  = $prevRecords->where('tipo', 'salida')->count();

        // Horas trabajadas (entrada+salida por día)
        $totalMinutos = 0;
        $horasPorDia  = [];

        $byDay = $records->groupBy(fn($r) => Carbon::parse($r->fecha_hora)->toDateString());
        foreach ($byDay as $day => $dayRecords) {
            $entrada = $dayRecords->where('tipo', 'entrada')->sortBy('fecha_hora')->first();
            $salida  = $dayRecords->where('tipo', 'salida')->sortByDesc('fecha_hora')->first();
            if ($entrada && $salida) {
                $mins = Carbon::parse($entrada->fecha_hora)->diffInMinutes(Carbon::parse($salida->fecha_hora));
                $totalMinutos += $mins;
                $horasPorDia[Carbon::parse($day)->day] = round($mins / 60, 1);
            } else {
                $horasPorDia[Carbon::parse($day)->day] = 0;
            }
        }

        // Tardanzas usando el día de semana específico del horario del registro
        $esTardanza = function ($r) {
            $horario = $r->horario;
            if (!$horario) {
                $limite = Carbon::parse($r->fecha_hora->toDateString() . ' 09:00:00');
                return Carbon::parse($r->fecha_hora)->gt($limite);
            }
            $diaSemana = Carbon::parse($r->fecha_hora)->isoWeekday(); // 1=Lun, 7=Dom
            $dia = $horario->dias->firstWhere('dia_semana', $diaSemana);
            if (!$dia || !$dia->hora_entrada) return false; // día no laboral
            $limite = Carbon::parse($r->fecha_hora->toDateString() . ' ' . $dia->hora_entrada)
                             ->addMinutes($dia->retardo_min ?? 0);
            return Carbon::parse($r->fecha_hora)->gt($limite);
        };

        $tardanzas     = $records->where('tipo', 'entrada')->filter($esTardanza)->count();
        $prevTardanzas = $prevRecords->where('tipo', 'entrada')->filter($esTardanza)->count();

        // Faltas (días hábiles sin entrada)
        $diasHabiles   = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end) && $cursor->lte(now())) {
            if (!$cursor->isWeekend()) $diasHabiles++;
            $cursor->addDay();
        }
        $faltas     = max(0, $diasHabiles - $diasLaborados);
        $prevFaltas = max(0, (int) $prevRecords->where('tipo','entrada')->groupBy(fn($r)=>Carbon::parse($r->fecha_hora)->toDateString())->count() > 0
            ? ($diasHabiles - $prevDiasLaborados) : 0);

        $pct = fn($cur, $prev) => $prev > 0 ? round((($cur - $prev) / $prev) * 100) : ($cur > 0 ? 100 : 0);

        return response()->json([
            'year'  => $year,
            'month' => $month,
            'dias_laborados'  => $diasLaborados,
            'horas_trabajadas' => [
                'horas'   => intdiv($totalMinutos, 60),
                'minutos' => $totalMinutos % 60,
            ],
            'tardanzas' => $tardanzas,
            'faltas'    => $faltas,
            'entradas'  => $entradas,
            'salidas'   => $salidas,
            'horas_por_dia' => empty($horasPorDia) ? new \stdClass() : $horasPorDia,
            'comparativa' => [
                'entradas_pct'   => $pct($entradas, $prevEntradas),
                'salidas_pct'    => $pct($salidas, $prevSalidas),
                'tardanzas_pct'  => $pct($tardanzas, $prevTardanzas),
                'faltas_pct'     => $pct($faltas, $prevFaltas),
            ],
        ]);
    }

    public function myHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $date = $request->date ?? today();

        // Registros del día solicitado (normalmente hoy)
        $records = AttendanceRecord::with('sede')
            ->where('user_id', $user->id)
            ->whereDate('fecha_hora', $date)
            ->orderBy('fecha_hora', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // ── Soporte para turnos nocturnos ────────────────────────────────────
        // Si hoy no hay registros y no se pasó una fecha explícita, verificar si
        // el empleado tiene una entrada abierta de las últimas 36 horas (turno
        // que inició ayer y aún no ha registrado salida).
        // Al incluir esa entrada en la respuesta, la app móvil puede mostrar
        // correctamente el botón "Registrar Salida" en lugar de "Registrar Entrada".
        if ($records->isEmpty() && !$request->filled('date')) {
            $ventana = Carbon::now(config('app.timezone'))->subHours(36);
            $ultimoAbsoluto = AttendanceRecord::with('sede')
                ->where('user_id', $user->id)
                ->where('fecha_hora', '>=', $ventana)
                ->orderBy('fecha_hora', 'desc')
                ->first();

            // Solo incluir si fue entrada (turno abierto pendiente de salida)
            if ($ultimoAbsoluto && $ultimoAbsoluto->tipo === 'entrada') {
                $records = collect([$ultimoAbsoluto]);
            }
        }

        return response()->json(['data' => $records]);
    }

    public function stats(Request $request): JsonResponse
    {
        $date = $request->date ?? today();

        $user = $request->user();
        $scopeUserIds = $this->attendanceScopeUserIds($user);
        $empresaId = $user->empresa_id;

        $empleadoIds = $scopeUserIds ?? User::where('empresa_id', $empresaId)
            ->where('role', 'empleado')
            ->where('is_active', true)
            ->pluck('id');

        $totalEmpleados = $empleadoIds->count();

        $presentesQuery = AttendanceRecord::whereDate('fecha_hora', $date)
            ->whereIn('tipo', ['entrada', 'regreso_almuerzo'])
            ->whereIn('user_id', $empleadoIds);
        $presentes = $presentesQuery->distinct('user_id')->count('user_id');

        $ausentes = $totalEmpleados - $presentes;

        $tardanzasQuery = AttendanceRecord::with(['horario.dias'])
            ->whereDate('fecha_hora', $date)
            ->where('tipo', 'entrada')
            ->whereIn('user_id', $empleadoIds);
        $tardanzas = $tardanzasQuery->get()
            ->filter(function ($r) {
                $horario = $r->horario;
                if (!$horario) {
                    $limite = Carbon::parse($r->fecha_hora->toDateString() . ' 09:00:00');
                    return Carbon::parse($r->fecha_hora)->gt($limite);
                }
                $diaSemana = Carbon::parse($r->fecha_hora)->isoWeekday();
                $dia = $horario->dias->firstWhere('dia_semana', $diaSemana);
                if (!$dia || !$dia->hora_entrada) return false;
                $limite = Carbon::parse($r->fecha_hora->toDateString() . ' ' . $dia->hora_entrada)
                                 ->addMinutes($dia->retardo_min ?? 0);
                return Carbon::parse($r->fecha_hora)->gt($limite);
            })->count();

        // Empleados actualmente en planta: último registro del día es entrada o regreso_almuerzo
        $ultimosPorUsuario = AttendanceRecord::whereDate('fecha_hora', $date)
            ->whereIn('user_id', $empleadoIds)
            ->orderBy('fecha_hora')
            ->get(['user_id', 'tipo'])
            ->groupBy('user_id')
            ->map(fn($rows) => $rows->last()->tipo);

        $enPlanta = $ultimosPorUsuario->filter(
            fn($tipo) => in_array($tipo, ['entrada', 'regreso_almuerzo'])
        )->count();

        // Empleados con algún registro hoy
        $enDia = AttendanceRecord::whereDate('fecha_hora', $date)
            ->whereIn('user_id', $empleadoIds)
            ->distinct('user_id')
            ->count('user_id');

        // Empleados con algún registro en el mes
        $enMes = AttendanceRecord::whereYear('fecha_hora', now()->year)
            ->whereMonth('fecha_hora', now()->month)
            ->whereIn('user_id', $empleadoIds)
            ->distinct('user_id')
            ->count('user_id');

        return response()->json([
            'total_empleados' => $totalEmpleados,
            'presentes'       => $presentes,
            'ausentes'        => max(0, $ausentes),
            'tardanzas'       => $tardanzas,
            'en_planta'       => $enPlanta,
            'en_dia'          => $enDia,
            'en_mes'          => $enMes,
        ]);
    }

    public function weeklyHours(Request $request): JsonResponse
    {
        $user        = $request->user();
        $scopeUserIds = $this->attendanceScopeUserIds($user);
        $startOfWeek = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $endOfWeek   = Carbon::now()->endOfWeek(Carbon::SUNDAY);

        $empleadoIds = $scopeUserIds ?? collect([$user->id]);

        $records = AttendanceRecord::whereBetween('fecha_hora', [$startOfWeek, $endOfWeek])
            ->whereIn('user_id', $empleadoIds)
            ->whereIn('tipo', ['entrada', 'salida'])
            ->orderBy('user_id')
            ->orderBy('fecha_hora')
            ->get(['user_id', 'tipo', 'fecha_hora']);

        $totalMinutes      = 0;
        $diasConAsistencia = collect();
        $empleadosActivos  = collect();

        $byUserDay = $records->groupBy(fn($r) =>
            $r->user_id . '_' . Carbon::parse($r->fecha_hora)->toDateString()
        );

        foreach ($byUserDay as $key => $dayRecords) {
            [$userId, $date] = explode('_', $key, 2);
            $empleadosActivos->push($userId);

            $entradas = $dayRecords->where('tipo', 'entrada')->sortBy('fecha_hora')->values();
            $salidas  = $dayRecords->where('tipo', 'salida')->sortBy('fecha_hora')->values();
            $pairs    = min($entradas->count(), $salidas->count());

            $minutesDia = 0;
            for ($i = 0; $i < $pairs; $i++) {
                $entrada = Carbon::parse($entradas[$i]->fecha_hora);
                $salida  = Carbon::parse($salidas[$i]->fecha_hora);
                if ($salida->gt($entrada)) {
                    $minutesDia += $entrada->diffInMinutes($salida);
                }
            }

            // Solo contar el día si tiene al menos un par entrada-salida completo
            if ($minutesDia > 0) {
                $totalMinutes += $minutesDia;
                $diasConAsistencia->push($date);
            }
        }

        $diasUnicos      = $diasConAsistencia->unique()->count();
        $empleadosUnicos = $empleadosActivos->unique()->count();

        $fmtHoras = fn(int $mins) => ($mins >= 60 ? intdiv($mins, 60) . 'h ' : '') . ($mins % 60) . 'm';
        $promMinutes = $diasUnicos > 0 ? intdiv($totalMinutes, $diasUnicos) : 0;

        return response()->json([
            'total_horas_semana'  => $fmtHoras($totalMinutes),
            'promedio_horas_dia'  => $fmtHoras($promMinutes),
            'dias_con_asistencia' => $diasUnicos,
            'empleados_activos'   => $empleadosUnicos,
            'semana_inicio'       => $startOfWeek->toDateString(),
            'semana_fin'          => $endOfWeek->toDateString(),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'tipo'        => 'required|in:entrada,salida',
            'fecha_hora'  => 'nullable|date',
            'sede_id'     => 'nullable|integer',
            'observacion' => 'required|string|max:1000',
        ]);

        $record = AttendanceRecord::findOrFail($id);
        $data = ['tipo' => $request->tipo];
        if ($request->filled('fecha_hora'))  $data['fecha_hora']  = $request->fecha_hora;
        if ($request->has('sede_id'))        $data['sede_id']     = $request->sede_id;
        if ($request->has('observacion'))    $data['observacion'] = $request->observacion;

        DB::connection('tenant')->statement('SET @audit_user_id = ?', [$request->user()->id]);
        $record->update($data);

        return response()->json([
            'message' => 'Registro actualizado correctamente.',
            'data'    => $record->fresh(['user', 'sede']),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->elimina_registro, 403, 'No tienes permiso para eliminar registros.');

        $request->validate([
            'observacion' => 'required|string|max:1000',
        ]);

        $record = AttendanceRecord::findOrFail($id);
        $record->observacion = $request->observacion;

        DB::connection('tenant')->statement('SET @audit_user_id = ?', [$request->user()->id]);
        $record->save();
        $record->delete();

        return response()->json(['message' => 'Registro eliminado correctamente.']);
    }

    public function storeManual(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('reportes.crear'), 403, 'No tienes permiso para crear registros manuales.');

        return $this->crearRegistroManual($request);
    }

    public function storeManualEquipo(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('asistencia.crear'), 403, 'No tienes permiso para crear registros manuales.');

        $request->validate([
            'user_id'     => 'required|integer|exists:users,id',
            'sede_id'     => 'required|integer',
            'tipo'        => 'required|in:entrada,salida',
            'fecha_hora'  => 'required|date',
            'observacion' => 'required|string|max:1000',
        ]);

        $authUser = $request->user();
        $empleadoQuery = User::where('id', $request->user_id)
            ->where('empresa_id', $authUser->empresa_id)
            ->where('is_active', true);

        if (!$authUser->ver_todos) {
            $empleadoQuery->where('lider_id', $authUser->id);
        }

        $empleado = $empleadoQuery->first();

        abort_unless($empleado, 403, 'Solo puedes crear registros para tus colaboradores.');

        return $this->crearRegistroManual($request, $empleado);
    }

    private function crearRegistroManual(Request $request, ?User $empleado = null): JsonResponse
    {
        $request->validate([
            'user_id'     => 'required|integer|exists:users,id',
            'sede_id'     => 'required|integer',
            'tipo'        => 'required|in:entrada,salida',
            'fecha_hora'  => 'required|date',
            'observacion' => 'required|string|max:1000',
        ]);

        $empleado ??= User::findOrFail($request->user_id);
        $horario = $empleado->horario_id ? Horario::find($empleado->horario_id) : null;

        $record = null;
        DB::connection('tenant')->transaction(function () use ($request, $empleado, $horario, &$record) {
            DB::connection('tenant')->statement('SET @audit_user_id = ?', [$request->user()->id]);
            $record = AttendanceRecord::create([
                'user_id'               => $empleado->id,
                'sede_id'               => $request->sede_id,
                'horario_id'            => $horario?->id,
                'tipo'                  => $request->tipo,
                'lat'                   => 0,
                'lng'                   => 0,
                'metodo'                => 'manual',
                'observacion'           => $request->observacion ?: null,
                'qr_validado'           => false,
                'geocerca_validada'     => false,
                'distancia_oficina_mts' => 0,
                'fecha_hora'            => $request->fecha_hora,
            ]);
        });

        $record->load(['user', 'sede']);

        return response()->json([
            'message' => 'Registro manual creado correctamente.',
            'data'    => $record,
        ], 201);
    }

    public function latestRecords(Request $request): JsonResponse
    {
        $limit = $request->limit ?? 20;

        $records = AttendanceRecord::with(['user', 'sede'])
            ->whereDate('fecha_hora', today())
            ->orderBy('fecha_hora', 'desc')
            ->take($limit)
            ->get();

        return response()->json(['data' => $records]);
    }

    private function calcularDistancia(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    private function procesarFoto(string $base64Data, int $empresaId): array
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $base64Data, $matches)) {
            return [null, null];
        }

        $imageType = $matches[1];
        $rawBase64 = substr($base64Data, strpos($base64Data, ',') + 1);
        $decoded   = base64_decode($rawBase64);

        if ($decoded === false) {
            return [null, null];
        }

        $thumbnailPath = $this->guardarThumbnailEnDisco($decoded, $imageType, $empresaId, 450, 800);

        // [null, path] — foto_base64 ya no se almacena, $thumbBase64 ahora contiene la ruta
        return [null, $thumbnailPath];
    }

    private function guardarThumbnailEnDisco(string $imageData, string $imageType, int $empresaId, int $width, int $height): ?string
    {
        Log::info('[FOTO] guardarThumbnail inicio', ['empresa_id' => $empresaId, 'imageType' => $imageType, 'data_len' => strlen($imageData)]);
        $src = imagecreatefromstring($imageData);
        if ($src === false) {
            Log::error('[FOTO] imagecreatefromstring falló');
            return null;
        }

        // Corregir rotación EXIF (JPEGs de celular vienen rotados)
        if ($imageType === 'jpeg' || $imageType === 'jpg') {
            $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($imageData));
            $orientation = $exif['Orientation'] ?? 1;
            $src = match ($orientation) {
                3 => imagerotate($src, 180, 0),
                6 => imagerotate($src, -90, 0),
                8 => imagerotate($src, 90, 0),
                default => $src,
            };
        }

        $origW = imagesx($src);
        $origH = imagesy($src);

        // Si la imagen es landscape (ancho > alto), adaptar dimensiones del thumb
        if ($origW > $origH) {
            [$width, $height] = [$height, $width]; // 450x800 → 800x450
        }

        $thumb = imagecreatetruecolor($width, $height);

        if (in_array($imageType, ['png', 'webp'])) {
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
        }

        imagecopyresampled($thumb, $src, 0, 0, 0, 0, $width, $height, $origW, $origH);
        imagedestroy($src);

        ob_start();
        match ($imageType) {
            'png'  => imagepng($thumb),
            'webp' => imagewebp($thumb),
            default => imagejpeg($thumb, null, 85),
        };
        $output = ob_get_clean();
        imagedestroy($thumb);

        if (!$output) {
            Log::error('[FOTO] ob_get_clean vacío, fallo al generar imagen');
            return null;
        }

        $ext      = in_array($imageType, ['png', 'webp']) ? $imageType : 'jpg';
        $mes      = now()->format('Ym'); // ej: 202611
        $filename = Str::uuid() . '.' . $ext;
        $path     = "fotos/{$empresaId}/{$mes}/{$filename}";

        $saved = Storage::disk('local')->put($path, $output);
        Log::info('[FOTO] Storage::put', ['path' => $path, 'saved' => $saved, 'size_bytes' => strlen($output)]);

        return $path;
    }

    public function employeesByFilter(Request $request): JsonResponse
    {
        $date   = $request->date ?? today();
        $filter = $request->filter ?? 'total'; // total | presentes | ausentes | tardanzas

        $user         = $request->user();
        $scopeUserIds = $this->attendanceScopeUserIds($user);
        $empresaId    = $user->empresa_id;

        $empleadoIds = $scopeUserIds ?? User::where('empresa_id', $empresaId)
            ->where('role', 'empleado')
            ->where('is_active', true)
            ->pluck('id');

        // IDs de presentes hoy (al menos una entrada o regreso_almuerzo)
        $presentesIds = AttendanceRecord::whereDate('fecha_hora', $date)
            ->whereIn('tipo', ['entrada', 'regreso_almuerzo'])
            ->whereIn('user_id', $empleadoIds)
            ->distinct('user_id')
            ->pluck('user_id');

        // IDs con tardanza
        $tardanzasIds = AttendanceRecord::with(['horario.dias'])
            ->whereDate('fecha_hora', $date)
            ->where('tipo', 'entrada')
            ->whereIn('user_id', $empleadoIds)
            ->get()
            ->filter(function ($r) {
                $horario = $r->horario;
                if (!$horario) {
                    $limite = Carbon::parse($r->fecha_hora->toDateString() . ' 09:00:00');
                    return Carbon::parse($r->fecha_hora)->gt($limite);
                }
                $diaSemana = Carbon::parse($r->fecha_hora)->isoWeekday();
                $dia = $horario->dias->firstWhere('dia_semana', $diaSemana);
                if (!$dia || !$dia->hora_entrada) return false;
                $limite = Carbon::parse($r->fecha_hora->toDateString() . ' ' . $dia->hora_entrada)
                                 ->addMinutes($dia->retardo_min ?? 0);
                return Carbon::parse($r->fecha_hora)->gt($limite);
            })->pluck('user_id')->unique();

        $ausentesIds = $empleadoIds->diff($presentesIds);

        $targetIds = match ($filter) {
            'presentes' => $presentesIds,
            'ausentes'  => $ausentesIds,
            'tardanzas' => $tardanzasIds,
            default     => $empleadoIds,
        };

        $users = User::whereIn('id', $targetIds)
            ->select('id', 'name', 'cedula', 'codigo_empleado', 'departamento_id', 'cargo_id', 'is_active')
            ->orderBy('name')
            ->get();

        // Departamentos y cargos están en el tenant DB — consultar por separado
        $deptIds  = $users->pluck('departamento_id')->filter()->unique()->values()->all();
        $cargoIds = $users->pluck('cargo_id')->filter()->unique()->values()->all();

        $deptos = Departamento::whereIn('id', $deptIds)->pluck('nombre', 'id');
        $cargos = Cargo::whereIn('id', $cargoIds)->pluck('nombre', 'id');

        // Últimos registros del día para los usuarios en bloque (evitar N+1)
        $lastRecords = AttendanceRecord::whereDate('fecha_hora', $date)
            ->whereIn('user_id', $users->pluck('id'))
            ->orderBy('fecha_hora')
            ->get(['user_id', 'tipo', 'fecha_hora', 'metodo'])
            ->groupBy('user_id')
            ->map(fn($rows) => $rows->last());

        $employees = $users->map(function ($u) use ($presentesIds, $tardanzasIds, $deptos, $cargos, $lastRecords) {
            $last = $lastRecords->get($u->id);

            return [
                'id'              => $u->id,
                'name'            => $u->name,
                'cedula'          => $u->cedula,
                'codigo_empleado' => $u->codigo_empleado,
                'departamento'    => $deptos->get($u->departamento_id),
                'cargo'           => $cargos->get($u->cargo_id),
                'is_active'       => $u->is_active,
                'presente'        => $presentesIds->contains($u->id),
                'tardanza'        => $tardanzasIds->contains($u->id),
                'ultimo_tipo'     => $last?->tipo,
                'ultima_hora'     => $last ? Carbon::parse($last->fecha_hora)->format('H:i') : null,
                'ultimo_metodo'   => $last?->metodo,
            ];
        });

        return response()->json(['data' => $employees, 'filter' => $filter, 'date' => $date]);
    }
}
