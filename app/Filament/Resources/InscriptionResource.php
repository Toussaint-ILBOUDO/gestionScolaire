<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InscriptionResource\Pages;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Services\EcoleContext;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class InscriptionResource extends Resource
{
    protected static ?string $model = Inscription::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string | \UnitEnum | null $navigationGroup = 'Académique';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Inscription';

    protected static ?string $modelLabelPlural = 'Inscriptions';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Inscription')
                ->schema([
                    Forms\Components\Select::make('eleve_id')
                        ->label('Élève')
                        ->options(fn () => Eleve::get()->mapWithKeys(fn ($eleve) => [
                            $eleve->id => $eleve->nom . ' ' . $eleve->prenom,
                        ]))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->disabled(fn (?Inscription $record) => $record !== null),
                    Forms\Components\Select::make('classe_id')
                        ->label('Classe')
                        ->options(fn () => Classe::where('ecole_id', EcoleContext::get())
                            ->get()
                            ->pluck('nom_classe', 'id'))
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\DatePicker::make('date_inscription')
                        ->label('Date d\'inscription')
                        ->default(now())
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    Forms\Components\Select::make('statut_inscription')
                        ->label('Statut')
                        ->options([
                            'ACTIF' => 'Actif',
                            'ABANDON' => 'Abandon',
                            'EXCLU' => 'Exclu',
                            'TRANSFERE' => 'Transféré',
                        ])
                        ->default('ACTIF')
                        ->required(),
                    Forms\Components\TextInput::make('numero_matricule_local')
                        ->label('Matricule local')
                        ->readOnly()
                        ->dehydrated()
                        ->hint('Généré automatiquement à la création'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('numero_matricule_local')
                    ->label('Matricule')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('eleve.nom')
                    ->label('Nom élève')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('eleve.prenom')
                    ->label('Prénom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('classe.nom_classe')
                    ->label('Classe')
                    ->sortable(),
                Tables\Columns\TextColumn::make('anneeScolaire.libelle')
                    ->label('Année scolaire')
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_inscription')
                    ->label('Date inscription')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('statut_inscription')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIF' => 'success',
                        'ABANDON' => 'warning',
                        'EXCLU' => 'danger',
                        'TRANSFERE' => 'info',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('statut_inscription')
                    ->label('Statut')
                    ->options([
                        'ACTIF' => 'Actif',
                        'ABANDON' => 'Abandon',
                        'EXCLU' => 'Exclu',
                        'TRANSFERE' => 'Transféré',
                    ]),
                Tables\Filters\SelectFilter::make('classe')
                    ->label('Classe')
                    ->options(fn () => Classe::where('ecole_id', EcoleContext::get())
                        ->get()
                        ->pluck('nom_classe', 'id')),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['eleve', 'classe', 'anneeScolaire']));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInscriptions::route('/'),
            'create' => Pages\CreateInscription::route('/create'),
            'edit' => Pages\EditInscription::route('/{record}/edit'),
        ];
    }
}
