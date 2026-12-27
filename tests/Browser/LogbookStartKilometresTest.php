<?php

namespace Tests\Browser;

use App\Models\Logbook;
use App\Models\User;
use App\Models\Vehicle;

function visitLogbookWithVehicleAt(int $kilometres)
{
    $user = User::factory()->create();
    grantPermission($user, 'logbook.view.own');
    grantPermission($user, 'logbook.create');

    $vehicle = Vehicle::factory()->create(['registration_identifier' => 'W-12345X']);
    // Somebody else's trip, so it only counts towards the vehicle's booked
    // kilometres and doesn't show up as a row of its own.
    Logbook::factory()->create([
        'vehicle_id' => $vehicle->id,
        'start_kilometres' => $kilometres - 100,
        'end_kilometres' => $kilometres,
        'driven_kilometres' => 100,
        'origin' => 'Wien',
        'destination' => 'Graz',
        'driven_on' => now()->toDateString(),
    ]);

    test()->actingAs($user);

    // The assertion is needed: until the first action, visit() returns a pending
    // page that is loaded anew by every separate statement using it.
    return visit(route('logbook.index'))->on()->desktop()->assertSee('Fahrt eintragen');
}

function pickLogbookOption($page, string $label, string $option)
{
    return $page
        ->click(".q-card__body > div:has(> label:text-is(\"{$label}\")) > .v-select .vs__search")
        ->click(".vs__dropdown-option:has-text(\"{$option}\")");
}

function addLogbookTrip($page, int $endKilometres)
{
    pickLogbookOption($page, 'Start', 'Wien');
    pickLogbookOption($page, 'Ziel', 'Graz');

    return $page
        ->fill('#end_kilometres', (string) $endKilometres)
        ->click('#driven_kilometres')
        ->click('#addlogbook');
}

test('removing a new trip resets the prefilled start kilometres, restoring it brings them back', function () {
    $page = visitLogbookWithVehicleAt(1000);

    pickLogbookOption($page, 'Fahrzeug', 'W-12345X');
    $page->assertValue('#start_kilometres', '1000');

    addLogbookTrip($page, 1050)
        ->assertValue('#start_kilometres', '1050')
        ->click('.q-dtable__row .btn-outline-danger')
        ->assertValue('#start_kilometres', '1000')
        ->click('.q-dtable__row .btn-outline-success')
        ->assertValue('#start_kilometres', '1050');
});

test('removing a new trip keeps start kilometres that were entered by hand', function () {
    $page = visitLogbookWithVehicleAt(1000);

    pickLogbookOption($page, 'Fahrzeug', 'W-12345X');

    addLogbookTrip($page, 1050)
        ->fill('#start_kilometres', '1200')
        ->click('.q-dtable__row .btn-outline-danger')
        ->assertValue('#start_kilometres', '1200');
});

test('deleting an already saved trip resets the prefilled start kilometres, before and after saving', function () {
    $user = User::factory()->create();
    grantPermission($user, 'logbook.view.own');
    grantPermission($user, 'logbook.create');
    grantPermission($user, 'logbook.delete.own');

    $vehicle = Vehicle::factory()->create(['registration_identifier' => 'W-12345X']);
    $trip = Logbook::factory()->create([
        'employee_id' => $user->employee_id,
        'vehicle_id' => $vehicle->id,
        'start_kilometres' => 950,
        'end_kilometres' => 1000,
        'driven_kilometres' => 50,
        'driven_on' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $page = visit(route('logbook.index'))->on()->desktop()->assertVisible('.q-dtable__row');

    pickLogbookOption($page, 'Fahrzeug', 'W-12345X');

    $page->assertValue('#start_kilometres', '1000')
        ->click('.q-dtable__row .btn-outline-danger')
        ->assertValue('#start_kilometres', '950')
        ->click('button:has-text("Änderungen speichern"):visible')
        ->assertSee('Die Änderungen wurden erfolgreich gespeichert.')
        ->assertMissing('.q-dtable__row')
        ->assertValue('#start_kilometres', '950')
        // picking the vehicle again prefills from scratch
        ->fill('#start_kilometres', '');

    pickLogbookOption($page, 'Fahrzeug', 'W-12345X');

    $page->assertValue('#start_kilometres', '950');

    expect(Logbook::find($trip->id))->toBeNull();
});
