<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\ConfigurationResource\Pages;
use App\Models\Configuration;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class ConfigurationResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = Configuration::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Configuration';

    protected static ?string $modelLabelPlural = 'Configurations';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Configuration')
                ->schema([
                    Forms\Components\Select::make('annee_scolaire_id')
                        ->label('Année scolaire (optionnel)')
                        ->relationship('anneeScolaire', 'libelle')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Forms\Components\Select::make('cle')
                        ->label('Clé')
                        ->options([
                            'coef_devoir' => 'Coéfficient devoirs (coef_devoir)',
                            'coef_composition' => 'Coéfficient composition (coef_composition)',
                            'valeur_point_absence' => 'Valeur point absence (valeur_point_absence)',
                        ])
                        ->required()
                        ->native(false)
                        ->placeholder('Choisir une clé ou saisir librement'),
                    Forms\Components\Select::make('type_valeur')
                        ->label('Type de valeur')
                        ->options([
                            'STRING' => 'Texte',
                            'INTEGER' => 'Entier',
                            'FLOAT' => 'Décimal',
                            'BOOLEAN' => 'Booléen',
                            'JSON' => 'JSON',
                        ])
                        ->default('FLOAT')
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('valeur')
                        ->label('Valeur')
                        ->required()
                        ->maxLength(255),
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
                Tables\Columns\TextColumn::make('cle')
                    ->label('Clé')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('valeur')
                    ->label('Valeur')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type_valeur')
                    ->label('Type')
                    ->badge(),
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
            'index' => Pages\ListConfigurations::route('/'),
            'create' => Pages\CreateConfiguration::route('/create'),
            'edit' => Pages\EditConfiguration::route('/{record}/edit'),
        ];
    }
}
