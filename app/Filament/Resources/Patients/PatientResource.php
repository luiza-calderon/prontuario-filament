<?php

namespace App\Filament\Resources\Patients;

use App\Filament\Resources\Patients\Pages\ManagePatients;
use App\Models\Patient;
use App\Utils\Helper;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;

class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make()
                    ->schema([
                    TextInput::make('first_name')
                        ->required()
                        ->maxLength(50)
                        ->trim()
                        ->formatStateUsing(fn (?string $state): ?string => 
                            empty($state) 
                                ? $state 
                                : Helper::formatEachSentenceWordToUcFirst($state)
                        ),
                    TextInput::make('last_name')
                        ->required()
                        ->maxLength(100)
                        ->trim()
                        ->formatStateUsing(fn (?string $state): ?string => 
                            empty($state) 
                                ? $state 
                                : Helper::formatEachSentenceWordToUcFirst($state)
                        )
                    ]),
                Grid::make(3)
                    ->schema([
                        DatePicker::make('birth_date')
                            ->required()
                            ->maxDate(date('Y-m-d 00:00:00')),
                        TextInput::make('document')
                            ->required()
                            ->minLength(11)
                            ->maxLength(19)
                            ->unique()
                            ->mask(RawJs::make(<<<'JS'
                                $input.length > 11 
                                    ? '99.999.999/9999-99' 
                                    : '999.999.999-99'
                            JS))
                            ->stripCharacters(['.', '-', '/'])
                            ->numeric(),
                        TextInput::make('phone')
                            ->required()
                            ->minLength(13)
                            ->maxLength(19)
                            ->mask('+99 (99) 99999-9999')
                            ->stripCharacters(['+', ' ', '(', ')', '-'])
                            ->numeric()
                    ]),
                Textarea::make('observations')
                    ->maxLength(255)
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
                        Helper::formatEachSentenceWordToUcFirst($state)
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
                DeleteAction::make()
                    ->hiddenLabel(true),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('full_name');
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Document' => self::formatDocument($record->document),
            'Phone' => self::formatPhone($record->phone),
        ];
    }

    public static function getGlobalSearchResultTitle(Model $record): string|Htmlable
    {
        return Helper::formatEachSentenceWordToUcFirst($record->full_name);
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return self::getUrl('index', [ 'search' => $record->document ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [ 'full_name', 'document', 'phone' ];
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
