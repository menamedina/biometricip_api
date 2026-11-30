<?php

namespace App\Http\Controllers;

use App\Helpers\TenantHelper;
use App\Models\AttendancePhoto;
use App\Models\AttendanceRecord;
use App\Models\Sede;
use App\Models\User;
use App\Models\Visitante;
use App\Models\VisitanteImagen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicAttendanceController extends Controller
{
    public function show(string $webToken, string $sedeCode, string $token): View
    {
        $empresaId = $this->resolveEmpresaId($webToken);
        abort_if(!$empresaId, 404);

        TenantHelper::switchTenant($empresaId);

        $sede = Sede::where('codigo', $sedeCode)->where('is_active', true)->firstOrFail();

        abort_if(!$sede->validateV3Token($token), 404);

        return view('public.attendance', compact('sede', 'webToken', 'sedeCode', 'token'));
    }

    public function store(Request $request, string $webToken, string $sedeCode, string $token): JsonResponse
    {
        $empresaId = $this->resolveEmpresaId($webToken);
        if (!$empresaId) {
            return response()->json(['message' => 'QR inválido.'], 404);
        }

        TenantHelper::switchTenant($empresaId);

        $sede = Sede::where('codigo', $sedeCode)->where('is_active', true)->first();

        if (!$sede || !$sede->validateV3Token($token)) {
            return response()->json(['message' => 'QR inválido o expirado.'], 422);
        }

        // La foto es obligatoria salvo visitante+salida
        $fotoRequerida = $request->tipo !== 'salida';

        $request->validate([
            'tipo_usuario'   => 'required|in:empleado,visitante',
            'cedula'         => 'required|string|max:20',
            'tipo'           => 'required|in:entrada,salida',
            'foto_evidencia' => $fotoRequerida ? 'required|string' : 'nullable|string',
            'nombre'         => 'nullable|string|max:255',
            'telefono'       => 'nullable|string|max:20',
            'eps'            => 'nullable|string|max:100',
            'arl'            => 'nullable|string|max:100',
            'empresa'        => 'nullable|string|max:255',
            'placa'          => 'nullable|string|max:20',
            'persona_visita' => 'nullable|string|max:255',
            // Validación estricta se hace manualmente más abajo para visitante+entrada
            'lat'            => 'required|numeric|between:-90,90',
            'lng'            => 'required|numeric|between:-180,180',
            'accuracy'       => 'nullable|integer|min:0',
        ], [
            'tipo_usuario.required'   => 'Indica si eres empleado o visitante.',
            'cedula.required'         => 'La cédula es obligatoria.',
            'tipo.required'           => 'Selecciona Entrada o Salida.',
            'foto_evidencia.required' => 'La foto es obligatoria.',
            'lat.required'            => 'No se pudo obtener tu ubicación GPS.',
            'lng.required'            => 'No se pudo obtener tu ubicación GPS.',
        ]);

        // ── Validar geocerca ──────────────────────────────────────────────────
        $distancia = $this->haversineDistance(
            (float) $request->lat, (float) $request->lng,
            (float) $sede->lat,    (float) $sede->lng
        );

        $accuracy = min((int) $request->input('accuracy', 0), 250);
        if ($distancia > $sede->radio_mts + $accuracy) {
            return response()->json([
                'success' => false,
                'message' => "Estás a " . round($distancia) . " m de la sede. Debes estar dentro del radio de {$sede->radio_mts} m para registrarte.",
            ], 422);
        }

        // Validación campos obligatorios para visitante entrada
        if ($request->tipo_usuario === 'visitante' && $request->tipo === 'entrada') {
            $camposRequeridos = [
                'nombre'         => 'El nombre es obligatorio.',
                'telefono'       => 'El teléfono es obligatorio.',
                'eps'            => 'La EPS es obligatoria.',
                'arl'            => 'La ARL es obligatoria.',
                'empresa'        => 'La empresa es obligatoria.',
                'persona_visita' => '¿A quién visitas? Este campo es obligatorio.',
            ];
            foreach ($camposRequeridos as $campo => $mensaje) {
                if (empty($request->$campo)) {
                    return response()->json(['message' => $mensaje], 422);
                }
            }
        }

        $carpeta = $request->tipo_usuario === 'visitante' ? 'fotos_visitantes' : 'fotos';
        [$thumbnailPath] = $request->foto_evidencia
            ? $this->procesarFoto($request->foto_evidencia, (int) $empresaId, $carpeta)
            : [null];

        if ($request->tipo_usuario === 'empleado') {
            return $this->registrarEmpleado($request, $sede, (int) $empresaId, $thumbnailPath, $distancia);
        }

        return $this->registrarVisitante($request, $sede, $thumbnailPath);
    }

    // ── Doble Registro ───────────────────────────────────────────────────────────

    public function showDoble(string $webToken, string $sedeCode, string $token): View
    {
        $empresaId = $this->resolveEmpresaId($webToken);
        abort_if(!$empresaId, 404);

        TenantHelper::switchTenant($empresaId);

        $sede = Sede::where('codigo', $sedeCode)->where('is_active', true)->firstOrFail();

        abort_if(!$sede->doble_registro || !$sede->validateDobleRegistroToken($token), 404);

        return view('public.attendance_doble', compact('sede', 'webToken', 'sedeCode', 'token'));
    }

    public function storeDoble(Request $request, string $webToken, string $sedeCode, string $token): JsonResponse
    {
        $empresaId = $this->resolveEmpresaId($webToken);
        if (!$empresaId) return response()->json(['message' => 'QR inválido.'], 404);

        TenantHelper::switchTenant($empresaId);

        $sede = Sede::where('codigo', $sedeCode)->where('is_active', true)->first();
        if (!$sede || !$sede->doble_registro || !$sede->validateDobleRegistroToken($token)) {
            return response()->json(['message' => 'QR inválido o expirado.'], 422);
        }

        $request->validate([
            'cedula'         => 'required|string|max:20',
            'foto_evidencia' => 'nullable|string',
            'lat'            => 'required|numeric|between:-90,90',
            'lng'            => 'required|numeric|between:-180,180',
            'accuracy'       => 'nullable|integer|min:0',
        ], [
            'cedula.required' => 'La cédula es obligatoria.',
            'lat.required'    => 'No se pudo obtener tu ubicación GPS.',
            'lng.required'    => 'No se pudo obtener tu ubicación GPS.',
        ]);

        // Validar geocerca
        $distancia = $this->haversineDistance(
            (float) $request->lat, (float) $request->lng,
            (float) $sede->lat,    (float) $sede->lng
        );
        $accuracy = min((int) $request->input('accuracy', 0), 250);
        if ($distancia > $sede->radio_mts + $accuracy) {
            return response()->json([
                'success' => false,
                'message' => "Estás a " . round($distancia) . " m de la sede. Debes estar dentro del radio de {$sede->radio_mts} m.",
            ], 422);
        }

        $user = User::where('cedula', $request->cedula)
            ->where('empresa_id', $empresaId)
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún empleado con esa cédula.',
            ], 404);
        }

        // storeDoble solo registra empleados, siempre carpeta 'fotos'
        [$thumbnailPath] = $request->foto_evidencia
            ? $this->procesarFoto($request->foto_evidencia, (int) $empresaId, 'fotos')
            : [null];

        $fechaHora = now();
        $hoy       = now()->toDateString();

        // Buscar último registro del DÍA ACTUAL
        $ultimoHoy  = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('fecha_hora', $hoy)
            ->orderBy('fecha_hora', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        $sedeAnterior = $ultimoHoy ? Sede::find($ultimoHoy->sede_id) : null;
        $ultimoTipo   = $ultimoHoy?->tipo;

        // ── Caso 3: ya tiene ENTRADA en esta misma sede → SALIDA aquí + ENTRADA a sede anterior del día
        if ($sedeAnterior && $sedeAnterior->id === $sede->id && $ultimoTipo === 'entrada') {
            // Buscar sede destino: primero en el día, si no en todo el historial
            $sedeDestinoId = AttendanceRecord::where('user_id', $user->id)
                ->whereDate('fecha_hora', $hoy)
                ->where('sede_id', '!=', $sede->id)
                ->orderBy('fecha_hora', 'desc')
                ->orderBy('id', 'desc')
                ->value('sede_id');

            if (!$sedeDestinoId) {
                $sedeDestinoId = AttendanceRecord::where('user_id', $user->id)
                    ->where('sede_id', '!=', $sede->id)
                    ->orderBy('fecha_hora', 'desc')
                    ->orderBy('id', 'desc')
                    ->value('sede_id');
            }

            $sedeDestino = $sedeDestinoId ? Sede::find($sedeDestinoId) : null;

            AttendanceRecord::create([
                'user_id'               => $user->id,
                'sede_id'               => $sede->id,
                'horario_id'            => $user->horario_id ?: null,
                'tipo'                  => 'salida',
                'metodo'                => 'qr_web',
                'qr_validado'           => true,
                'geocerca_validada'     => true,
                'distancia_oficina_mts' => round($distancia),
                'foto_evidencia'        => null,
                'fecha_hora'            => $fechaHora,
            ]);

            if ($sedeDestino) {
                $record = AttendanceRecord::create([
                    'user_id'               => $user->id,
                    'sede_id'               => $sedeDestino->id,
                    'horario_id'            => $user->horario_id ?: null,
                    'tipo'                  => 'entrada',
                    'metodo'                => 'qr_web',
                    'qr_validado'           => true,
                    'geocerca_validada'     => true,
                    'distancia_oficina_mts' => round($distancia),
                    'foto_evidencia'        => $thumbnailPath ? 'base64' : null,
                    'fecha_hora'            => $fechaHora,
                ]);
                if ($thumbnailPath) {
                    AttendancePhoto::create([
                        'attendance_record_id' => $record->id,
                        // 'foto_base64'       => null, // ya no se almacena la foto completa
                        'thumbnail_path'       => $thumbnailPath,
                    ]);
                }
                $mensaje = "¡Salida de {$sede->nombre} y entrada a {$sedeDestino->nombre} registradas!";
            } else {
                $mensaje = "¡Salida de {$sede->nombre} registrada!";
            }

            return response()->json(['success' => true, 'message' => $mensaje, 'nombre' => $user->name]);
        }

        // ── Caso 2: tiene ENTRADA en sede diferente → SALIDA allá + ENTRADA aquí
        if ($sedeAnterior && $sedeAnterior->id !== $sede->id && $ultimoTipo === 'entrada') {
            AttendanceRecord::create([
                'user_id'               => $user->id,
                'sede_id'               => $sedeAnterior->id,
                'horario_id'            => $user->horario_id ?: null,
                'tipo'                  => 'salida',
                'metodo'                => 'qr_web',
                'qr_validado'           => true,
                'geocerca_validada'     => true,
                'distancia_oficina_mts' => round($distancia),
                'foto_evidencia'        => null,
                'fecha_hora'            => $fechaHora,
            ]);
        }

        // ── Caso 1, 2 y 4: ENTRADA a la sede actual
        $record = AttendanceRecord::create([
            'user_id'               => $user->id,
            'sede_id'               => $sede->id,
            'horario_id'            => $user->horario_id ?: null,
            'tipo'                  => 'entrada',
            'metodo'                => 'qr_web',
            'qr_validado'           => true,
            'geocerca_validada'     => true,
            'distancia_oficina_mts' => round($distancia),
            'foto_evidencia'        => $thumbnailPath ? 'base64' : null,
            'fecha_hora'            => $fechaHora,
        ]);

        if ($thumbnailPath) {
            AttendancePhoto::create([
                'attendance_record_id' => $record->id,
                // 'foto_base64'       => null, // ya no se almacena la foto completa
                'thumbnail_path'       => $thumbnailPath,
            ]);
        }

        $mensaje = ($sedeAnterior && $sedeAnterior->id !== $sede->id && $ultimoTipo === 'entrada')
            ? "¡Salida de {$sedeAnterior->nombre} y entrada a {$sede->nombre} registradas!"
            : "¡Entrada a {$sede->nombre} registrada!";

        return response()->json([
            'success' => true,
            'message' => $mensaje,
            'nombre'  => $user->name,
        ]);
    }

    public function buscarVisitante(Request $request, string $webToken, string $sedeCode, string $token): JsonResponse
    {
        $empresaId = $this->resolveEmpresaId($webToken);
        if (!$empresaId) return response()->json(['found' => false]);

        TenantHelper::switchTenant($empresaId);

        $sede = Sede::where('codigo', $sedeCode)->where('is_active', true)->first();
        if (!$sede || !$sede->validateV3Token($token)) return response()->json(['found' => false]);

        $request->validate(['cedula' => 'required|string|max:20']);

        $visitante = Visitante::where('cedula', $request->cedula)
            ->where('sede_id', $sede->id)
            ->latest('hora_entrada')
            ->first();

        if (!$visitante) return response()->json(['found' => false]);

        return response()->json([
            'found'    => true,
            'nombre'   => $visitante->nombre,
            'telefono' => $visitante->telefono ?? '',
            'eps'      => $visitante->eps ?? '',
            'arl'      => $visitante->arl ?? '',
            'empresa'  => $visitante->empresa ?? '',
            'placa'    => $visitante->placa ?? '',
        ]);
    }

    // ── Empleado ────────────────────────────────────────────────────────────────

    private function registrarEmpleado(Request $request, Sede $sede, int $empresaId, ?string $thumbnailPath, float $distancia = 0): JsonResponse
    {
        $user = User::where('cedula', $request->cedula)
            ->where('empresa_id', $empresaId)
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún empleado con esa cédula. Contacta a tu administrador para que te registre.',
            ], 404);
        }

        $record = AttendanceRecord::create([
            'user_id'               => $user->id,
            'sede_id'               => $sede->id,
            'horario_id'            => $user->horario_id ?: null,
            'tipo'                  => $request->tipo,
            'metodo'                => 'qr_web',
            'qr_validado'           => true,
            'geocerca_validada'     => true,
            'distancia_oficina_mts' => round($distancia),
            'foto_evidencia'        => $thumbnailPath ? 'base64' : null,
            'fecha_hora'            => now(),
        ]);

        if ($thumbnailPath) {
            AttendancePhoto::create([
                'attendance_record_id' => $record->id,
                // 'foto_base64'       => null, // ya no se almacena la foto completa
                'thumbnail_path'       => $thumbnailPath,
            ]);
        }

        $tipoLabel = $request->tipo === 'entrada' ? 'Entrada' : 'Salida';

        return response()->json([
            'success' => true,
            'message' => "¡{$tipoLabel} registrada correctamente!",
            'tipo'    => 'empleado',
            'nombre'  => $user->name,
        ]);
    }

    // ── Visitante ────────────────────────────────────────────────────────────────

    private function induccionRequerida(string $cedula, int $sedeId): bool
    {
        $ultimaInduccion = Visitante::where('cedula', $cedula)
            ->where('sede_id', $sedeId)
            ->whereNotNull('induccion_fecha')
            ->orderBy('induccion_fecha', 'desc')
            ->value('induccion_fecha');

        if (!$ultimaInduccion) return true; // Primera vez o nunca ha hecho inducción

        return \Carbon\Carbon::parse($ultimaInduccion)->lt(now()->subMonths(12));
    }

    private function registrarVisitante(Request $request, Sede $sede, ?string $thumbnailPath): JsonResponse
    {
        if ($request->tipo === 'entrada') {
            $visitante = Visitante::create([
                'sede_id'             => $sede->id,
                'nombre'              => $request->nombre,
                'cedula'              => $request->cedula,
                'telefono'            => $request->telefono,
                'eps'                 => $request->eps,
                'arl'                 => $request->arl,
                'empresa'             => $request->empresa,
                'placa'               => $request->placa,
                'persona_visita'      => $request->persona_visita,
                'hora_entrada'        => now(),
                'hora_salida'         => null,
                'induccion_requerida' => $this->induccionRequerida($request->cedula, $sede->id),
            ]);

            if ($thumbnailPath) {
                VisitanteImagen::create([
                    'visitante_id'  => $visitante->id,
                    'tipo'          => 'entrada',
                    // 'foto_base64' => null, // ya no se almacena la foto completa
                    'thumbnail_path' => $thumbnailPath,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => '¡Entrada registrada! Bienvenido.',
                'tipo'    => 'visitante',
            ]);
        }

        // Salida: buscar última visita abierta (sin hora_salida)
        $visitante = Visitante::where('cedula', $request->cedula)
            ->where('sede_id', $sede->id)
            ->whereNull('hora_salida')
            ->orderBy('hora_entrada', 'desc')
            ->first();

        if (!$visitante) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un registro de entrada activo para esta cédula.',
            ], 404);
        }

        $visitante->update(['hora_salida' => now()]);

        if ($thumbnailPath) {
            VisitanteImagen::create([
                'visitante_id'   => $visitante->id,
                'tipo'           => 'salida',
                // 'foto_base64' => null, // ya no se almacena la foto completa
                'thumbnail_path' => $thumbnailPath,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => '¡Salida registrada! Hasta pronto.',
            'tipo'    => 'visitante',
        ]);
    }

    // ── Helpers de imagen ────────────────────────────────────────────────────────

    private function procesarFoto(string $base64Data, int $empresaId, string $carpeta = 'fotos'): array
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $base64Data, $matches)) {
            return [null, null, null];
        }

        $imageType = $matches[1];
        $rawBase64 = substr($base64Data, strpos($base64Data, ',') + 1);
        $decoded   = base64_decode($rawBase64);

        if ($decoded === false) {
            return [null, null, null];
        }

        $thumbBytes = $this->generarThumbnailBytes($decoded, $imageType, 450, 800);
        if (!$thumbBytes) {
            return [null, null, null];
        }

        $ext      = in_array($imageType, ['png', 'webp']) ? $imageType : 'jpg';
        $mes      = now()->format('Ym');
        $filename = Str::uuid() . '.' . $ext;
        $path     = "{$carpeta}/{$empresaId}/{$mes}/{$filename}";
        Storage::disk('local')->put($path, $thumbBytes);

        // Retorna: [thumbnailPath, thumbBase64(unused), fotoFull(unused)]
        return [$path, null, null];
    }

    private function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R  = 6371000; // Radio de la Tierra en metros
        $φ1 = deg2rad($lat1);
        $φ2 = deg2rad($lat2);
        $Δφ = deg2rad($lat2 - $lat1);
        $Δλ = deg2rad($lng2 - $lng1);

        $a = sin($Δφ / 2) ** 2 + cos($φ1) * cos($φ2) * sin($Δλ / 2) ** 2;

        return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function resolveEmpresaId(string $webToken): ?int
    {
        try {
            $padded    = $webToken . str_repeat('=', (4 - strlen($webToken) % 4) % 4);
            $encrypted = base64_decode(strtr($padded, '-_', '+/'));
            return (int) Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    private function generarThumbnailBytes(string $imageData, string $imageType, int $width, int $height): ?string
    {
        $src = imagecreatefromstring($imageData);
        if ($src === false) {
            return null;
        }

        // Corregir rotación según EXIF (solo aplica a JPEG)
        if ($imageType === 'jpeg' || $imageType === 'jpg') {
            try {
                $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($imageData));
                $orientation = $exif['Orientation'] ?? 1;
                $src = match ($orientation) {
                    3 => imagerotate($src, 180, 0),
                    6 => imagerotate($src, -90, 0),
                    8 => imagerotate($src, 90, 0),
                    default => $src,
                };
            } catch (\Throwable) {
                // Si no hay EXIF, continuar sin rotar
            }
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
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

        return $output ?: null;
    }
}
