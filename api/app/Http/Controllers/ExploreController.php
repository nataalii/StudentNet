<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;

class ExploreController extends Controller
{
    /**
     * Explore feed: students to discover, trending posts, and active universities.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // People to discover — other students, most active first.
        $people = User::query()
            ->where('id', '!=', $userId)
            ->withCount('posts')
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->limit(12)
            ->get();

        // Trending posts — most liked, then most recent.
        $trending = Post::query()
            ->with('user')
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $userId)])
            ->orderByDesc('likes_count')
            ->latest()
            ->limit(8)
            ->get();

        // Universities represented in the community, with member counts.
        $universities = User::query()
            ->whereNotNull('university')
            ->selectRaw('university, COUNT(*) as members')
            ->groupBy('university')
            ->orderByDesc('members')
            ->limit(8)
            ->get();

        return response()->json([
            'people' => $people,
            'trending' => $trending,
            'universities' => $universities,
        ]);
    }
}
