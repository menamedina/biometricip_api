<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud de Permiso</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #f4f6f9;
            color: #333;
            font-size: 14px;
        }
        .wrapper {
            max-width: 620px;
            margin: 24px auto;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .header {
            background-color: #1a73e8;
            padding: 28px 32px;
        }
        .header h1 {
            font-size: 20px;
            font-weight: 600;
            color: #fff;
            margin-bottom: 4px;
        }
        .header p {
            font-size: 13px;
            color: rgba(255,255,255,0.85);
        }
        .content {
            padding: 28px 32px;
        }
        .greeting {
            font-size: 15px;
            margin-bottom: 6px;
        }
        .greeting strong { color: #1a73e8; }
        .subtext {
            color: #666;
            font-size: 13px;
            margin-bottom: 24px;
        }
        .detail-box {
            background: #f8f9fb;
            border-radius: 8px;
            border-left: 4px solid #1a73e8;
            padding: 18px 20px;
            margin-bottom: 28px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .detail-row:last-child { margin-bottom: 0; }
        .detail-label {
            width: 130px;
            flex-shrink: 0;
            color: #888;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            padding-top: 2px;
        }
        .detail-value {
            color: #222;
            font-size: 13px;
        }
        .actions {
            text-align: center;
            margin-bottom: 28px;
        }
        .actions p {
            color: #555;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .btn-aprobar {
            display: inline-block;
            background-color: #28a745;
            color: #fff !important;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            margin: 0 8px 8px;
        }
        .btn-rechazar {
            display: inline-block;
            background-color: #dc3545;
            color: #fff !important;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            margin: 0 8px 8px;
        }
        .notice {
            background: #fff8e1;
            border: 1px solid #ffe082;
            border-radius: 6px;
            padding: 12px 16px;
            font-size: 12px;
            color: #795548;
            margin-bottom: 24px;
        }
        .footer {
            background: #f4f6f9;
            padding: 16px 32px;
            text-align: center;
            font-size: 11px;
            color: #aaa;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
<div class="wrapper">

    <div class="header">
        <h1>Solicitud de Permiso</h1>
        <p>Un empleado ha solicitado un permiso que requiere su aprobacion</p>
    </div>

    <div class="content">

        <p class="greeting">Hola, <strong>{{ $lider->name }}</strong></p>
        <p class="subtext">El siguiente empleado ha registrado una solicitud de permiso pendiente de su aprobacion:</p>

        <div class="detail-box">
            <div class="detail-row">
                <span class="detail-label">Empleado</span>
                <span class="detail-value"><strong>{{ $empleado->name }}</strong>{{ $empleado->codigo_empleado ? ' (' . $empleado->codigo_empleado . ')' : '' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Tipo</span>
                <span class="detail-value">{{ $permiso['tipo'] ?? '—' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Fecha inicio</span>
                <span class="detail-value">{{ $permiso['fecha_inicio'] ?? '—' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Fecha fin</span>
                <span class="detail-value">{{ $permiso['fecha_fin'] ?? '—' }}</span>
            </div>
            @if(!empty($permiso['motivo']))
            <div class="detail-row">
                <span class="detail-label">Motivo</span>
                <span class="detail-value">{{ $permiso['motivo'] }}</span>
            </div>
            @endif
        </div>

        <div class="actions">
            <p>Puede responder directamente desde este correo:</p>
            <a href="{{ $urlAprobar }}" class="btn-aprobar">Aprobar</a>
            <a href="{{ $urlRechazar }}" class="btn-rechazar">Rechazar</a>
        </div>

        <div class="notice">
            Estos enlaces son validos por <strong>7 dias</strong>. Si ya proceso esta solicitud desde el panel, ignore este correo.
        </div>

    </div>

    <div class="footer">
        BiometricIP &mdash; Sistema de control de personal<br>
        Este es un mensaje automatico, no responda a este correo.
    </div>

</div>
</body>
</html>
