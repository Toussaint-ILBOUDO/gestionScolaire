<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AbsenceResource\Pages;
use App\Filament\Resources\Traits\ScopedByEcole;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Inscription;
use App\Models\PeriodeScolaire;
use App\Services\EcoleContext;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class AbsenceResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = Absence::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-minus';

    protected static string | \UnitEnum | null $navigationGroup = 'Évaluations';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Absence';

    protected static ?string $modelLabelPlural = 'Absences';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Absence')
                ->schema([
                    Forms\Components\Select::make('annee_scolaire_id')
                        ->label('Année scolaire')
                        ->options(fn (): array => AnneeScolaire::where('ecole_id', EcoleContext::get())
                            ->get()
                            ->pluck('libelle', 'id')
                            ->all())
                        ->default(fn (): ?int => AnneeScolaire::where('ecole_id', EcoleContext::get())
                            ->where('est_active', true)
                            ->value('id'))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('periode_scolaire_id')
                        ->label('Période (trimestre)')
                        ->options(fn (Get $get): array => PeriodeScolaire::where('ecole_id', EcoleContext::get())
                            ->when($get('annee_scolaire_id'), fn ($q, $id) => $q->where('annee_scolaire_id', $id))
                            ->orderBy('numero_ordre')
                            ->get()
                            ->pluck('libelle', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('inscription_id')
                        ->label('Élève')
                        ->options(fn (Get $get): array => Inscription::where('ecole_id', EcoleContext::get())
                            ->when($get('annee_scolaire_id'), fn ($q, $id) => $q->where('annee_scolaire_id', $id))
                            ->where('statut_inscription', 'ACTIF')
                            ->with(['eleve', 'classe'])
                            ->get()
                            ->mapWithKeys(fn (Inscription $i): array => [
                                $i->id => sprintf('%s %s — %s [%s]', $i->eleve?->nom, $i->eleve?->prenom, $i->classe?->nom_classe, $i->numero_matricule_local),
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\DatePicker::make('date_absence')
                        ->label('Date de l\'absence')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    Forms\Components\TextInput::make('nombre_heures')
                        ->label('Nombre d\'heures')
                        ->numeric()
                        ->required()
                        ->minValue(0.01),
                    Forms\Components\Toggle::make('est_justifiee')
                        ->label('Absence justifiée')
                        ->default(false),
                    Forms\Components\Textarea::make('motif')
                        ->label('Motif')
                        ->rows(3)
                        ->nullable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('inscription.eleve.nom')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('inscription.eleve.prenom')
                    ->label('Prénom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('inscription.numero_matricule_local')
                    ->label('Matricule')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('inscription.classe.nom_classe')
                    ->label('Classe')
                    ->sortable(),
                Tables\Columns\TextColumn::make('periodeScolaire.libelle')
                    ->label('Période')
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_absence')
                    ->label('Date')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('nombre_heures')
                    ->label('Heures')
                    ->suffix(' h')
                    ->sortable(),
                Tables\Columns\IconColumn::make('est_justifiee')
                    ->label('Justifiée')
                    ->boolean(),
                Tables\Columns\TextColumn::make('motif')
                    ->label('Motif')
                    ->limit(40),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periode_scolaire_id')
                    ->label('Période')
                    ->options(fn () => PeriodeScolaire::where('ecole_id', EcoleContext::get())
                        ->orderBy('numero_ordre')
                        ->pluck('libelle', 'id')),
                Tables\Filters\SelectFilter::make('classe_id')
                    ->label('Classe')
                    ->relationship('inscription.classe', 'nom_classe'),
                Tables\Filters\TernaryFilter::make('est_justifiee')
                    ->label('Justifiée'),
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
            ->modifyQueryUsing(fn ($query) => $query->with(['inscription.eleve', 'inscription.classe']))
            ->defaultSort('date_absence', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAbsences::route('/'),
            'create' => Pages\CreateAbsence::route('/create'),
            'edit' => Pages\EditAbsence::route('/{record}/edit'),
        ];
    }

    public static function canAccess(): bool
    {
        return EcoleContext::get() !== null;
    }
}