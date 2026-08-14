<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * The main feed: all posts, newest first, with author and counts.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $posts = Post::query()
            ->with('user')
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $userId)])
            ->latest()
            ->paginate(10);

        return response()->json($posts);
    }

    /**
     * Create a new post.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $post = $request->user()->posts()->create($data);

        return response()->json(
            $post->load('user')->loadCount(['likes', 'comments']),
            201
        );
    }

    /**
     * Show a single post with its comments.
     */
    public function show(Request $request, Post $post)
    {
        $userId = $request->user()->id;

        $post->load(['user', 'comments.user'])
            ->loadCount(['likes', 'comments'])
            ->loadExists(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $userId)]);

        return response()->json($post);
    }

    /**
     * Delete a post (only the author may do this).
     */
    public function destroy(Request $request, Post $post)
    {
        if ($post->user_id !== $request->user()->id) {
            abort(403, 'You can only delete your own posts.');
        }

        $post->delete();

        return response()->json(['message' => 'Post deleted']);
    }
}
