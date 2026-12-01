<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class PermisoSolicitadoMail extends Mailable
{
    use SerializesModels;

    public string $urlAprobar;
    public string $urlRechazar;

    public function __construct(
        public readonly User   $lider,
        public readonly User   $empleado,
        public readonly array  $permiso,   // array con id, tipo, fechas, motivo
        public readonly int    $empresaId,
    ) {
        $this->urlAprobar = URL::temporarySignedRoute(
            'permisos.email.aprobar',
            now()->addDays(7),
            ['id' => $permiso['id'], 'empresa_id' => $empresaId, 'lider_id' => $lider->id]
        );

        $this->urlRechazar = URL::temporarySignedRoute(
            'permisos.email.rechazar',
            now()->addDays(7),
            ['id' => $permiso['id'], 'empresa_id' => $empresaId, 'lider_id' => $lider->id]
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Solicitud de permiso — {$this->empleado->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.permiso-solicitado',
        );
    }
}
