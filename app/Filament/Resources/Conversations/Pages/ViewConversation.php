<?php

namespace App\Filament\Resources\Conversations\Pages;

use App\Filament\Resources\Conversations\ConversationResource;
use App\Models\Message;
use Filament\Resources\Pages\Page;

class ViewConversation extends Page
{
    protected static string $resource = ConversationResource::class;

    protected string $view = 'filament.resources.conversations.pages.view-conversation';

    public int $record;

    public array $conversation = [];

    public array $messages = [];

    public function mount(int $record): void
    {
        $this->record = $record;

        $conversation = ConversationResource::getModel()::query()
            ->with(['users:id,name,username,phone', 'messages.sender:id,name,username'])
            ->findOrFail($record);

        $userIds = $conversation->users->pluck('id')->sort()->values();
        $leftUserId = $userIds->get(0);
        $rightUserId = $userIds->get(1) ?? $leftUserId;

        $this->conversation = [
            'id' => $conversation->id,
            'is_group' => (bool) $conversation->is_group,
            'created_by' => $conversation->created_by,
            'left_user_id' => $leftUserId,
            'right_user_id' => $rightUserId,
            'users' => $conversation->users->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'phone' => $u->phone,
            ])->values()->all(),
        ];

        $this->messages = $conversation->messages
            ->sortBy('created_at')
            ->take(-200)
            ->values()
            ->map(function (Message $m) {
                return [
                    'id' => $m->id,
                    'body' => $m->body,
                    'created_at' => $m->created_at?->toDateTimeString(),
                    'sender' => $m->sender ? [
                        'id' => $m->sender->id,
                        'name' => $m->sender->name,
                        'username' => $m->sender->username,
                    ] : null,
                ];
            })
            ->all();
    }
}

