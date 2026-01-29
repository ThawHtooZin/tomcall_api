<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('username')
                    ->helperText('Unique username (letters, numbers, underscores).')
                    ->regex('/^[a-z][a-z0-9_]{2,19}$/i')
                    ->required(),
                TextInput::make('phone')
                    ->tel()
                    ->placeholder('+959xxxxxxxxx')
                    ->helperText('Myanmar only. Format: +95 followed by digits (e.g. +959123456789).')
                    ->regex('/^\+95\d{7,12}$/')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Toggle::make('is_admin')
                    ->label('Admin')
                    ->default(false),
                Toggle::make('is_disabled')
                    ->label('Disabled')
                    ->default(false),
            ]);
    }
}
