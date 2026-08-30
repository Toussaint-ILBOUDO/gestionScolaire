<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\PeriodeScolaireResource\Pages;
use App\Models\PeriodeScolaire;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class PeriodeScolaireResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = PeriodeScolaire::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Période scolaire';

    protected static ?string $modelLabelPlural = 'Périodes scolaires';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Période scolaire')
                ->schema([
                    Forms\Components\Select::make('annee_scolaire_id')
                        ->label('Année scolaire')
                        ->relationship('anneeScolaire', 'libelle')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('libelle')
                        ->label('Libellé')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('1er Trimestre'),
                    Forms\Components\TextInput::make('numero_ordre')
                        ->label('Numéro d\'ordre')
                        ->required()
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10),
                ])->columns(3),

            \Filament\Schemas\Components\Section::make('Dates')
                ->schema([
                    Forms\Components\DatePicker::make('date_debut')
                        ->label('Date de début')
                        ->required(),
                    Forms\Components\DatePicker::make('date_fin')
                        ->label('Date de fin')
                        ->required(),
                    Forms\Components\Toggle::make('est_cloturee')
                        ->label('Clôturée')
                        ->default(false),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('anneeScolaire.libelle')
                    ->label('Année')
                    ->sortable(),
                Tables\Columns\TextColumn::make('libelle')
                    ->label('Libellé')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('numero_ordre')
                    ->label('Ordre')
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_debut')
                    ->label('Début')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_fin')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\IconColumn::make('est_cloturee')
                    ->label('Clôturée')
                    ->boolean(),
            ])
            ->defaultSort('numero_ordre')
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
            'index' => Pages\ListPeriodesScolaires::route('/'),
            'create' => Pages\CreatePeriodeScolaire::route('/create'),
            'edit' => Pages\EditPeriodeScolaire::route('/{record}/edit'),
        ];
    }
}
