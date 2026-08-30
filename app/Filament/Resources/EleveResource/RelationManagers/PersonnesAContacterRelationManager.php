<?php

namespace App\Filament\Resources\EleveResource\RelationManagers;

use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class PersonnesAContacterRelationManager extends RelationManager
{
    protected static string $relationship = 'personnesAContacter';

    protected static ?string $title = 'Personnes à contacter';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('nom')
                ->label('Nom')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('prenom')
                ->label('Prénom')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('relation')
                ->label('Lien de parenté')
                ->options([
                    'PERE' => 'Père',
                    'MERE' => 'Mère',
                    'TUTEUR' => 'Tuteur',
                    'AUTRE' => 'Autre',
                ])
                ->required(),
            Forms\Components\TextInput::make('telephone_principal')
                ->label('Téléphone principal')
                ->tel()
                ->required()
                ->maxLength(20),
            Forms\Components\TextInput::make('telephone_secondaire')
                ->label('Téléphone secondaire')
                ->tel()
                ->maxLength(20),
            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(255),
            Forms\Components\TextInput::make('profession')
                ->label('Profession')
                ->maxLength(255),
            Forms\Components\Textarea::make('adresse')
                ->label('Adresse')
                ->rows(2)
                ->maxLength(500),
            Forms\Components\Toggle::make('est_representant_legal')
                ->label('Représentant légal')
                ->default(false),
            Forms\Components\Toggle::make('est_contact_urgence')
                ->label('Contact d\'urgence')
                ->default(false),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nom')
            ->columns([
                Tables\Columns\TextColumn::make('nom')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('prenom')
                    ->label('Prénom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('relation')
                    ->label('Lien')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'PERE' => 'info',
                        'MERE' => 'danger',
                        'TUTEUR' => 'warning',
                        'AUTRE' => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'PERE' => 'Père',
                        'MERE' => 'Mère',
                        'TUTEUR' => 'Tuteur',
                        'AUTRE' => 'Autre',
                    }),
                Tables\Columns\TextColumn::make('telephone_principal')
                    ->label('Téléphone')
                    ->searchable(),
                Tables\Columns\IconColumn::make('est_representant_legal')
                    ->label('Rep. légal')
                    ->boolean(),
                Tables\Columns\IconColumn::make('est_contact_urgence')
                    ->label('Urgence')
                    ->boolean(),
            ])
            ->filters([])
            ->headerActions([
                Actions\CreateAction::make(),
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
}
