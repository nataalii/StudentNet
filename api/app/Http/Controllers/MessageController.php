<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * List the current user's conversations (one row per other participant),
     * with the last message and the unread count.
     */
    public function conversations(Request $request)
    {
        $me = $request->user()->id;

        $messages = Message::query()
            ->where('sender_id', $me)
            ->orWhere('receiver_id', $me)
            ->with(['sender', 'receiver'])
            ->latest()
            ->get();

        $conversations = $messages
            ->groupBy(fn ($m) => $m->sender_id === $me ? $m->receiver_id : $m->sender_id)
            ->map(function ($msgs) use ($me) {
                $last = $msgs->first(); // newest, thanks to latest()
                $other = $last->sender_id === $me ? $last->receiver : $last->sender;

                return [
                    'user' => $other,
                    'last_message' => [
                        'body' => $last->body,
                        'created_at' => $last->created_at,
                        'from_me' => $last->sender_id === $me,
                    ],
                    'unread' => $msgs->where('receiver_id', $me)->whereNull('read_at')->count(),
                ];
            })
            ->values();

        return response()->json($conversations);
    }

    /**
     * Total number of unread messages for the current user (for the nav badge).
     */
    public function unread(Request $request)
    {
        $count = Message::where('receiver_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Show the full thread with a given user, and mark their messages as read.
     */
    public function thread(Request $request, User $user)
    {
        $me = $request->user()->id;

        // Mark their messages to me as read.
        Message::where('sender_id', $user->id)
            ->where('receiver_id', $me)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = Message::query()
            ->where(fn ($q) => $q->where('sender_id', $me)->where('receiver_id', $user->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $user->id)->where('receiver_id', $me))
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'user' => $user,
            'messages' => $messages,
        ]);
    }

    /**
     * Send a message to a given user.
     */
    public function send(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            abort(422, 'You cannot message yourself.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $user->id,
            'body' => $data['body'],
        ]);

        return response()->json($message, 201);
    }
}
