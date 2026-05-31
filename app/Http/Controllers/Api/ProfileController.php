<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function getProfile()
    {
        return response()->json(auth()->user());
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = auth()->user();

        if ($request->hasFile('avatar')) {
            // Delete old avatar if it exists
            if ($user->avatar && Storage::disk('public')->exists(str_replace('/storage/', '', $user->avatar))) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $user->avatar));
            }

            // Store new avatar
            $path = $request->file('avatar')->store('avatars', 'public');
            
            // Update user record with public URL
            $avatarUrl = Storage::url($path);
            $user->avatar = $avatarUrl;
            $user->save();

            return response()->json([
                'message' => 'Avatar updated successfully',
                'avatar_url' => $avatarUrl
            ]);
        }

        return response()->json(['message' => 'No image provided'], 400);
    }
}
