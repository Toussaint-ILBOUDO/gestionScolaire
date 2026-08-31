<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EvaluationResource\Pages;
use App\Filament\Resources\Traits\ScopedByEcole;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Evaluation;
use App\Models\MatiereClasse;
use App\Models\PeriodeScolaire;
use App\Services\EcoleContext;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EvaluationResource extends Resource
{
    use ScopedByEcole;

    protected static ?string $model = Evaluation::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string | \UnitEnum | null $navigationGroup = 'Évaluations';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Évaluation';

    protected static ?string $modelLabelPlural = 'Évaluations';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Évaluation')
                ->description('Devoir 1, Devoir 2 ou Composition — rattachée à une classe, une période et une matière.')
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
                    Forms\Components\Select::make('classe_id')
                        ->label('Classe')
                        ->options(fn (Get $get): array => Classe::where('ecole_id', EcoleContext::get())
                            ->when($get('annee_scolaire_id'), fn ($q, $id) => $q->where('annee_scolaire_id', $id))
                            ->orderBy('nom_classe')
                            ->get()
                            ->pluck('nom_classe', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('matiere_classe_id', null)),
                    Forms\Components\Select::make('matiere_classe_id')
                        ->label('Matière')
                        ->options(fn (Get $get): array => MatiereClasse::where('ecole_id', EcoleContext::get())
                            ->when($get('annee_scolaire_id'), fn ($q, $id) => $q->where('annee_scolaire_id', $id))
                            ->when($get('classe_id'), fn ($q, $id) => $q->where('classe_id', $id))
                            ->with('matiere')
                            ->get()
                            ->mapWithKeys(fn (MatiereClasse $mc): array => [$mc->id => sprintf('%s (coef %s)', $mc->matiere?->libelle_court ?? $mc->matiere_id, $mc->coefficient)])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('type_evaluation')
                        ->label('Type')
                        ->options([
                            Evaluation::TYPE_DEVOIR_1 => 'Devoir 1',
                            Evaluation::TYPE_DEVOIR_2 => 'Devoir 2',
                            Evaluation::TYPE_COMPOSITION => 'Composition',
                        ])
                        ->required()
                        ->native(false),
                    Forms\Components\TextInput::make('titre')
                        ->label('Titre (optionnel)')
                        ->maxLength(255),
                    Forms\Components\TextInput::make('note_maximale')
                        ->label('Note maximale')
                        ->numeric()
                        ->default(20)
                        ->required()
                        ->minValue(1),
                    Forms\Components\DatePicker::make('date_evaluation')
                        ->label('Date de l\'évaluation')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    Forms\Components\Select::make('statut_evaluation')
                        ->label('Statut')
                        ->options([
                            Evaluation::STATUT_BROUILLON => 'Brouillon',
                            Evaluation::STATUT_OUVERTE => 'Ouverte',
                            Evaluation::STATUT_FERMEE => 'Fermée',
                        ])
                        ->default(Evaluation::STATUT_OUVERTE)
                        ->required()
                        ->native(false),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('periodeScolaire.libelle')
                    ->label('Période')
                    ->sortable(),
                Tables\Columns\TextColumn::make('classe.nom_classe')
                    ->label('Classe')
                    ->sortable(),
                Tables\Columns\TextColumn::make('matiereClasse.matiere.libelle_court')
                    ->label('Matière')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type_evaluation')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Evaluation::TYPE_DEVOIR_1 => 'Devoir 1',
                        Evaluation::TYPE_DEVOIR_2 => 'Devoir 2',
                        Evaluation::TYPE_COMPOSITION => 'Composition',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Evaluation::TYPE_DEVOIR_1 => 'info',
                        Evaluation::TYPE_DEVOIR_2 => 'info',
                        Evaluation::TYPE_COMPOSITION => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('titre')
                    ->label('Titre')
                    ->limit(30),
                Tables\Columns\TextColumn::make('date_evaluation')
                    ->label('Date')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('statut_evaluation')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Evaluation::STATUT_BROUILLON => 'gray',
                        Evaluation::STATUT_OUVERTE => 'success',
                        Evaluation::STATUT_FERMEE => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periode_scolaire_id')
                    ->label('Période')
                    ->options(fn () => PeriodeScolaire::where('ecole_id', EcoleContext::get())
                        ->orderBy('numero_ordre')
                        ->pluck('libelle', 'id')),
                Tables\Filters\SelectFilter::make('classe_id')
                    ->label('Classe')
                    ->options(fn () => Classe::where('ecole_id', EcoleContext::get())
                        ->orderBy('nom_classe')
                        ->pluck('nom_classe', 'id')),
            ])
            ->actions([
                Actions\Action::make('saisie')
                    ->label('Saisir les notes')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (Evaluation $record) => \App\Filament\Pages\SaisieNotes::getUrl([
                        'classe_id' => $record->classe_id,
                    ])),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date_evaluation', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvaluations::route('/'),
            'create' => Pages\CreateEvaluation::route('/create'),
            'edit' => Pages\EditEvaluation::route('/{record}/edit'),
        ];
    }

    /**
     * Réservé aux admins d'école (les super-admins gèrent uniquement écoles/utilisateurs).
     */
    public static function canAccess(): bool
    {
        return EcoleContext::get() !== null;
    }
}