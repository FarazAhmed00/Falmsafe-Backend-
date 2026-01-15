<?php

namespace App\Events;

use App\Models\Call;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallInitiated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $call;
    public $caller;

    public function __construct(Call $call, User $caller)
    {
        $this->call = $call;
        $this->caller = $caller->only(['id', 'first_name', 'last_name']);
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.' . $this->call->appointment_id)
        ];
    }
}
