<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Models\Appointment;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    public function fetchMessages($appointment_id)
    {
        try {
            $user = Auth::user();
            $appointment = Appointment::findOrFail($appointment_id);

            if ($appointment->patient_id !== $user->id && $appointment->doctor_id !== $user->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $messages = Message::where('appointment_id', $appointment_id)
                ->with(['user:id,first_name,last_name'])
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json($messages);
        } catch (\Exception $e) {
            Log::error('Fetch messages error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch messages'], 500);
        }
    }

    public function sendMessage(Request $request)
    {
        try {
            $request->validate([
                'appointment_id' => 'required|exists:appointments,id',
                'message' => 'required|string|max:1000'
            ]);

            $user = Auth::user();
            $appointment = Appointment::findOrFail($request->appointment_id);

            if ($appointment->patient_id !== $user->id && $appointment->doctor_id !== $user->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $receiverId = $appointment->patient_id == $user->id
                ? $appointment->doctor_id
                : $appointment->patient_id;

            $message = Message::create([
                'user_id' => $user->id,
                'sender_id' => $user->id,  // ✅ Add sender_id
                'receiver_id' => $receiverId,
                'appointment_id' => $request->appointment_id,
                'message' => $request->message,
                'is_read' => false,
            ]);

            $message->load('user:id,first_name,last_name');

            broadcast(new MessageSent($user, $message))->toOthers();

            return response()->json(['message' => $message], 201);
        } catch (\Exception $e) {
            Log::error('Send message error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function markAsRead(Request $request, $appointment_id)
    {
        try {
            $user = Auth::user();
            $appointment = Appointment::findOrFail($appointment_id);

            if ($appointment->patient_id !== $user->id && $appointment->doctor_id !== $user->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $updatedCount = Message::where('appointment_id', $appointment_id)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            broadcast(new MessagesRead($appointment_id, $user->id))->toOthers();

            return response()->json([
                'success' => true,
                'marked_count' => $updatedCount
            ]);
        } catch (\Exception $e) {
            Log::error('Mark as read error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
