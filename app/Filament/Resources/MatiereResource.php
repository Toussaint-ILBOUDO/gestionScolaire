<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\MatiereResource\Pages;
use App\Models\Matiere;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class MatiereResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = Matiere::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-book-open';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Matière';

    protected static ?string $modelLabelPlural = 'Matières';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Matière')
                ->schema([
                    Forms\Components\Select::make('section_matiere_id')
                        ->label('Section de matière')
                        ->relationship('sectionMatiere', 'libelle')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('code_matiere')
                        ->label('Code matière')
                        ->required()
                        ->maxLength(20)
                        ->placeholder('MATH-6'),
                    Forms\Components\TextInput::make('libelle_court')
                        ->label('Libellé court')
                        ->required()
                        ->maxLength(50)
                        ->placeholder('Mathématiques'),
                    Forms\Components\TextInput::make('libelle_long')
                        ->label('Libellé long')
                        ->maxLength(255),
                ])->columns(2),

            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\Select::make('type_matiere')
                        ->label('Type de matière')
                        ->options([
                            'SIMPLE' => 'Simple',
                            'COMPOSITE' => 'Composite',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('coefficient_intrinseque')
                        ->label('Coefficient intrinsèque')
                        ->numeric()
                        ->step(0.001)
                        ->minValue(0.001)
                        ->required(fn (Get $get): bool => $get('type_matiere') === 'SIMPLE' && filled($get('matiere_parent_id')))
                        ->helperText(fn (Get $get): ?string => match ($get('type_matiere')) {
                            'SIMPLE' => blank($get('matiere_parent_id'))
                                ? 'Coefficient NULL : il est géré par classe.'
                                : 'Coefficient de la sous-matière.',
                            'COMPOSITE' => 'Réservé aux matières composées.',
                            default => null,
                        })
                        ->visible(fn (Get $get): bool => $get('type_matiere') === 'SIMPLE' && filled($get('matiere_parent_id')))
                        ->dehydrated(fn (Get $get): bool => $get('type_matiere') === 'SIMPLE' && filled($get('matiere_parent_id'))),
                    Forms\Components\TextInput::make('ordre_affichage')
                        ->label('Ordre d\'affichage')
                        ->numeric()
                        ->minValue(1),
                    Forms\Components\Select::make('matiere_parent_id')
                        ->label('Matière parente')
                        ->relationship('matiereParent', 'libelle_court')
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->visible(fn (Get $get): bool => $get('type_matiere') === 'SIMPLE')
                        ->dehydrated(fn (Get $get): bool => $get('type_matiere') === 'SIMPLE'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sectionMatiere.libelle')
                    ->label('Section')
                    ->sortable(),
                Tables\Columns\TextColumn::make('code_matiere')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('libelle_court')
                    ->label('Libellé')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type_matiere')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'SIMPLE' => 'success',
                        'COMPOSITE' => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'SIMPLE' => 'Simple',
                        'COMPOSITE' => 'Composite',
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('coefficient_intrinseque')
                    ->label('Coeff.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('ordre_affichage')
                    ->label('Ordre')
                    ->sortable(),
            ])
            ->defaultSort('ordre_affichage')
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
            'index' => Pages\ListMatieres::route('/'),
            'create' => Pages\CreateMatiere::route('/create'),
            'edit' => Pages\EditMatiere::route('/{record}/edit'),
        ];
    }
}
