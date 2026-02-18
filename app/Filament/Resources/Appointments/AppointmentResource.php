<?php

namespace App\Filament\Resources\Appointments;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\Pages\ManageAppointments;
use App\Models\Appointment;
use App\Models\Patient;
use App\Utils\Helper;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Unique;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(3)
                    ->schema([
                        DatePicker::make('date')
                            ->required()
                            ->minDate($current_date = date('Y-m-d 00:00:00'))
                            ->default($current_date)
                            ->live(),
                        Select::make('time')
                            ->options(
                                fn (
                                    Get $get, 
                                    ?Appointment $record
                                ): array => self::getAvaibleTimes(
                                    $get('date'), 
                                    $record
                                )
                            )
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: 
                                    fn (
                                        ?string $state, 
                                        Unique $rule, 
                                        Get $get
                                    ) => $rule
                                        ->where('date', $get('date'))
                                        ->where('time', $state)
                                        ->whereNotIn('status', [
                                            AppointmentStatus::RESCHEDULED->value,
                                            AppointmentStatus::CANCELED->value
                                        ])
                            )
                            ->required(),
                        Select::make('status')
                            ->options(AppointmentStatus::class)
                            ->selectablePlaceholder(false)
                            ->visibleOn('edit')
                    ]),
                Select::make('patient_id')
                    ->relationship(
                        'patient', 
                        'full_name', 
                        fn (Builder $query) => 
                            $query->orderBy('first_name')
                                ->orderBy('last_name')    
                    )
                    ->getOptionLabelFromRecordUsing(fn (Patient $patient): string => 
                        Helper::formatEachSentenceWordToUcFirst($patient->full_name)
                    )
                    ->searchable([ 
                        'full_name', 
                        'document', 
                        'phone' 
                    ])
                    ->preload()
                    ->required(),
                Textarea::make('observations')
                    ->nullable()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('time'),
                TextColumn::make('patient.full_name')
                    ->formatStateUsing(fn (string $state): string => 
                        Helper::formatEachSentenceWordToUcFirst($state)
                    )
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        AppointmentStatus::RESCHEDULED->value  => 'primary',
                        AppointmentStatus::PENDING->value      => 'warning',
                        AppointmentStatus::FINISHED->value     => 'success',
                        AppointmentStatus::CANCELED->value     => 'danger'
                    })
                    ->icon(fn (string $state): Heroicon => match ($state) {
                        AppointmentStatus::RESCHEDULED->value  => Heroicon::OutlinedClock,
                        AppointmentStatus::PENDING->value      => Heroicon::OutlinedClock,
                        AppointmentStatus::FINISHED->value     => Heroicon::OutlinedCheckCircle,
                        AppointmentStatus::CANCELED->value     => Heroicon::OutlinedXCircle
                    })
                    ->iconColor(fn (string $state): string => match ($state) {
                        AppointmentStatus::RESCHEDULED->value  => 'primary',
                        AppointmentStatus::PENDING->value      => 'warning',
                        AppointmentStatus::FINISHED->value     => 'success',
                        AppointmentStatus::CANCELED->value     => 'danger'
                    })
                    ->formatStateUsing(fn (string $state): string => 
                        AppointmentStatus::from($state)->getLabel()
                    )
            ])
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('date_from')
                            ->default($now = now()),
                        DatePicker::make('date_to')
                            ->default($now)
                    ])
                    ->query(fn (Builder $query, array $data): Builder => 
                        $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder =>
                                    $query->whereDate('date', '>=', $date)
                            )
                            ->when(
                                $data['date_to'],
                                fn (Builder $query, $date): Builder =>
                                    $query->whereDate('date', '<=', $date)
                            )

                    )
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        $now = now()->format('Y-m-d');

                        if (
                            empty($data['date_from'])
                            && empty($data['date_to'])
                        ) return $indicators;
                        
                        if ($data['date_from'] === $data['date_to']) {

                            $indicator_label = 'Date: ' . $data['date_from'];

                            if ($now === $data['date_from']) {
                                $indicator_label = 'Today';
                            }

                            $indicators[] = Indicator::make($indicator_label)
                                ->removeField('date_from')
                                ->removeField('date_to');

                            return $indicators;
                        }

                        if ($data['date_from'] ?? null) {
                            $indicators[] = Indicator::make('From: ' . $data['date_from'])
                                ->removeField('date_from');
                        }

                        if ($data['date_to'] ?? null) {
                            $indicators[] = Indicator::make('Until: ' . $data['date_to'])
                                ->removeField('date_to');
                        }

                        return $indicators;
                    }),
                SelectFilter::make('status')
                    ->multiple()
                    ->options(AppointmentStatus::class)
                    ->default([
                        AppointmentStatus::PENDING->value,
                        AppointmentStatus::FINISHED->value
                    ])
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hiddenLabel(true),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(fn (Builder $query): Builder => 
                $query
                    ->orderBy('date')
                    ->orderBy('time')
            );
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Patient'   => Helper::formatEachSentenceWordToUcFirst($record->patient->full_name)
        ];
    }

    public static function getGlobalSearchResultTitle(Model $record): string|Htmlable
    {
        return Carbon::createFromFormat('Y-m-d', $record->date)
            ->toFormattedDateString() . ' ' . $record->time . ' - ' . ucfirst($record->status);
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return self::getUrl('index', [ 
            'search' => $record->patient->full_name, 
            'filters' => [
                'date' => [ 
                    'date_from' => $record->date, 
                    'date_to'   => $record->date 
                ] 
            ] 
        ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [ 'patient.full_name', 'patient.document' ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAppointments::route('/'),
        ];
    }

    protected static function getAvaibleTimes(
        string $date_reference,
        ?Appointment $appointment
    ): array {
        $times = [
            '08:00',
            '09:00',
            '10:00',
            '11:00',
            '13:00',
            '14:00',
            '15:00',
            '16:00',
        ];
        $avaible_times = [];
        $appointments_time = Appointment::whereDate('date', $date_reference)
            ->whereKeyNot($appointment->id ?? null)
            ->whereNotIn('status', [
                AppointmentStatus::CANCELED->value,
                AppointmentStatus::RESCHEDULED->value
            ])
            ->get('time')
            ->collect()
            ->toArray();

        $unavaible_times = array_map(
            fn ($time) => $time['time'], 
            $appointments_time
        );

        foreach ($times as $time) {
            if ( in_array($time, $unavaible_times) ) continue;

            $avaible_times[$time] = $time;
        }

        return $avaible_times;
    }
}
