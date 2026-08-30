<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\SectionMatiereResource\Pages;
use App\Models\SectionMatiere;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class SectionMatiereResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = SectionMatiere::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-folder-open';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Section de matière';

    protected static ?string $modelLabelPlural = 'Sections de matières';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Section de matière')
                ->schema([
                    Forms\Components\TextInput::make('libelle')
                        ->label('Libellé')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('Sciences'),
                    Forms\Components\TextInput::make('ordre_affichage')
                        ->label('Ordre d\'affichage')
                        ->numeric()
                        ->minValue(1),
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
                Tables\Columns\TextColumn::make('ordre_affichage')
                    ->label('Ordre')
                    ->sortable(),
                Tables\Columns\TextColumn::make('matieres_count')
                    ->counts('matieres')
                    ->label('Matières')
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
            'index' => Pages\ListSectionMatieres::route('/'),
            'create' => Pages\CreateSectionMatiere::route('/create'),
            'edit' => Pages\EditSectionMatiere::route('/{record}/edit'),
        ];
    }
}
