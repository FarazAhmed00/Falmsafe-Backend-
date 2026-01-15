<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Call;
use App\Models\Appointment;
use App\Models\User;
use App\Events\CallEnded;
use App\Events\CallInitiated;

class CallController extends Controller
{
    // ✅ POST /api/calls/initiate
    public function initiateCall(Request $request)
    {
        $data = $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'call_type' => 'required|in:audio,video',
            'channel_name' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        $appointment = Appointment::findOrFail($data['appointment_id']);

        // Check authorization
        if ($appointment->patient_id !== $user->id && $appointment->doctor_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Check if there's already an active call for this appointment
        $existingCall = Call::where('appointment_id', $appointment->id)
            ->whereIn('status', ['ringing', 'accepted'])
            ->first();

        if ($existingCall) {
            return response()->json([
                'error' => 'Call already active',
                'call' => $existingCall
            ], 409);
        }

        // Determine receiver
        $receiverId = $appointment->patient_id == $user->id
            ? $appointment->doctor_id
            : $appointment->patient_id;

        // Create call
        $call = Call::create([
            'appointment_id' => $appointment->id,
            'caller_id' => $user->id,
            'receiver_id' => $receiverId,
            'call_type' => $data['call_type'],
            'channel_name' => $data['channel_name'],
            'status' => 'ringing',
        ]);

        // Broadcast to receiver
        broadcast(new CallInitiated($call, $user))->toOthers();

        return response()->json($call, 201);
    }

    // ✅ POST /api/calls/token
    public function generateToken(Request $request)
    {
        $data = $request->validate([
            'channel_name' => 'required|string',
            'appointment_id' => 'required|exists:appointments,id',
        ]);

        $user = Auth::user();
        $appointment = Appointment::findOrFail($data['appointment_id']);

        // Check authorization
        if ($appointment->patient_id !== $user->id && $appointment->doctor_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // For testing: return App ID without token
        return response()->json([
            'token' => null,
            'app_id' => env('AGORA_APP_ID', 'YOUR_APP_ID'),
            'channel' => $data['channel_name'],
            'uid' => $user->id
        ]);
    }

    // ✅ PUT /api/calls/{call_id}/status
    public function updateStatus(Request $request, $call_id)
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(['ringing', 'accepted', 'rejected', 'ended'])],
        ]);

        $call = Call::findOrFail($call_id);
        $userId = Auth::id();
        $newStatus = $data['status'];

        // Authorization
        if (!in_array($userId, [$call->caller_id, $call->receiver_id])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // If already same status, return
        if ($call->status === $newStatus) {
            return response()->json([
                'message' => 'No change',
                'call' => $call,
            ], 200);
        }

        // Prevent invalid transitions
        $allowed = [
            'ringing'  => ['accepted', 'rejected', 'ended'],
            'accepted' => ['ended'],
            'rejected' => [],
            'ended'    => [],
        ];

        if (!isset($allowed[$call->status]) || !in_array($newStatus, $allowed[$call->status])) {
            return response()->json([
                'message' => "Invalid status transition {$call->status} -> {$newStatus}"
            ], 422);
        }

        // Update with transaction
        $updatedCall = DB::transaction(function () use ($call, $newStatus) {
            $call = Call::where('id', $call->id)->lockForUpdate()->first();

            if ($call->status === $newStatus) {
                return $call;
            }

            $call->status = $newStatus;

            // Set timestamps if columns exist
            if ($newStatus === 'accepted' && $call->getConnection()->getSchemaBuilder()->hasColumn('calls', 'started_at')) {
                $call->started_at = $call->started_at ?? now();
            }

            if ($newStatus === 'ended' && $call->getConnection()->getSchemaBuilder()->hasColumn('calls', 'ended_at')) {
                $call->ended_at = $call->ended_at ?? now();
            }

            $call->save();
            return $call;
        });

        // Broadcast events
        if ($newStatus === 'ended') {
            broadcast(new CallEnded($updatedCall))->toOthers();
        }

        return response()->json([
            'message' => 'Status updated',
            'call' => $updatedCall,
        ], 200);
    }

    // ✅ GET /api/calls/history/{appointment_id}
    public function getCallHistory($appointment_id)
    {
        $user = Auth::user();
        $appointment = Appointment::findOrFail($appointment_id);

        // Check authorization
        if ($appointment->patient_id !== $user->id && $appointment->doctor_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $calls = Call::where('appointment_id', $appointment_id)
            ->with(['caller:id,first_name,last_name', 'receiver:id,first_name,last_name'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($calls);
    }
}
