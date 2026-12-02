<?php

namespace App\Notifications;

use App\Models\Opportunity;
use App\Support\Catalog;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewLead extends Notification
{
    public function __construct(public Opportunity $opportunity) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->opportunity;

        return (new MailMessage)
            ->subject('Nueva solicitud web: '.$o->title)
            ->greeting('Nueva solicitud desde enfoque.media')
            ->line('**'.$o->lead_name.'**'.($o->lead_company ? ' · '.$o->lead_company : ''))
            ->line('Servicio: '.Catalog::label(Catalog::SERVICE_TYPES, $o->service_type))
            ->line('Email: '.$o->lead_email.($o->lead_phone ? ' · Tel.: '.$o->lead_phone : ''))
            ->line(str($o->description)->limit(600))
            ->action('Abrir en el CRM', route('opportunities.show', $o));
    }
}
