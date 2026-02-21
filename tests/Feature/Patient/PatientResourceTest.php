<?php

use App\Filament\Resources\Patients\Pages\ManagePatients;
use App\Models\Patient;
use App\Models\User;
use App\Utils\Helper;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Livewire\livewire;

/** @disregard */
beforeEach(fn () => actingAs(User::factory()->create()));

$managePatients = fn () => livewire(ManagePatients::class);
$createTenPatients = fn () => 
    Patient::factory()
        ->count(10)
        ->create();

it('can load the page', function () use ($managePatients) {
    $managePatients()
        ->assertOk();
});

it('can load the table data', function () use ($managePatients, $createTenPatients) {
    $patients = $createTenPatients();

    $managePatients()
        ->assertCanSeeTableRecords($patients);
});

it('has table columns', function ($column) use ($managePatients) {
    $managePatients()
        ->assertCanRenderTableColumn($column);
})->with(['full_name', 'document', 'phone', 'created_at']);

it('can search by columns', function ($column) use ($managePatients, $createTenPatients) {
    $patients = $createTenPatients();

    $search = $patients->first()[$column];

    $managePatients()
        ->searchTable($search)
        ->assertCanSeeTableRecords($patients->where($column, $search))
        ->assertCanNotSeeTableRecords($patients->where($column, '!=', $search));
})->with(['full_name', 'document', 'phone']);

it('can sort by columns', function ($column) use ($managePatients) {
    Patient::factory()
        ->count(10)
        ->sequence(fn ($sequence) => [
            'created_at' => now()->addSeconds($sequence->index),
        ])
        ->create();

    $sortedPatientsAsc = Patient::query()
        ->orderBy($column)
        ->get();
    $sortedPatientsDesc = Patient::query()
        ->orderByDesc($column)
        ->get();

    $managePatients()
        ->sortTable($column)
        ->assertCanSeeTableRecords($sortedPatientsAsc, true)
        ->sortTable($column, 'desc')
        ->assertCanSeeTableRecords($sortedPatientsDesc, true);
})->with(['full_name', 'created_at']);

it('can render the create form', function () use ($managePatients) {
    $managePatients()
        ->assertActionExists('create')
        ->callAction('create')
        ->assertActionMounted('create');
});

it('can create', function () use ($managePatients) {
    $newPatient = [
        'first_name'    => 'john',
        'last_name'     => 'doe',
        'birth_date'    => '1990-10-11',
        'document'      => '12345678911',
        'phone'         => '5512123456789'
    ];

    $managePatients()
        ->callAction('create', $newPatient)
        ->assertHasNoFormErrors();
    
    assertDatabaseHas('patients', $newPatient);
});

it('can render the edit form', function () use ($managePatients, $createTenPatients) {
    $patient = $createTenPatients()->first();
    $action = TestAction::make(EditAction::class)->table($patient);

    $patient_diplay = [
        'first_name'    => Helper::formatEachSentenceWordToUcFirst($patient->first_name),
        'last_name'     => Helper::formatEachSentenceWordToUcFirst($patient->last_name),
        'birth_date'    => $patient->birth_date,
        'document'      => $patient->document,
        'phone'         => $patient->phone
    ];

    $managePatients()
        ->assertActionExists($action)
        ->mountAction($action)
        ->assertSchemaStateSet($patient_diplay)
        ->assertActionMounted($action);
});

it('can update the record', function () use ($managePatients, $createTenPatients) {
    $patient = $createTenPatients()->first();
    $action = TestAction::make(EditAction::class)->table($patient);

    $update_patient = [
        'first_name'    => 'peter',
        'last_name'     => 'bear',
        'birth_date'    => '1995-04-09',
        'document'      => '98765432100',
        'phone'         => '5532654778987'
    ];

    $managePatients()
        ->callAction($action, $update_patient)
        ->assertHasNoFormErrors();
    
    assertDatabaseHas('patients', $update_patient);
    assertDatabaseMissing('patients', $patient->toArray());
});

it('can render the delete action', function () use ($managePatients, $createTenPatients) {
    $patient = $createTenPatients()->first();
    $action = TestAction::make(DeleteAction::class)->table($patient);

    $managePatients()
        ->assertActionExists($action)
        ->mountAction($action)
        ->assertActionMounted($action);
});

it('can delete an record', function () use ($managePatients, $createTenPatients) {
    $patient = $createTenPatients()->first();
    $action = TestAction::make(DeleteAction::class)->table($patient);

    $managePatients()
        ->callAction($action)
        ->assertHasNoErrors();

    assertDatabaseMissing('patients', $patient->toArray());
});