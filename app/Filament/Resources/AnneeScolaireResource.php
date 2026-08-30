<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\AnneeScolaireResource\Pages;
use App\Models\AnneeScolaire;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class AnneeScolaireResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = AnneeScolaire::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Année scolaire';

    protected static ?string $modelLabelPlural = 'Années scolaires';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Année scolaire')
                ->schema([
                    Forms\Components\TextInput::make('libelle')
                        ->label('Libellé')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('2025-2026'),
                    Forms\Components\DatePicker::make('date_debut')
                        ->label('Date de début')
                        ->required(),
                    Forms\Components\DatePicker::make('date_fin')
                        ->label('Date de fin')
                        ->required(),
                ])->columns(3),

            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\Toggle::make('est_active')
                        ->label('Année active')
                        ->default(false),
                    Forms\Components\Toggle::make('est_verrouillee')
                        ->label('Verrouillée')
                        ->default(false),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('libelle')
                    ->label('Libellé')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_debut')
                    ->label('Début')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_fin')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\IconColumn::make('est_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\IconColumn::make('est_verrouillee')
                    ->label('Verrouillée')
                    ->boolean(),
                Tables\Columns\TextColumn::make('periodes_count')
                    ->counts('periodes')
                    ->label('Périodes')
                    ->sortable(),
                Tables\Columns\TextColumn::make('classes_count')
                    ->counts('classes')
                    ->label('Classes')
                    ->sortable(),
            ])
            ->defaultSort('date_debut', true)
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Supprimer cette année scolaire supprimera toutes les données associées.'),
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
            'index' => Pages\ListAnneesScolaires::route('/'),
            'create' => Pages\CreateAnneeScolaire::route('/create'),
            'edit' => Pages\EditAnneeScolaire::route('/{record}/edit'),
        ];
    }
}
