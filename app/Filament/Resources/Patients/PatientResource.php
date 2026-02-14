<?php

namespace App\Filament\Resources\Patients;

use App\Filament\Resources\Patients\Pages\ManagePatients;
use App\Models\Patient;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;

class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_name')
                    ->required()
                    ->maxLength(50)
                    ->placeholder('John')
                    ->trim()
                    ->formatStateUsing(fn (?string $state): ?string => 
                        empty($state) 
                            ? $state 
                            : self::formatFullNameToUcfirst($state)
                    ),
                TextInput::make('last_name')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('Doe')
                    ->trim()
                    ->formatStateUsing(fn (?string $state): ?string => 
                        empty($state) 
                            ? $state 
                            : self::formatFullNameToUcfirst($state)
                    ),
                TextInput::make('document')
                    ->required()
                    ->minLength(11)
                    ->maxLength(19)
                    ->unique()
                    ->mask(RawJs::make(<<<'JS'
                        $input.length > 14 
                            ? '99.999.999/9999-99' 
                            : '999.999.999-99'
                    JS))
                    ->stripCharacters(['.', '-', '/'])
                    ->numeric()
                    ->placeholder('123.456.789-11 / 12.345.678/0001-123'),
                TextInput::make('phone')
                    ->required()
                    ->minLength(13)
                    ->maxLength(19)
                    ->mask('+99 (99) 99999-9999')
                    ->stripCharacters(['+', ' ', '(', ')', '-'])
                    ->numeric()
                    ->placeholder('+55 (12) 99123-4567')
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('full_name')
            ->columns([
                TextColumn::make('full_name')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => 
                        self::formatFullNameToUcfirst($state)
                    ),
                TextColumn::make('document')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => 
                        self::formatDocument($state)
                    ),
                TextColumn::make('phone')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => 
                        self::formatPhone($state)
                    ),
                TextColumn::make('created_at')
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => 
                        Carbon::createFromFormat('Y-m-d H:i:s', $state)->format('Y-m-d')
                    )
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePatients::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    protected static function formatFullNameToUcfirst(string $value): string
    {
        return implode(
            ' ', 
            array_map(
                fn (string $word): string => ucfirst($word), 
                explode(' ', $value)
            )
        );
    }

    protected static function formatDocument(string $value): string
    {
        $pattern = '/(\d{3})(\d{3})(\d{3})(\d{2})/';
        $format = '$1.$2.$3-$4';

        if (strlen($value) === 14) {
            $pattern = '/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/';
            $format = '$1.$2.$3/$4-$5';
        }

        return preg_replace($pattern, $format, $value);
    }

    protected static function formatPhone(string $value): string
    {
        return preg_replace(
            '/(\d{2})(\d{2})(\d{5})(\d{4})/', 
            '+$1 ($2) $3-$4', 
            $value
        );
    }
}
