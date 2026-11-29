<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompteActiveNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('✅ Votre compte ISI est désormais activé')
            ->greeting('Bonjour ' . $notifiable->prenom . ' ' . $notifiable->nom . ',')
            ->line('Bonne nouvelle ! Votre compte sur la plateforme de gestion des notes de l\'ISI a été activé par un administrateur.')
            ->line('Vous pouvez maintenant vous connecter avec votre adresse email et votre mot de passe.')
            ->action('Se connecter à la plateforme', url('/login'))
            ->line('Si vous avez des questions, contactez l\'administration de l\'ISI.')
            ->salutation('Cordialement, L\'équipe ISI');
    }
}