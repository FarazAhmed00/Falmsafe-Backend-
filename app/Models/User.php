<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'specialization',
        'phone',
        'address',
        'date_of_birth',
        'gender',
        'profile_picture',
        'terms',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'terms' => 'boolean',
        'date_of_birth' => 'date',
    ];

    // ==========================================
    // APPOINTMENT RELATIONSHIPS
    // ==========================================

    /**
     * Appointments where user is the doctor
     */
    public function doctorAppointments()
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    /**
     * Appointments where user is the patient
     */
    public function patientAppointments()
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }

    /**
     * All appointments (as doctor or patient)
     */
    public function allAppointments()
    {
        return Appointment::where('doctor_id', $this->id)
            ->orWhere('patient_id', $this->id);
    }

    // ==========================================
    // MESSAGE RELATIONSHIPS
    // ==========================================

    /**
     * Messages sent by this user
     */
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id')
            ->orderBy('created_at', 'desc');
    }

    /**
     * Messages received by this user
     */
    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id')
            ->orderBy('created_at', 'desc');
    }

    /**
     * All messages (sent + received) for a specific appointment
     */
    public function appointmentMessages($appointmentId)
    {
        return Message::where('appointment_id', $appointmentId)
            ->where(function ($query) {
                $query->where('sender_id', $this->id)
                    ->orWhere('receiver_id', $this->id);
            })
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Get unread messages count
     */
    public function unreadMessagesCount()
    {
        return $this->receivedMessages()
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get unread messages for a specific appointment
     */
    public function unreadMessagesForAppointment($appointmentId)
    {
        return $this->receivedMessages()
            ->where('appointment_id', $appointmentId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get latest message with another user
     */
    public function latestMessageWith($userId)
    {
        return Message::where(function ($query) use ($userId) {
            $query->where('sender_id', $this->id)
                ->where('receiver_id', $userId);
        })->orWhere(function ($query) use ($userId) {
            $query->where('sender_id', $userId)
                ->where('receiver_id', $this->id);
        })
        ->latest()
        ->first();
    }

    // ==========================================
    // REVIEW RELATIONSHIPS
    // ==========================================

    /**
     * Reviews given by this user (patient reviews)
     */
    public function givenReviews()
    {
        return $this->hasMany(Review::class, 'patient_id');
    }

    /**
     * Reviews received by this user (doctor reviews)
     */
    public function receivedReviews()
    {
        return $this->hasMany(Review::class, 'doctor_id');
    }

    /**
     * Average rating for doctor
     */
    public function averageRating()
    {
        if ($this->role !== 'doctor') {
            return null;
        }

        return $this->receivedReviews()->avg('rating');
    }

    /**
     * Total reviews count for doctor
     */
    public function totalReviewsCount()
    {
        if ($this->role !== 'doctor') {
            return 0;
        }

        return $this->receivedReviews()->count();
    }

    // ==========================================
    // CLINICAL RECORDS RELATIONSHIPS
    // ==========================================

    /**
     * Clinical records created by this doctor
     */
    public function createdClinicalRecords()
    {
        return $this->hasMany(ClinicalRecord::class, 'doctor_id');
    }

    /**
     * Clinical records for this patient
     */
    public function patientClinicalRecords()
    {
        return $this->hasMany(ClinicalRecord::class, 'patient_id');
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Check if user is a doctor
     */
    public function isDoctor()
    {
        return $this->role === 'doctor';
    }

    /**
     * Check if user is a patient
     */
    public function isPatient()
    {
        return $this->role === 'patient';
    }

    /**
     * Get full name
     */
    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    /**
     * Get user's active chats (appointments with confirmed/completed status)
     */
    public function activeChats()
    {
        $appointments = $this->allAppointments()
            ->whereIn('status', ['confirmed', 'completed'])
            ->with(['doctor', 'patient'])
            ->get();

        return $appointments->map(function ($appointment) {
            $otherUser = $this->id === $appointment->doctor_id
                ? $appointment->patient
                : $appointment->doctor;

            $unreadCount = $this->unreadMessagesForAppointment($appointment->id);
            $latestMessage = Message::where('appointment_id', $appointment->id)
                ->latest()
                ->first();

            return [
                'appointment_id' => $appointment->id,
                'other_user' => [
                    'id' => $otherUser->id,
                    'name' => $otherUser->full_name,
                    'role' => $otherUser->role,
                ],
                'unread_count' => $unreadCount,
                'latest_message' => $latestMessage ? [
                    'text' => $latestMessage->message,
                    'sent_at' => $latestMessage->created_at,
                    'is_mine' => $latestMessage->sender_id === $this->id,
                ] : null,
                'status' => $appointment->status,
            ];
        });
    }

    /**
     * Check if user can chat for this appointment
     */
    public function canChatForAppointment($appointmentId)
    {
        $appointment = Appointment::find($appointmentId);

        if (!$appointment) {
            return false;
        }

        // User must be either doctor or patient
        $isParticipant = $appointment->doctor_id === $this->id
            || $appointment->patient_id === $this->id;

        // Appointment must be confirmed or completed
        $validStatus = in_array($appointment->status, ['confirmed', 'completed']);

        return $isParticipant && $validStatus;
    }
}
