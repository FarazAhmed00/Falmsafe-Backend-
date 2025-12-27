<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /**
     * Store a new review for an appointment
     */
    public function store(Request $request, $appointmentId)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'rating' => 'required|integer|min:1|max:5',
                'review' => 'nullable|string|max:1000',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Find appointment
            $appointment = Appointment::findOrFail($appointmentId);

            // Check if user is the patient of this appointment
            if ($appointment->patient_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only review your own appointments'
                ], 403);
            }

            // Check if appointment is completed
            if ($appointment->status !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only review completed appointments'
                ], 400);
            }

            // Check if review already exists
            $existingReview = Review::where('appointment_id', $appointmentId)->first();
            if ($existingReview) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already reviewed this appointment'
                ], 400);
            }

            // Create review
            $review = Review::create([
                'appointment_id' => $appointmentId,
                'doctor_id' => $appointment->doctor_id,
                'patient_id' => auth()->id(),
                'rating' => $request->rating,
                'comment' => $request->review ?? $request->comment,
            ]);

            // Mark appointment as reviewed
            $appointment->update(['review_given' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Review submitted successfully',
                'data' => $review
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit review',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update an existing review
     */
    public function update(Request $request, $id)
    {
        try {
            $review = Review::findOrFail($id);

            // Check authorization
            if ($review->patient_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            // Validate
            $validator = Validator::make($request->all(), [
                'rating' => 'sometimes|integer|min:1|max:5',
                'review' => 'nullable|string|max:1000',
                'comment' => 'nullable|string|max:1000',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Update review
            $updateData = [];
            if ($request->has('rating')) {
                $updateData['rating'] = $request->rating;
            }
            if ($request->has('review')) {
                $updateData['comment'] = $request->review;
            } elseif ($request->has('comment')) {
                $updateData['comment'] = $request->comment;
            }

            $review->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Review updated successfully',
                'data' => $review
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update review',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a review
     */
    public function destroy($id)
    {
        try {
            $review = Review::findOrFail($id);

            // Check authorization
            if ($review->patient_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            // Mark appointment as not reviewed
            if ($review->appointment_id) {
                $appointment = Appointment::find($review->appointment_id);
                if ($appointment) {
                    $appointment->update(['review_given' => false]);
                }
            }

            $review->delete();

            return response()->json([
                'success' => true,
                'message' => 'Review deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete review',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all reviews for a specific doctor
     */
    public function getDoctorReviews($doctorId)
    {
        try {
            $reviews = Review::where('doctor_id', $doctorId)
                ->with([
                    'patient:id,first_name,last_name,photo',
                    'appointment:id,appointment_date'
                ])
                ->latest()
                ->get();

            // Calculate average rating
            $averageRating = $reviews->avg('rating');
            $totalReviews = $reviews->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'reviews' => $reviews,
                    'average_rating' => round($averageRating, 1),
                    'total_reviews' => $totalReviews
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch reviews',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
