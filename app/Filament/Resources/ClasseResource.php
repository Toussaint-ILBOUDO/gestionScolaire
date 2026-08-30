<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\ClasseResource\Pages;
use App\Models\Classe;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class ClasseResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = Classe::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Classe';

    protected static ?string $modelLabelPlural = 'Classes';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Classe')
                ->schema([
                    Forms\Components\Select::make('annee_scolaire_id')
                        ->label('Année scolaire')
                        ->relationship('anneeScolaire', 'libelle')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('niveau_id')
                        ->label('Niveau')
                        ->relationship('niveau', 'libelle')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('nom_classe')
                        ->label('Nom de la classe')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('6ème A'),
                    Forms\Components\TextInput::make('capacite_max')
                        ->label('Capacité maximale')
                        ->required()
                        ->numeric()
                        ->minValue(1),
                ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('anneeScolaire.libelle')
                    ->label('Année')
                    ->sortable(),
                Tables\Columns\TextColumn::make('niveau.libelle')
                    ->label('Niveau')
                    ->sortable(),
                Tables\Columns\TextColumn::make('nom_classe')
                    ->label('Classe')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('capacite_max')
                    ->label('Capacité')
                    ->sortable(),
                Tables\Columns\TextColumn::make('inscriptions_count')
                    ->counts('inscriptions')
                    ->label('Inscrits')
                    ->sortable(),
            ])
            ->defaultSort('nom_classe')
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
            'index' => Pages\ListClasses::route('/'),
            'create' => Pages\CreateClasse::route('/create'),
            'edit' => Pages\EditClasse::route('/{record}/edit'),
        ];
    }
}
