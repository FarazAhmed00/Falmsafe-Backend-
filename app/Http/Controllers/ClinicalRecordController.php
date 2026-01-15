<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ClinicalRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ClinicalRecordController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $query = ClinicalRecord::with('appointment');

            if ($user->role === 'doctor') {
                $query->whereHas('appointment', function ($q) use ($user) {
                    $q->where('doctor_id', $user->id);
                });
            } elseif ($user->role === 'patient') {
                $query->whereHas('appointment', function ($q) use ($user) {
                    $q->where('patient_id', $user->id);
                });
            }

            $records = $query->get();

            $records->each(function ($record) {
                $record->files = is_string($record->files) ? json_decode($record->files, true) ?? [] : ($record->files ?? []);

                if ($record->appointment) {
                    $record->appointment_date = $record->appointment->appointment_date;
                    $record->doctor_name = $record->appointment->doctor->full_name ?? 'Unknown Doctor';
                    $record->patient_name = $record->appointment->patient->full_name ?? 'Unknown Patient';
                    $record->appointment_status = $record->appointment->status;
                }
            });

            $records = $records->sortByDesc('appointment_date')->values();

            return response()->json([
                'success' => true,
                'data' => $records,
            ]);
        } catch (\Exception $e) {
            Log::error('Clinical records retrieval error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving clinical records',
            ], 500);
        }
    }

    public function show($appointment_id)
    {
        try {
            $record = ClinicalRecord::where('appointment_id', $appointment_id)->with('appointment')->first();

            if (!$record) {
                return response()->json([
                    'success' => false,
                    'message' => 'Record not found',
                ], 404);
            }

            $record->files = is_string($record->files) ? json_decode($record->files, true) ?? [] : ($record->files ?? []);

            if ($record->appointment) {
                $record->appointment_date = $record->appointment->appointment_date;
                $record->doctor_name = $record->appointment->doctor->full_name ?? 'Unknown Doctor';
                $record->patient_name = $record->appointment->patient->full_name ?? 'Unknown Patient';
            }

            return response()->json([
                'success' => true,
                'data' => $record,
            ]);
        } catch (\Exception $e) {
            Log::error('Clinical record show error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving record',
            ], 500);
        }
    }

    public function uploadFiles(Request $request, $appointment_id)
    {
        try {
            Log::info("File upload started for appointment: $appointment_id by user role: " . $request->user()->role);

            $request->validate([
                'files' => 'required|array',
                'files.*' => 'file|mimes:jpeg,png,pdf,doc,docx|max:10240',
            ]);

            $record = ClinicalRecord::where('appointment_id', $appointment_id)->first();
            if (!$record) {
                $appointment = \App\Models\Appointment::findOrFail($appointment_id);
                $record = ClinicalRecord::create([
                    'appointment_id' => $appointment_id,
                    'files' => [],
                ]);
                Log::info("Created new clinical record for appointment: $appointment_id");
            }

            $uploadedFiles = [];
            $uploadedBy = $request->user()->role; // 'patient' or 'doctor'
            foreach ($request->file('files') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('clinical_records', $fileName, 'public');
                $uploadedFiles[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'type' => $file->getMimeType(),
                    'uploaded_by' => $uploadedBy,
                    'uploaded_at' => now()->toDateTimeString(),
                ];
            }

            $existingFiles = is_string($record->files) ? json_decode($record->files, true) ?? [] : ($record->files ?? []);
            $allFiles = array_merge($existingFiles, $uploadedFiles);
            $record->files = $allFiles; // Save as array (casts will handle)
            $record->save();

            Log::info("Uploaded files: " . json_encode($uploadedFiles));

            return response()->json([
                'success' => true,
                'message' => 'Files uploaded successfully',
                'files' => $uploadedFiles,
            ]);
        } catch (\Exception $e) {
            Log::error('File upload error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error uploading files',
            ], 500);
        }
    }

    public function downloadFile($recordId, $fileIndex)
    {
        try {
            $record = ClinicalRecord::findOrFail($recordId);
            $files = is_string($record->files) ? json_decode($record->files, true) ?? [] : ($record->files ?? []);

            if (isset($files[$fileIndex])) {
                $filePath = $files[$fileIndex]['path'];
                $fileName = $files[$fileIndex]['name'];

                if (Storage::disk('public')->exists($filePath)) {
                    return Storage::disk('public')->download($filePath, $fileName);
                } else {
                    Log::error("File not found on disk: $filePath");
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'File not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Download error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error downloading file',
            ], 500);
        }
    }
}
