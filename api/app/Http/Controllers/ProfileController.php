<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /**
     * Show a student's public profile with their posts.
     */
    public function show(Request $request, User $user)
    {
        $currentId = $request->user()->id;

        $user->loadCount(['posts', 'likes']);

        $posts = $user->posts()
            ->with('user')
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $currentId)])
            ->latest()
            ->get();

        return response()->json([
            'user' => $user,
            'posts' => $posts,
        ]);
    }

    /**
     * Update the current student's own profile.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'university' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $user = $request->user();
        $user->update($data);

        return response()->json($user);
    }
}
