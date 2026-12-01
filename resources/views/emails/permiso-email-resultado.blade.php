<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiometricIP</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 48px 40px;
            max-width: 420px;
            width: 100%;
            text-align: center;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        .icon {
            font-size: 56px;
            margin-bottom: 20px;
        }
        h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #222;
        }
        p {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        .badge {
            display: inline-block;
            margin-top: 20px;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger  { background: #f8d7da; color: #721c24; }
        .badge-info    { background: #d1ecf1; color: #0c5460; }
        .badge-error   { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
<div class="card">
    @if($tipo === 'success')
        <div class="icon">✅</div>
        <h2>Permiso aprobado</h2>
    @elseif($tipo === 'danger')
        <div class="icon">❌</div>
        <h2>Permiso rechazado</h2>
    @elseif($tipo === 'info')
        <div class="icon">ℹ️</div>
        <h2>Aviso</h2>
    @else
        <div class="icon">⚠️</div>
        <h2>Error</h2>
    @endif

    <p>{{ $mensaje }}</p>
    <span class="badge badge-{{ $tipo }}">BiometricIP</span>
</div>
</body>
</html>
