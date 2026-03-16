<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Monitor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class MonitorDownNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Monitor $monitor,
        public ?string $errorMessage = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('[' . config('app.name') . '] Monitor down : ' . $this->monitor->name)
            ->line('Le monitor **' . e($this->monitor->name) . '** est actuellement down.')
            ->line('URL : ' . $this->monitor->target);

        if ($this->errorMessage !== null) {
            $message->line('Erreur : ' . $this->errorMessage);
        }

        $message->action('Voir le monitor', url()->route('monitors.show', $this->monitor));

        return $message;
    }
}
