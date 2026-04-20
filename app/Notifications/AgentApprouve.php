<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AgentApprouve extends Notification
{
    protected string $password;

    public function __construct(string $password)
    {
        $this->password = $password;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('✅ Votre candidature agent EcoleDon a été approuvée')
            ->greeting("Bonjour {$notifiable->name} !")
            ->line('Votre candidature en tant qu\'agent de collecte EcoleDon a été approuvée.')
            ->line('Voici vos identifiants de connexion provisoires :')
            ->line("**Email :** {$notifiable->email}")
            ->line("**Mot de passe provisoire :** {$this->password}")
            ->action('Se connecter', url('/agent/login'))
            ->line('⚠️ Veuillez changer votre mot de passe après la première connexion.')
            ->salutation('L\'équipe EcoleDon');
    }
}