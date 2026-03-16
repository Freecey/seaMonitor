<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Monitor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class MonitorRecoveredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Monitor $monitor
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[' . config('app.name') . '] Monitor de nouveau en ligne : ' . $this->monitor->name)
            ->line('Le monitor **' . e($this->monitor->name) . '** est de nouveau opérationnel.')
            ->line('URL : ' . $this->monitor->target)
            ->action('Voir le monitor', url()->route('monitors.show', $this->monitor));
    }
}
