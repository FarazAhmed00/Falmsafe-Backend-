<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    // Get authenticated user's profile
    public function getProfile(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $userData = $user->only([
                'id', 'first_name', 'last_name', 'email', 'role',
                'dob', 'gender', 'bio', 'photo', 'specialization'
            ]);

            Log::info('Profile fetched:', ['user_id' => $user->id, 'photo' => $userData['photo']]);

            return response()->json([
                'success' => true,
                'data' => $userData,
            ]);
        } catch (\Exception $e) {
            Log::error('Profile fetch error:', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Update authenticated user's profile
    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            Log::info('Profile update started:', [
                'user_id' => $user->id,
                'has_photo' => $request->hasFile('photo'),
                'fields' => $request->except(['password', 'photo'])
            ]);

            // Validate
            $validator = Validator::make($request->all(), [
                'first_name' => 'sometimes|required|string|max:255',
                'last_name' => 'sometimes|required|string|max:255',
                'bio' => 'sometimes|nullable|string|max:1000',
                'specialization' => 'sometimes|nullable|string|max:255',
                'dob' => 'sometimes|nullable|date|before:today',
                'gender' => 'sometimes|nullable|string|in:male,female,other',
                'password' => 'sometimes|nullable|string|min:3',
                'photo' => 'sometimes|nullable|image|mimes:jpeg,jpg,png|max:5120',
            ]);

            if ($validator->fails()) {
                Log::error('Validation failed:', $validator->errors()->toArray());
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Update fields
            $fieldsToUpdate = ['first_name', 'last_name', 'bio', 'specialization', 'dob', 'gender'];
            foreach ($fieldsToUpdate as $field) {
                if ($request->has($field)) {
                    $user->$field = $request->$field;
                }
            }

            // Password
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            if ($request->hasFile('photo')) {
                Log::info('Processing photo upload');

                // Delete old photo
                if ($user->photo && !str_contains($user->photo, 'dicebear')) {
                    $oldPath = str_replace('/storage/', '', $user->photo);
                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                        Log::info('Old photo deleted: ' . $oldPath);
                    }
                }

                // Store new photo
                $path = $request->file('photo')->store('profile_photos', 'public');
                $user->photo = '/storage/' . $path;

                Log::info('New photo stored:', ['path' => $user->photo]);
            }

            $user->save();
            Log::info('Profile updated successfully:', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => $user->only([
                    'id', 'first_name', 'last_name', 'email', 'role',
                    'dob', 'gender', 'bio', 'photo', 'specialization'
                ]),
            ]);

        } catch (\Exception $e) {
            Log::error('Profile update error:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
