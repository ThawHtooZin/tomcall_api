<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ip')
                    ->label('IP')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->getStateUsing(fn (ActivityLog $record): string => (string) ($record->request_body['phone'] ?? ''))
                    ->searchable(query: function ($query, string $search) {
                        $query->where('request_body', 'like', '%"phone":"'.$search.'"%');
                    })
                    ->toggleable(),
                TextColumn::make('status_code')
                    ->label('Status')
                    ->sortable(),
                TextColumn::make('user_agent')
                    ->label('Device')
                    ->limit(60)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Status')
                    ->options([
                        200 => '200',
                        201 => '201',
                        204 => '204',
                        400 => '400',
                        401 => '401',
                        403 => '403',
                        404 => '404',
                        422 => '422',
                        500 => '500',
                    ]),
            ])
            ->recordActions([
                // read-only
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
