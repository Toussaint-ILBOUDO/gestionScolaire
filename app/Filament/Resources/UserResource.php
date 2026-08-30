<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\EcoleContext;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static string | \UnitEnum | null $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'Utilisateur';

    protected static ?string $modelLabelPlural = 'Utilisateurs';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Informations personnelles')
                ->schema([
                    Forms\Components\TextInput::make('nom')
                        ->label('Nom')
                        ->required()
                        ->maxLength(100),
                    Forms\Components\TextInput::make('prenom')
                        ->label('Prénom')
                        ->required()
                        ->maxLength(100),
                    Forms\Components\TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(User::class, 'email', ignoreRecord: true),
                    Forms\Components\TextInput::make('password')
                        ->label('Mot de passe')
                        ->password()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrateStateUsing(fn (string $state): string => blank($state) ? '' : bcrypt($state))
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->maxLength(255),
                ])->columns(2),

            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\Select::make('role')
                        ->label('Rôle')
                        ->options([
                            User::ROLE_SUPER_ADMIN => 'Super Administrateur',
                            User::ROLE_ADMIN_ECOLE => "Administrateur d'école",
                        ])
                        ->required()
                        ->default(fn (?User $record): string => $record?->roleName() ?? User::ROLE_ADMIN_ECOLE),
                    Forms\Components\Select::make('ecole_id')
                        ->label('École')
                        ->relationship('ecole', 'nom_officiel')
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('Obligatoire pour le rôle admin-ecole. Laissez vide pour un super-admin.'),
                    Forms\Components\Toggle::make('statut')
                        ->label('Actif')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nom')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('prenom')
                    ->label('Prénom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ecole.nom_officiel')
                    ->label('École')
                    ->sortable()
                    ->placeholder('Super Admin'),
                Tables\Columns\TextColumn::make('role')
                    ->label('Rôle')
                    ->badge()
                    ->getStateUsing(fn (User $record): string => $record->roleName() ?? '—')
                    ->color(fn (?string $state): string => match ($state) {
                        User::ROLE_SUPER_ADMIN => 'primary',
                        User::ROLE_ADMIN_ECOLE => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        User::ROLE_SUPER_ADMIN => 'Super Admin',
                        User::ROLE_ADMIN_ECOLE => 'Admin école',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('statut')
                    ->label('Actif')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('statut')
                    ->label('Statut'),
            ])
            ->actions([
                Actions\EditAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Scoper les utilisateurs par école sauf pour les super-admins.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $ecoleId = EcoleContext::get();

        if ($ecoleId !== null) {
            $query->where('ecole_id', $ecoleId);
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
