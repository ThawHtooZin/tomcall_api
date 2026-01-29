<?php

namespace App\Http\Controllers;

use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MessageController extends Controller
{
    public function index(Request $request, int $conversationId)
    {
        if (!$this->isParticipant($request, $conversationId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $messages = Message::query()
            ->where('conversation_id', $conversationId)
            ->with('sender:id,name,username')
            ->orderBy('created_at')
            ->get();

        return response()->json(['messages' => $messages]);
    }

    public function store(Request $request, int $conversationId)
    {
        if (!$this->isParticipant($request, $conversationId)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'body' => ['required', 'string'],
        ]);

        $message = Message::create([
            'conversation_id' => $conversationId,
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        $message->load('sender:id,name,username');

        $this->broadcastToWebsocketServer($conversationId, $message);

        return response()->json(['message' => $message], 201);
    }

    private function isParticipant(Request $request, int $conversationId): bool
    {
        return ConversationParticipant::query()
            ->where('conversation_id', $conversationId)
            ->where('user_id', $request->user()->id)
            ->exists();
    }

    private function broadcastToWebsocketServer(int $conversationId, Message $message): void
    {
        $wsUrl = env('WS_SERVER_URL', 'http://192.168.100.91:8765');
        $secret = env('WS_SHARED_SECRET', 'dev-secret');
        $url = $wsUrl.'/internal/broadcast';

        try {
            \Log::info('WS broadcast: sending to '.$url.' conversation_id='.$conversationId.' message_id='.$message->id);
            $response = Http::timeout(5)
                ->withHeaders(['X-WS-SECRET' => $secret])
                ->post($url, [
                    'conversation_id' => $conversationId,
                    'message' => [
                        'id' => $message->id,
                        'conversation_id' => $message->conversation_id,
                        'sender_id' => $message->sender_id,
                        'body' => $message->body,
                        'created_at' => $message->created_at,
                        'sender' => [
                            'id' => $message->sender->id,
                            'name' => $message->sender->name,
                            'username' => $message->sender->username,
                        ],
                    ],
                ]);
            if ($response->successful()) {
                \Log::info('WS broadcast: ok conversation_id='.$conversationId.' response='.$response->body());
            } else {
                \Log::warning('WS broadcast: failed conversation_id='.$conversationId.' status='.$response->status().' body='.$response->body());
            }
        } catch (\Throwable $e) {
            \Log::error('WS broadcast: error conversation_id='.$conversationId.' '.$e->getMessage());
            report($e);
        }
    }
}
