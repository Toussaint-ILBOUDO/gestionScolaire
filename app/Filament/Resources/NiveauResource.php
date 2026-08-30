<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Traits\ScopedByEcole;
use App\Filament\Resources\NiveauResource\Pages;
use App\Models\Niveau;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class NiveauResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = Niveau::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string | \UnitEnum | null $navigationGroup = 'Référentiels';

    protected static ?string $modelLabel = 'Niveau';

    protected static ?string $modelLabelPlural = 'Niveaux';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Niveau scolaire')
                ->schema([
                    Forms\Components\TextInput::make('libelle')
                        ->label('Libellé')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('6ème'),
                    Forms\Components\Select::make('cycle')
                        ->label('Cycle')
                        ->options([
                            'COLLEGE' => 'Collège',
                            'LYCEE' => 'Lycée',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('ordre_niveau')
                        ->label('Ordre')
                        ->required()
                        ->numeric()
                        ->minValue(1),
                ])->columns(3),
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
                Tables\Columns\TextColumn::make('cycle')
                    ->label('Cycle')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'COLLEGE' => 'success',
                        'LYCEE' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'COLLEGE' => 'Collège',
                        'LYCEE' => 'Lycée',
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('ordre_niveau')
                    ->label('Ordre')
                    ->sortable(),
                Tables\Columns\TextColumn::make('classes_count')
                    ->counts('classes')
                    ->label('Classes')
                    ->sortable(),
            ])
            ->defaultSort('ordre_niveau')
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
            'index' => Pages\ListNiveaux::route('/'),
            'create' => Pages\CreateNiveau::route('/create'),
            'edit' => Pages\EditNiveau::route('/{record}/edit'),
        ];
    }
}
