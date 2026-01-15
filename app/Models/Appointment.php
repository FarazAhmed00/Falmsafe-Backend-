<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'patient_id',
        'appointment_date',
        'appointment_time',
        'status',
        'review_given',
        'notes',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'review_given' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    /**
     * Doctor for this appointment
     */
    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * Patient for this appointment
     */
    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    /**
     * Messages for this appointment
     */
    public function messages()
    {
        return $this->hasMany(Message::class, 'appointment_id')
            ->orderBy('created_at', 'asc');
    }

    /**
     * Reviews for this appointment
     */
    public function reviews()
    {
        return $this->hasMany(Review::class, 'appointment_id');
    }

    /**
     * Clinical records for this appointment
     */
    public function clinicalRecords()
    {
        return $this->hasMany(ClinicalRecord::class, 'appointment_id');
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Check if appointment is active (can chat)
     */
    public function isActive()
    {
        return in_array($this->status, ['confirmed', 'completed']);
    }

    /**
     * Check if appointment is confirmed
     */
    public function isConfirmed()
    {
        return $this->status === 'confirmed';
    }

    /**
     * Check if appointment is completed
     */
    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    /**
     * Check if appointment is cancelled
     */
    public function isCancelled()
    {
        return $this->status === 'cancelled';
    }

    /**
     * Get unread messages count for a specific user
     */
    public function unreadMessagesFor($userId)
    {
        return $this->messages()
            ->where('receiver_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get latest message
     */
    public function latestMessage()
    {
        return $this->messages()->latest()->first();
    }

    /**
     * Mark all messages as read for a user
     */
    public function markMessagesAsReadFor($userId)
    {
        return $this->messages()
            ->where('receiver_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Check if user is participant in this appointment
     */
    public function hasParticipant($userId)
    {
        return $this->doctor_id === $userId || $this->patient_id === $userId;
    }

    /**
     * Get the other participant (if current user is doctor, return patient and vice versa)
     */
    public function getOtherParticipant($currentUserId)
    {
        if ($this->doctor_id === $currentUserId) {
            return $this->patient;
        } elseif ($this->patient_id === $currentUserId) {
            return $this->doctor;
        }

        return null;
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Scope for active appointments
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['confirmed', 'completed']);
    }

    /**
     * Scope for pending appointments
     */
    public function scopePending($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope for appointments of a specific user (doctor or patient)
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('doctor_id', $userId)
            ->orWhere('patient_id', $userId);
    }

    /**
     * Scope for doctor's appointments
     */
    public function scopeForDoctor($query, $doctorId)
    {
        return $query->where('doctor_id', $doctorId);
    }

    /**
     * Scope for patient's appointments
     */
    public function scopeForPatient($query, $patientId)
    {
        return $query->where('patient_id', $patientId);
    }
}
