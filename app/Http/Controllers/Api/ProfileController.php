<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Requests\User\SetLocaleRequest;
use App\Http\Resources\UserResource;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * Update User Profile.
     *
     * @group User Profile
     *
     * Update the authenticated user's profile information.
     * Users can only update their own profile.
     * Supports file uploads for avatar and logo images, compatible with S3 storage.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the user. Must match the authenticated user's ID. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam first_name string optional The user's first name. Example: John
     * @bodyParam last_name string optional The user's last name. Example: Doe
     * @bodyParam birth_date date optional The user's birth date (YYYY-MM-DD). Example: 1990-05-15
     * @bodyParam exam_date date optional The student's real exam date (YYYY-MM-DD). Example: 2025-12-20
     * @bodyParam address_one string optional Primary address line. Example: 123 Main Street
     * @bodyParam address_two string optional Secondary address line (apartment, suite, etc.). Example: Apt 4B
     * @bodyParam city string optional City name. Example: Amsterdam
     * @bodyParam country string optional Country code or name. Example: NL
     * @bodyParam mobile string optional Phone number with country code. Example: +31612345678
     * @bodyParam student_progress_update_period string optional Frequency for receiving student progress updates (for partners only). Options: NEVER (default), WEEKLY, MONTHLY. Example: WEEKLY
     * @bodyParam avatar_file file optional Profile avatar image file (jpeg, jpg, png, gif, max 2MB). No-example
     * @bodyParam logo_file file optional Partner/business logo image file (jpeg, jpg, png, gif, svg, max 2MB). No-example
     * 
     * Note: Use POST method when uploading files. PUT/PATCH methods are also supported but require multipart/form-data handling.
     *
     * @param UpdateProfileRequest $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateProfileRequest $request, string $id)
    {
        try {
            DB::beginTransaction();

            // Find the user
            $user = User::with('profile')->findOrFail($id);

            // Get validated data
            $validatedData = $request->validated();

            // Handle avatar upload
            if ($request->hasFile('avatar_file')) {
                $avatarUrl = $this->handleFileUpload(
                    $request->file('avatar_file'),
                    'avatars',
                    $user->profile?->avatar_url
                );
                $validatedData['avatar_url'] = $avatarUrl;
            }

            // Handle logo upload
            if ($request->hasFile('logo_file')) {
                $logoUrl = $this->handleFileUpload(
                    $request->file('logo_file'),
                    'logos',
                    $user->profile?->logo_url
                );
                $validatedData['logo_url'] = $logoUrl;
            }

            // Remove file inputs from validated data before saving to profile
            unset($validatedData['avatar_file'], $validatedData['logo_file']);

            // Update or create profile
            if ($user->profile) {
                $user->profile->update($validatedData);
            } else {
                $validatedData['user_id'] = $user->id;
                $user->profile()->create($validatedData);
            }

            DB::commit();

            // Reload user with fresh profile data
            $user->load('profile');

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => new UserResource($user),
                'message' => __('messages.profile.updated')
            ]);

        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 403,
                'message' => $e->getMessage()
            ], 403);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'User not found'
            ], 404);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to update profile: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle file upload to storage (local or S3).
     * Automatically uses the default disk configured in config/filesystems.php.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $directory
     * @param string|null $oldFilePath
     * @return string The public URL of the uploaded file
     */
    private function handleFileUpload($file, string $directory, ?string $oldFilePath = null): string
    {
        // Get the default disk (local, public, or s3)
        $disk = config('filesystems.default');

        // Delete old file if it exists
        if ($oldFilePath) {
            $this->deleteFile($oldFilePath, $disk);
        }

        // Generate unique filename
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = $directory . '/' . $filename;

        // Store file with public visibility
        Storage::disk($disk)->put($path, file_get_contents($file), 'public');

        // Return the public URL
        return Storage::disk($disk)->url($path);
    }

    /**
     * Delete a file from storage.
     *
     * @param string $fileUrl
     * @param string $disk
     * @return void
     */
    private function deleteFile(string $fileUrl, string $disk): void
    {
        try {
            // Extract path from URL
            $path = $this->extractPathFromUrl($fileUrl, $disk);

            if ($path && Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        } catch (\Exception $e) {
            // Log error but don't fail the request
            \Log::warning('Failed to delete old file: ' . $e->getMessage());
        }
    }

    /**
     * Extract storage path from public URL.
     *
     * @param string $url
     * @param string $disk
     * @return string|null
     */
    private function extractPathFromUrl(string $url, string $disk): ?string
    {
        // For S3, extract the path after the bucket URL
        if ($disk === 's3') {
            $bucketUrl = config('filesystems.disks.s3.url');
            if ($bucketUrl && strpos($url, $bucketUrl) === 0) {
                return str_replace($bucketUrl . '/', '', $url);
            }
        }

        // For local storage, extract the path after /storage/
        if (in_array($disk, ['local', 'public'])) {
            if (preg_match('/\/storage\/(.+)/', $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Set User Locale.
     *
     * @group User Profile
     *
     * Update the authenticated user's locale preference.
     * Users can only update their own locale.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the user. Must match the authenticated user's ID. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam locale string required The locale code (en or nl). Example: nl
     *
     * @param SetLocaleRequest $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function setLocale(SetLocaleRequest $request, string $id)
    {
        try {
            DB::beginTransaction();

            // Find the user
            $user = User::with('profile')->findOrFail($id);

            // Get validated data
            $validatedData = $request->validated();

            // Update or create profile with locale
            if ($user->profile) {
                $user->profile->update($validatedData);
            } else {
                $validatedData['user_id'] = $user->id;
                $user->profile()->create($validatedData);
            }

            DB::commit();

            // Reload user with fresh profile data
            $user->load('profile');

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => new UserResource($user),
                'message' => __('messages.profile.locale_updated')
            ]);

        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 403,
                'message' => $e->getMessage()
            ], 403);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'User not found'
            ], 404);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to update locale: ' . $e->getMessage()
            ], 500);
        }
    }
}
