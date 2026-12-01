<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SedeController;
use App\Http\Controllers\Api\EmpleadoController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\KioscoController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\DepartamentoController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\PermisoController;
use App\Http\Controllers\Api\FestivoController;
use App\Http\Controllers\Api\EmpresaController;
use App\Http\Controllers\Api\TenantTablaController;
use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\AdmsController;
use App\Http\Controllers\Api\VisitanteController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\WhatsAppAttendanceController;
use App\Http\Controllers\Api\ExternalApiController;
use Illuminate\Support\Facades\Route;

// API externa por token de usuario
Route::middleware('user.api.token')->prefix('external')->group(function () {
    Route::get('/attendance',  [ExternalApiController::class, 'attendance']);
    Route::get('/employees',   [ExternalApiController::class, 'employees']);
    Route::get('/summary',     [ExternalApiController::class, 'summary']);
    Route::get('/monthly',     [ExternalApiController::class, 'monthly']);
});

// Fotos — públicas (sirven imagen directamente desde storage)
Route::get('/external/employees/{id}/photo',  [ExternalApiController::class, 'employeePhoto']);
Route::get('/external/attendance/photo',      [ExternalApiController::class, 'attendancePhoto']);

// Integraciones externas — token validado dentro del controlador
Route::post('/ext/attendance/clock', [WhatsAppAttendanceController::class, 'clock']);

// Agente local — sincronización desde servicio Windows
Route::middleware('agent.token')->group(function () {
    Route::get ('/agent/devices',     [AgentController::class, 'getDevices']);
    Route::post('/agent/sync',        [AgentController::class, 'syncAttendance']);
    Route::post('/agent/users/sync',  [AgentController::class, 'syncUsers']);
});

// ADMS — ZKTeco PUSH (sin autenticación, el dispositivo envía marcaciones)
Route::get ('/iclock/cdata',      [AdmsController::class, 'cdata']);
Route::post('/iclock/cdata',      [AdmsController::class, 'cdata']);
Route::get ('/iclock/getrequest', [AdmsController::class, 'getrequest']);
Route::post('/iclock/devicecmd',  [AdmsController::class, 'devicecmd']);

// Pública
Route::post('/auth/login',           [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/verify-otp',      [AuthController::class, 'verifyOtp']);
Route::post('/auth/reset-password',  [AuthController::class, 'resetPassword']);

// Autenticadas con tenancy (switch automático al tenant del usuario)
Route::middleware(['auth:sanctum', 'tenancy'])->group(function () {
    Route::post('/auth/logout',          [AuthController::class, 'logout']);
    Route::post('/auth/refresh',         [AuthController::class, 'refresh']);
    Route::get('/auth/me',               [AuthController::class, 'me']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/upload-photo',    [AuthController::class, 'uploadProfilePhoto']);

    // Device tokens FCM
    Route::post('/device-tokens',         [DeviceTokenController::class, 'store']);
    Route::get('/device-tokens/check',    [DeviceTokenController::class, 'check']);
    Route::delete('/device-tokens',       [DeviceTokenController::class, 'destroy']);

    Route::post('/attendance/clock',        [AttendanceController::class, 'clock']);

    // WhatsApp API — registro de asistencia por coordenadas GPS
    Route::post('/whatsapp/attendance/clock', [WhatsAppAttendanceController::class, 'clock']);
    Route::post('/attendance/offline-sync', [AttendanceController::class, 'offlineSync']);
    Route::get('/attendance/my-history',    [AttendanceController::class, 'myHistory']);
    Route::get('/attendance/my-report',     [AttendanceController::class, 'myReport']);

    // Kiosco (cualquier usuario autenticado tipo kiosco)
    Route::post('/kiosco/identificar',              [KioscoController::class, 'identificar']);
    Route::get ('/kiosco/empleados-descriptores',   [KioscoController::class, 'empleadosDescriptores']);

    // Permisos — accesible por todos los empleados autenticados
    Route::get   ('/permisos/tipos',       [PermisoController::class, 'tiposPermiso']);
    Route::get   ('/permisos',             [PermisoController::class, 'index']);
    Route::post  ('/permisos',             [PermisoController::class, 'store']);
    Route::post  ('/permisos/{id}/aprobar',[PermisoController::class, 'aprobar']);
    Route::post  ('/permisos/{id}/rechazar',[PermisoController::class, 'rechazar']);
    Route::delete('/permisos/{id}',        [PermisoController::class, 'destroy']);

    Route::middleware('admin')->group(function () {
        Route::apiResource('sedes', SedeController::class);
        Route::get ('/sedes/{sede}/qr',                   [SedeController::class, 'qr']);
        Route::get ('/sedes/{sede}/qr-static',            [SedeController::class, 'qrStatic']);
        Route::post('/sedes/{sede}/qr-static/enable',     [SedeController::class, 'enableStaticQR']);
        Route::post('/sedes/{sede}/qr-static/regenerar',  [SedeController::class, 'regenerateStaticQR']);
        Route::get ('/sedes/{sede}/qr-v3',                [SedeController::class, 'qrV3']);
        Route::post('/sedes/{sede}/qr-v3/enable',         [SedeController::class, 'enableQRV3']);
        Route::post('/sedes/{sede}/qr-v3/regenerar',      [SedeController::class, 'regenerateQRV3']);

        Route::get('/empleados/departamentos/list', [EmpleadoController::class, 'departamentos']);
        Route::apiResource('empleados', EmpleadoController::class);
        Route::post  ('/empleados/{id}/face-descriptor',           [EmpleadoController::class, 'updateFaceDescriptor']);
        Route::get   ('/empleados/{id}/imagenes-rostro',           [EmpleadoController::class, 'getImagenesRostro']);
        Route::post  ('/empleados/{id}/imagenes-rostro',           [EmpleadoController::class, 'storeImagenRostro']);
        Route::delete('/empleados/{id}/imagenes-rostro/{imageId}', [EmpleadoController::class, 'destroyImagenRostro']);

        Route::get('/attendance',             [AttendanceController::class, 'index']);
        Route::put('/attendance/{id}',        [AttendanceController::class, 'update']);
        Route::post('/attendance/manual',     [AttendanceController::class, 'storeManual']);
        Route::get('/attendance/latest',      [AttendanceController::class, 'latestRecords']);
        Route::get('/attendance/stats',       [AttendanceController::class, 'stats']);
        Route::get('/attendance/{id}/photo',  [AttendanceController::class, 'getPhoto']);

        Route::get('/reports/attendance',      [ReportController::class, 'attendance']);
        Route::get('/reports/employee-stats',  [ReportController::class, 'employeeStats']);

        // Catálogos combinados
        Route::get('/catalogos', [DepartamentoController::class, 'catalogos']);

        // Departamentos y Cargos
        Route::get   ('/departamentos',           [DepartamentoController::class, 'index']);
        Route::post  ('/departamentos',           [DepartamentoController::class, 'store']);
        Route::put   ('/departamentos/{id}',      [DepartamentoController::class, 'update']);
        Route::delete('/departamentos/{id}',      [DepartamentoController::class, 'destroy']);
        Route::get   ('/cargos',                  [DepartamentoController::class, 'cargos']);
        Route::post  ('/cargos',                  [DepartamentoController::class, 'storeCargo']);
        Route::put   ('/cargos/{id}',             [DepartamentoController::class, 'updateCargo']);
        Route::delete('/cargos/{id}',             [DepartamentoController::class, 'destroyCargo']);

        // Empleadores
        Route::get   ('/empleadores',             [DepartamentoController::class, 'empleadores']);
        Route::post  ('/empleadores',             [DepartamentoController::class, 'storeEmpleador']);
        Route::put   ('/empleadores/{id}',        [DepartamentoController::class, 'updateEmpleador']);
        Route::delete('/empleadores/{id}',        [DepartamentoController::class, 'destroyEmpleador']);

        // Horarios
        Route::apiResource('horarios', HorarioController::class);

        // Permisos — edición solo para admin
        Route::put('/permisos/{id}', [PermisoController::class, 'update']);

        // Festivos
        Route::apiResource('festivos', FestivoController::class);

        // Empresa propia (admin normal)
        Route::get('/mi-empresa',        [EmpresaController::class, 'miEmpresa']);
        Route::put('/mi-empresa',        [EmpresaController::class, 'updateMiEmpresa']);

        // Visitantes
        Route::get ('/visitantes',                    [VisitanteController::class, 'index']);
        Route::get ('/visitantes/{id}/foto',          [VisitanteController::class, 'foto']);
        Route::post('/visitantes/{id}/forzar-salida', [VisitanteController::class, 'forzarSalida']);

        // CRUD Empresas (solo admin_tenant)
        Route::get('/empresas',                          [EmpresaController::class, 'index']);
        Route::post('/empresas',                         [EmpresaController::class, 'store']);
        Route::get('/empresas/{id}',                     [EmpresaController::class, 'showById']);
        Route::put('/empresas/{id}',                     [EmpresaController::class, 'updateById']);
        Route::delete('/empresas/{id}',                  [EmpresaController::class, 'destroyById']);
        Route::post('/empresas/{id}/agent-token',        [EmpresaController::class, 'generateAgentToken']);
        Route::delete('/empresas/{id}/agent-token',      [EmpresaController::class, 'revokeAgentToken']);

        // Configuración de tablas tenant (solo admin_tenant)
        Route::get   ('/tenant-tablas',      [TenantTablaController::class, 'index']);
        Route::post  ('/tenant-tablas',      [TenantTablaController::class, 'store']);
        Route::put   ('/tenant-tablas/{id}', [TenantTablaController::class, 'update']);
        Route::delete('/tenant-tablas/{id}', [TenantTablaController::class, 'destroy']);

        // Notificaciones push
        Route::post('/notifications/send', [NotificationController::class, 'send']);

        // Dispositivos biométricos ZKTeco
        Route::post('/devices/ping',                    [DeviceController::class, 'ping']);
        Route::apiResource('devices', DeviceController::class);
        Route::get ('/devices/{id}/test',               [DeviceController::class, 'testConnection']);
        Route::get ('/devices/{id}/users',              [DeviceController::class, 'deviceUsers']);
        Route::post('/devices/{id}/sync',               [DeviceController::class, 'syncAttendance']);
        Route::post('/devices/{id}/clear',              [DeviceController::class, 'clearDevice']);
        Route::get ('/devices/{id}/sync-history',       [DeviceController::class, 'syncHistory']);
    });
});

// Las rutas de empresas ahora están en el grupo admin con verificación admin_tenant
