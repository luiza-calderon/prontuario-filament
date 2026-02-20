<?php

namespace App\Filament\Resources\Appointments\Widgets;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Utils\Helper;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayAppointments extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Appointment::query()
                ->where('date', date('Y-m-d'))
                ->whereIn('status', [
                    AppointmentStatus::FINISHED->value,
                    AppointmentStatus::PENDING->value
                ])
                ->orderBy('time')
            )
            ->columns([
                TextColumn::make('date'),
                TextColumn::make('time'),
                TextColumn::make('patient.full_name')
                    ->formatStateUsing(fn (string $state): string => 
                        Helper::formatEachSentenceWordToUcFirst($state)
                    ),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => 
                        self::getIconColor($state)
                    )
                    ->icon(fn (string $state): Heroicon => match ($state) {
                        AppointmentStatus::RESCHEDULED->value  => Heroicon::OutlinedClock,
                        AppointmentStatus::PENDING->value      => Heroicon::OutlinedClock,
                        AppointmentStatus::FINISHED->value     => Heroicon::OutlinedCheckCircle,
                        AppointmentStatus::CANCELED->value     => Heroicon::OutlinedXCircle
                    })
                    ->iconColor(fn (string $state): string => 
                        self::getIconColor($state)
                    )
                    ->formatStateUsing(fn (string $state): string => 
                        AppointmentStatus::from($state)->getLabel()
                    )
            ])
            ->headerActions([
                Action::make('Go to appointments')
                    ->link()
                    ->url(route('filament.admin.resources.appointments.index'))
                    ->icon(Heroicon::ArrowUpRight)
                    ->iconPosition(IconPosition::After)
            ]);
    }

    private static function getIconColor(string $status): string
    {
        return match ($status) {
            AppointmentStatus::RESCHEDULED->value  => 'primary',
            AppointmentStatus::PENDING->value      => 'warning',
            AppointmentStatus::FINISHED->value     => 'success',
            AppointmentStatus::CANCELED->value     => 'danger'
        };
    }
}
