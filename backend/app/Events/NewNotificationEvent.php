<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever an InternalNotification is created for a specific user.
 * Replaces the 30-second polling in NotificationsCenter.jsx.
 *
 * Channel: private-notifications.{userId}
 * JS listener: .listen('.notification.new', callback)
 */
class NewNotificationEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int    $userId,
        public readonly int    $notificationId,
        public readonly string $type,
        public readonly string $title,
        public readonly string $body,
        public readonly array  $data,
        public readonly string $createdAt,
    ) {}

    public function broadcastOn(): array
    {
        // Per-user private channel — only that user receives it
        return [new PrivateChannel("notifications.{$this->userId}")];
    }

    public function broadcastAs(): string
    {
        return 'notification.new'; // JS: .listen('.notification.new', ...)
    }
}
