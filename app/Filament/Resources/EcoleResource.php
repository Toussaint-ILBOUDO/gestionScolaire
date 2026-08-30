<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EcoleResource\Pages;
use App\Models\Ecole;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class EcoleResource extends Resource
{
    protected static ?string $model = Ecole::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

    protected static string | \UnitEnum | null $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'École';

    protected static ?string $modelLabelPlural = 'Écoles';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Informations générales')
                ->schema([
                    Forms\Components\TextInput::make('code_ecole')
                        ->label('Code école')
                        ->required()
                        ->maxLength(50),
                    Forms\Components\TextInput::make('nom_officiel')
                        ->label('Nom officiel')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('sigle')
                        ->label('Sigle')
                        ->maxLength(20),
                    Forms\Components\TextInput::make('devise')
                        ->label('Devise')
                        ->maxLength(100),
                ])->columns(2),

            \Filament\Schemas\Components\Section::make('Contact')
                ->schema([
                    Forms\Components\TextInput::make('adresse_physique')
                        ->label('Adresse physique')
                        ->maxLength(255),
                    Forms\Components\TextInput::make('telephone_principal')
                        ->label('Téléphone principal')
                        ->tel()
                        ->maxLength(20),
                    Forms\Components\TextInput::make('email_contact')
                        ->label('Email contact')
                        ->email()
                        ->maxLength(255),
                ])->columns(3),

            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\Toggle::make('statut')
                        ->label('Active')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code_ecole')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nom_officiel')
                    ->label('Nom officiel')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sigle')
                    ->label('Sigle'),
                Tables\Columns\TextColumn::make('email_contact')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('telephone_principal')
                    ->label('Téléphone'),
                Tables\Columns\IconColumn::make('statut')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('statut')
                    ->label('Statut'),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEcoles::route('/'),
            'create' => Pages\CreateEcole::route('/create'),
            'edit' => Pages\EditEcole::route('/{record}/edit'),
        ];
    }

    /**
     * Seuls les super-admins (sans école) peuvent gérer les écoles.
     */
    public static function canAccess(): bool
    {
        return \App\Services\EcoleContext::get() === null;
    }
}
