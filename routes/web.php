<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Appointment;

Broadcast::channel('chat.{appointmentId}', function ($user, $appointmentId) {
    $appointment = Appointment::find($appointmentId);

    if (!$appointment) {
        return false;
    }

    return $appointment->patient_id === $user->id
        || $appointment->doctor_id === $user->id;
});
