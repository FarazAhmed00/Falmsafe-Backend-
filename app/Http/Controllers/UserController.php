<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    // Get all doctors WITH average ratings
    public function getAllDoctors()
    {
        try {
            $doctors = User::where('role', 'doctor')
                          ->select('id', 'first_name', 'last_name', 'email', 'specialization', 'photo', 'bio')
                          ->get();

            $doctorsWithRatings = $doctors->map(function ($doctor) {
                $reviews = Review::where('doctor_id', $doctor->id);
                $averageRating = $reviews->avg('rating') ?? 0;
                $totalReviews = $reviews->count();

                return [
                    'id' => $doctor->id,
                    'first_name' => $doctor->first_name,
                    'last_name' => $doctor->last_name,
                    'email' => $doctor->email,
                    'specialization' => $doctor->specialization ?? 'General Practitioner',
                    'photo' => $doctor->photo,
                    'bio' => $doctor->bio,
                    'average_rating' => round($averageRating, 1),
                    'total_reviews' => $totalReviews
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $doctorsWithRatings
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch doctors',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get single doctor by ID WITH average rating
    public function getDoctor($id)
    {
        try {

            $doctor = User::where('role', 'doctor')
                         ->select('id', 'first_name', 'last_name', 'email', 'specialization', 'bio', 'photo')
                         ->find($id);

            if (!$doctor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Doctor not found'
                ], 404);
            }

            $reviews = Review::where('doctor_id', $doctor->id);
            $averageRating = $reviews->avg('rating') ?? 0;
            $totalReviews = $reviews->count();

            $doctorData = [
                'id' => $doctor->id,
                'first_name' => $doctor->first_name,
                'last_name' => $doctor->last_name,
                'email' => $doctor->email,
                'specialization' => $doctor->specialization ?? 'General Practitioner',
                'photo' => $doctor->photo,
                'bio' => $doctor->bio,
                'average_rating' => round($averageRating, 1),
                'total_reviews' => $totalReviews
            ];

            return response()->json([
                'success' => true,
                'data' => $doctorData
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch doctor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get all patients
    public function getAllPatients()
    {
        try {
            $patients = User::where('role', 'patient')
                           ->select('id', 'first_name', 'last_name', 'email', 'photo', 'bio')
                           ->get();

            return response()->json([
                'success' => true,
                'data' => $patients
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch patients',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get single patient by ID
    public function getPatient($id)
    {
        try {
            $patient = User::where('role', 'patient')
                          ->select('id', 'first_name', 'last_name', 'email', 'photo', 'bio')
                          ->find($id);

            if (!$patient) {
                return response()->json([
                    'success' => false,
                    'message' => 'Patient not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $patient
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch patient',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
