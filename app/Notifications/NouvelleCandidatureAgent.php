<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\User;

class NouvelleCandidatureAgent extends Notification
{
    protected User $candidat;

    public function __construct(User $candidat)
    {
        $this->candidat = $candidat;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('🔔 Nouvelle candidature agent — ' . $this->candidat->name)
            ->greeting('Bonjour Admin !')
            ->line('Une nouvelle candidature agent a été soumise.')
            ->line("**Nom :** {$this->candidat->name}")
            ->line("**Email :** {$this->candidat->email}")
            ->line("**Téléphone :** {$this->candidat->phone}")
            ->line("**CIN :** {$this->candidat->cin}")
            ->line("**Wilaya :** {$this->candidat->wilaya}")
            ->line("**Motivation :** {$this->candidat->motivation}")
            ->action('Voir dans le dashboard admin', url('/admin/dashboard'))
            ->salutation('Système EcoleDon');
    }
}