<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PersonneAContacterResource\Pages;
use App\Models\Eleve;
use App\Models\PersonneAContacter;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class PersonneAContacterResource extends Resource
{
    protected static ?string $model = PersonneAContacter::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-phone';

    protected static string | \UnitEnum | null $navigationGroup = 'Académique';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Personne à contacter';

    protected static ?string $modelLabelPlural = 'Personnes à contacter';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Identification')
                ->schema([
                    Forms\Components\Select::make('eleve_id')
                        ->label('Élève')
                        ->options(fn () => Eleve::with('media')
                            ->get()
                            ->mapWithKeys(fn ($eleve) => [
                                $eleve->id => $eleve->nom . ' ' . $eleve->prenom,
                            ]))
                        ->searchable()
                        ->preload()
                        ->required(),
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
                ])->columns(2),

            \Filament\Schemas\Components\Section::make('Contact')
                ->schema([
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
                ])->columns(2),

            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\Toggle::make('est_representant_legal')
                        ->label('Représentant légal')
                        ->default(false),
                    Forms\Components\Toggle::make('est_contact_urgence')
                        ->label('Contact d\'urgence')
                        ->default(false),
                    Forms\Components\TextInput::make('ordre_priorite')
                        ->label('Ordre de priorité')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required(),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('eleve.nom')
                    ->label('Élève')
                    ->searchable()
                    ->sortable(),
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
            ])
            ->filters([])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['eleve']));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPersonnesAContacter::route('/'),
            'create' => Pages\CreatePersonneAContacter::route('/create'),
            'edit' => Pages\EditPersonneAContacter::route('/{record}/edit'),
        ];
    }
}
