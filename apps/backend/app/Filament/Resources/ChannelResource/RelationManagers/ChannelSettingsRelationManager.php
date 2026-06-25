<?php

namespace App\Filament\Resources\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ChannelSettingsRelationManager extends RelationManager
{
    protected static string $relationship = 'channelSettings';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('resolution')
                    ->required()
                    ->default('1080p'),
                Forms\Components\TextInput::make('bitrate')
                    ->required()
                    ->default('5000')
                    ->numeric(),
                Forms\Components\Select::make('encoding_format')
                    ->required()
                    ->default('h264')
                    ->options([
                        'h264' => 'H.264',
                        'h265' => 'H.265/HEVC',
                        'vp9' => 'VP9',
                        'av1' => 'AV1',
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('resolution')
            ->columns([
                Tables\Columns\TextColumn::make('resolution')
                    ->searchable(),
                Tables\Columns\TextColumn::make('bitrate')
                    ->sortable(),
                Tables\Columns\TextColumn::make('encoding_format')
                    ->label('Encoding Format')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
