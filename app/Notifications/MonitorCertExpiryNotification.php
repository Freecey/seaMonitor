<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Monitor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class MonitorCertExpiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Monitor $monitor,
        public int $daysUntilExpiry,
        public \DateTimeInterface $expiresAt
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[' . config('app.name') . '] Certificat SSL bientôt expiré : ' . $this->monitor->name)
            ->line('Le certificat SSL de **' . e($this->monitor->name) . '** expire dans **' . $this->daysUntilExpiry . ' jour(s)**.')
            ->line('URL : ' . $this->monitor->target)
            ->line('Date d\'expiration : ' . $this->expiresAt->format('d/m/Y H:i'))
            ->action('Voir le monitor', url()->route('monitors.show', $this->monitor));
    }
}
