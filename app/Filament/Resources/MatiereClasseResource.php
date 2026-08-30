<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\MatiereClasseResource\Pages;
use App\Models\MatiereClasse;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class MatiereClasseResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = MatiereClasse::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-link';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Affectation matière-classe';

    protected static ?string $modelLabelPlural = 'Affectations matière-classe';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Affectation')
                ->schema([
                    Forms\Components\Select::make('annee_scolaire_id')
                        ->label('Année scolaire')
                        ->relationship('anneeScolaire', 'libelle')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('classe_id')
                        ->label('Classe')
                        ->relationship('classe', 'nom_classe')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('matiere_id')
                        ->label('Matière')
                        ->relationship('matiere', 'libelle_court')
                        ->required()
                        ->searchable()
                        ->preload(),
                ])->columns(3),

            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\TextInput::make('coefficient')
                        ->label('Coefficient')
                        ->required()
                        ->numeric()
                        ->step(0.01)
                        ->minValue(0.01),
                    Forms\Components\TextInput::make('volume_horaire')
                        ->label('Volume horaire (h/semaine)')
                        ->numeric()
                        ->step(0.5)
                        ->minValue(0),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('anneeScolaire.libelle')
                    ->label('Année')
                    ->sortable(),
                Tables\Columns\TextColumn::make('classe.nom_classe')
                    ->label('Classe')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('matiere.libelle_court')
                    ->label('Matière')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('coefficient')
                    ->label('Coefficient')
                    ->sortable(),
                Tables\Columns\TextColumn::make('volume_horaire')
                    ->label('Volume horaire')
                    ->sortable(),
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
            'index' => Pages\ListMatiereClasses::route('/'),
            'create' => Pages\CreateMatiereClasse::route('/create'),
            'edit' => Pages\EditMatiereClasse::route('/{record}/edit'),
        ];
    }
}
