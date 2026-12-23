<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Pengguna';
    protected static ?string $modelLabel = 'Pengguna';
    protected static ?string $pluralModelLabel = 'Data Pengguna';
    protected static ?string $navigationGroup = 'Manajemen Akses';
    protected static ?int $navigationSort = 1;

    /**
     * Daftar nama role yang boleh ditetapkan oleh user yang sedang login.
     *
     * @return array<int, string>
     */
    public static function allowedRoleNamesFor(?User $authUser): array
    {
        if (! $authUser || ! $authUser->is_active) {
            return [];
        }

        if ($authUser->hasRole('super_admin')) {
            return Role::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->pluck('name')
                ->all();
        }

        if ($authUser->hasRole('manager')) {
            return Role::query()
                ->where('guard_name', 'web')
                ->where('name', '!=', 'super_admin')
                ->orderBy('name')
                ->pluck('name')
                ->all();
        }

        if ($authUser->hasRole('admin')) {
            return ['ts', 'marketing', 'sales_counter', 'purchasing'];
        }

        return [];
    }

    /**
     * Guardrail Query:
     * - super_admin: melihat semua akun
     * - manager: tidak melihat super_admin
     * - admin: tidak melihat super_admin & manager
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['cabang', 'perusahaan', 'roles']);
        $user = auth()->user();

        if (! $user instanceof User || ! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        if ($user->hasRole('manager')) {
            return $query->whereDoesntHave('roles', function (Builder $q): void {
                $q->where('name', 'super_admin');
            });
        }

        if ($user->hasRole('admin')) {
            return $query->whereDoesntHave('roles', function (Builder $q): void {
                $q->whereIn('name', ['super_admin', 'manager']);
            });
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Akun')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('no_hp')
                            ->label('Nomor HP / WhatsApp')
                            ->tel()
                            ->maxLength(30),

                        Forms\Components\Select::make('role')
                            ->label('Peran (Role)')
                            ->required()
                            ->live()
                            ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                            ->options(function (): array {
                                $authUser = auth()->user();
                                $names = static::allowedRoleNamesFor($authUser instanceof User ? $authUser : null);

                                return array_combine($names, $names) ?: [];
                            })
                            ->native(false)
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Forms\Components\Select $component, ?User $record): void {
                                if ($record) {
                                    $component->state($record->getRoleNames()->first());
                                }
                            }),

                        Forms\Components\Select::make('perusahaan_id')
                            ->label('Perusahaan (PT)')
                            ->relationship('perusahaan', 'nama', fn (Builder $query): Builder => $query->where('aktif', true))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => $get('role') === 'marketing')
                            ->nullable()
                            ->helperText('Wajib untuk Marketing (PT Pakita Jaya, PT Coca Jaya Agung, PT Denvio Jaya Abadi).'),

                        Forms\Components\Select::make('cabang_id')
                            ->label('Wilayah / Cabang')
                            ->relationship('cabang', 'nama', fn (Builder $query): Builder => $query->where('aktif', true))
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get): bool => $get('role') === 'ts')
                            ->nullable()
                            ->helperText('Wajib untuk TS (misalnya Kalimantan Barat atau Kalimantan Tengah).'),

                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->minLength(8)
                            ->helperText('Minimal 8 karakter. Kosongkan saat edit jika tidak ingin mengganti password.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Akun Aktif')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                            ->inline(false)
                            ->helperText('Matikan jika karyawan resign/mutasi. Token API akan otomatis dicabut.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'manager' => 'warning',
                        'admin' => 'info',
                        'ts' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('perusahaan.kode')
                    ->label('PT')
                    ->placeholder('Semua PT')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cabang.nama')
                    ->label('Wilayah / Cabang')
                    ->placeholder('Semua Wilayah')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),

                Tables\Columns\TextColumn::make('terakhir_login_pada')
                    ->label('Terakhir Login')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('perusahaan_id')
                    ->label('Perusahaan (PT)')
                    ->relationship('perusahaan', 'nama'),

                Tables\Filters\SelectFilter::make('cabang_id')
                    ->label('Wilayah / Cabang')
                    ->relationship('cabang', 'nama'),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Akun')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('nonaktifkan')
                    ->label('Nonaktifkan')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (User $record): bool {
                        $authUser = auth()->user();

                        return $record->is_active
                            && $record->id !== auth()->id()
                            && ($authUser?->can('update', $record) ?? false);
                    })
                    ->action(function (User $record): void {
                        $record->update(['is_active' => false]);
                        $record->tokens()->delete();

                        Notification::make()
                            ->title('Akun dinonaktifkan')
                            ->body('Status aktif dimatikan dan seluruh token Sanctum telah dicabut.')
                            ->warning()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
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
