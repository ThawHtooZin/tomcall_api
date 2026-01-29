<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();

        // Only show conversations that have at least 1 message (Telegram-like).
        $conversations = Conversation::query()
            ->whereHas('participants', function ($query) use ($currentUser) {
                $query->where('user_id', $currentUser->id);
            })
            ->whereHas('messages')
            ->with([
                'users:id,name,username,phone,email',
                'messages' => function ($q) {
                    $q->latest()->limit(1)->with('sender:id,name,username');
                },
            ])
            ->latest('updated_at')
            ->get();

        $payload = $conversations->map(function (Conversation $conversation) use ($currentUser) {
            $other = $conversation->users->firstWhere('id', '!=', $currentUser->id);
            $last = $conversation->messages->first();

            return [
                'id' => $conversation->id,
                'other_user' => $other ? [
                    'id' => $other->id,
                    'name' => $other->name,
                    'username' => $other->username,
                    'phone' => $other->phone,
                    'email' => $other->email,
                ] : null,
                'last_message' => $last ? [
                    'id' => $last->id,
                    'conversation_id' => $last->conversation_id,
                    'sender_id' => $last->sender_id,
                    'body' => $last->body,
                    'created_at' => $last->created_at,
                    'sender' => $last->sender ? [
                        'id' => $last->sender->id,
                        'name' => $last->sender->name,
                        'username' => $last->sender->username,
                    ] : null,
                ] : null,
                'updated_at' => $conversation->updated_at,
            ];
        });

        return response()->json(['conversations' => $payload]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $currentUser = $request->user();
        $otherUserId = (int) $validated['user_id'];

        if ($currentUser->id === $otherUserId) {
            return response()->json(['message' => 'Invalid user'], 422);
        }

        $otherUser = User::find($otherUserId);
        if (!$otherUser) {
            return response()->json(['message' => 'Invalid user'], 422);
        }

        // Non-admins cannot start chats with admins (and admins are hidden in search anyway).
        if (! (bool) $currentUser->is_admin && (bool) $otherUser->is_admin) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $conversation = Conversation::query()
            ->where('is_group', false)
            ->whereHas('participants', function ($query) use ($currentUser) {
                $query->where('user_id', $currentUser->id);
            })
            ->whereHas('participants', function ($query) use ($otherUserId) {
                $query->where('user_id', $otherUserId);
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'is_group' => false,
                'created_by' => $currentUser->id,
            ]);

            ConversationParticipant::insert([
                [
                    'conversation_id' => $conversation->id,
                    'user_id' => $currentUser->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'conversation_id' => $conversation->id,
                    'user_id' => $otherUserId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $conversation->load(['participants.user:id,name,phone,email']);
        $conversationOtherUser = $otherUser;

        return response()->json([
            'conversation' => $conversation,
            'other_user' => [
                'id' => $conversationOtherUser->id,
                'name' => $conversationOtherUser->name,
                'username' => $conversationOtherUser->username,
                'phone' => $conversationOtherUser->phone,
                'email' => $conversationOtherUser->email,
            ],
        ]);
    }
}
