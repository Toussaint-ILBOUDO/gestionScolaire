<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EleveResource\Pages;
use App\Filament\Resources\EleveResource\RelationManagers;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\AnneeScolaire;
use App\Services\EcoleContext;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class EleveResource extends Resource
{
    protected static ?string $model = Eleve::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static string | \UnitEnum | null $navigationGroup = 'Académique';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Élève';

    protected static ?string $modelLabelPlural = 'Élèves';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Identité')
                ->schema([
                    Forms\Components\TextInput::make('nom')
                        ->label('Nom')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('prenom')
                        ->label('Prénom')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Forms\Components\DatePicker::make('date_naissance')
                        ->label('Date de naissance')
                        ->required()
                        ->maxDate(now())
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    Forms\Components\TextInput::make('lieu_naissance')
                        ->label('Lieu de naissance')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Radio::make('sexe')
                        ->label('Sexe')
                        ->options([
                            'M' => 'Masculin',
                            'F' => 'Féminin',
                        ])
                        ->required()
                        ->inline(),
                    Forms\Components\TextInput::make('nationalite')
                        ->label('Nationalité')
                        ->default('Burkinabè')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Textarea::make('adresse_residence')
                        ->label('Adresse de résidence')
                        ->rows(3)
                        ->maxLength(500),
                ])->columns(2),

            \Filament\Schemas\Components\Section::make('Photo')
                ->schema([
                    Forms\Components\FileUpload::make('photo')
                        ->label('Photo de l\'élève')
                        ->image()
                        ->imageEditor()
                        ->maxSize(5120)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/svg+xml'])
                        ->directory('photos-eleves')
                        ->columnSpanFull(),
                ]),

            \Filament\Schemas\Components\Section::make('Inscription rapide')
                ->description('Inscrire cet élève dans une classe (optionnel)')
                ->schema([
                    Forms\Components\Select::make('classe_id')
                        ->label('Classe')
                        ->options(fn () => Classe::where('ecole_id', EcoleContext::get())
                            ->get()
                            ->pluck('nom_classe', 'id'))
                        ->searchable()
                        ->preload(),
                    Forms\Components\DatePicker::make('date_inscription')
                        ->label('Date d\'inscription')
                        ->default(now())
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                ])
                ->columns(2)
                ->visible(fn (string $operation): bool => $operation === 'create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->label('Photo')
                    ->disk('public')
                    ->circular()
                    ->size(40)
                    ->getStateUsing(fn (Eleve $record): ?string => $record->getFirstMediaUrl('photos_eleves') ?: null)
                    ->defaultImageUrl(fn (Eleve $record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->nom . ' ' . $record->prenom) . '&size=40'),
                Tables\Columns\TextColumn::make('nom')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('prenom')
                    ->label('Prénom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date_naissance')
                    ->label('Date naissance')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('inscription.classe.nom_classe')
                    ->label('Classe')
                    ->sortable(),
                Tables\Columns\TextColumn::make('inscription.numero_matricule_local')
                    ->label('Matricule')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sexe')
                    ->label('Sexe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'M' => 'info',
                        'F' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => $state === 'M' ? 'M' : 'F'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('classe')
                    ->label('Classe')
                    ->options(fn () => Classe::where('ecole_id', EcoleContext::get())
                        ->get()
                        ->pluck('nom_classe', 'id'))
                    ->query(function ($query, array $data): mixed {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('inscription', function ($q) use ($data) {
                            $q->where('classe_id', $data['value']);
                        });
                    }),
                Tables\Filters\SelectFilter::make('sexe')
                    ->label('Sexe')
                    ->options([
                        'M' => 'Masculin',
                        'F' => 'Féminin',
                    ]),
            ])
            ->actions([
                Actions\Action::make('importer_csv')
                    ->label('Importer CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->url(fn () => static::getUrl('import')),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['inscription.classe', 'media']));
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PersonnesAContacterRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEleves::route('/'),
            'create' => Pages\CreateEleve::route('/create'),
            'edit' => Pages\EditEleve::route('/{record}/edit'),
            'import' => Pages\ImportEleves::route('/import'),
        ];
    }
}
