<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessagesRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $appointment_id;
    public $reader_id;

    /**
     * Create a new event instance.
     *
     * @param int $appointment_id
     * @param int $reader_id
     */
    public function __construct($appointment_id, $reader_id)
    {
        $this->appointment_id = $appointment_id;
        $this->reader_id = $reader_id;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\PrivateChannel
     */
    public function broadcastOn()
    {
        return new PrivateChannel('chat.' . $this->appointment_id);
    }

    /**
     * (Optional) Event name on frontend
     * If you want to listen using .listen('.MessagesRead', ...)
     */
    public function broadcastAs()
    {
        return 'MessagesRead';
    }

    /**
     * (Optional) Control the payload sent to frontend
     */
    public function broadcastWith()
    {
        return [
            'appointment_id' => $this->appointment_id,
            'reader_id'      => $this->reader_id,
        ];
    }
}
