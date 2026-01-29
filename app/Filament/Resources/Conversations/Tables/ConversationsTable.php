<?php

namespace App\Filament\Resources\Conversations\Tables;

use App\Models\Conversation;
use Filament\Actions\Action;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConversationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('users')
                    ->label('Participants')
                    ->getStateUsing(function (Conversation $record): string {
                        return $record->users
                            ->map(function ($u) {
                                $username = $u->username ? '@'.$u->username : null;
                                return trim(($u->name ?? '').' '.$username);
                            })
                            ->filter()
                            ->implode(', ');
                    })
                    ->wrap(),
                BadgeColumn::make('messages_count')
                    ->label('Msgs')
                    ->sortable(),
                TextColumn::make('last_message')
                    ->label('Last message')
                    ->getStateUsing(function (Conversation $record): string {
                        $last = $record->messages->first();
                        return $last?->body ?? '';
                    })
                    ->limit(60),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Conversation $record): string => route('filament.admin.resources.conversations.view', ['record' => $record])),
            ])
            ->toolbarActions([]);
    }
}
