<?php

namespace App\Http\Controllers;

use App\Models\ConversationParticipant;
use Illuminate\Http\Request;

class ConversationAccessController extends Controller
{
    public function show(Request $request, int $conversationId)
    {
        $exists = ConversationParticipant::query()
            ->where('conversation_id', $conversationId)
            ->where('user_id', $request->user()->id)
            ->exists();

        if (!$exists) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json(['ok' => true]);
    }
}

