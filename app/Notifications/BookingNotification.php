<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-26 and RF-30: an event of a booking, shown inside the system and, for the events of RF-30,
 * sent by e-mail. The e-mail carries only what is needed and a link to the booking, never the
 * full address (RNF-03).
 */
abstract class BookingNotification extends Notification
{
    public function __construct(public readonly Booking $booking) {}

    /**
     * The translation group of the event, in lang/pt_BR/notifications.php.
     */
    abstract protected function event(): string;

    /**
     * RF-30: which recipients also get an e-mail.
     */
    protected function mailsTo(User $user): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    protected function parameters(User $user): array
    {
        return [
            'number' => (string) $this->booking->id,
            'listing' => $this->booking->listing->title,
            'pet_owner' => $this->booking->petOwner->name,
            'host' => $this->booking->host->name,
            'starts_at' => $this->booking->starts_at->format('d/m/Y H:i'),
            'ends_at' => $this->booking->ends_at->format('d/m/Y H:i'),
        ];
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return $this->mailsTo($notifiable) ? ['database', 'mail'] : ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'event' => $this->event(),
            'booking_id' => $this->booking->id,
            'message' => $this->line($notifiable),
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__("notifications.{$this->event()}.subject", $this->parameters($notifiable)))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name]))
            ->line($this->line($notifiable))
            ->action(__('notifications.open_booking'), route('bookings.show', $this->booking))
            ->salutation(__('notifications.salutation'));
    }

    private function line(User $user): string
    {
        $role = $this->booking->isHost($user) ? 'host' : 'pet_owner';
        $key = "notifications.{$this->event()}.{$role}";

        return __(trans()->has($key) ? $key : "notifications.{$this->event()}.line", $this->parameters($user));
    }
}
