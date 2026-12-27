<?php

namespace Tests\Browser;

use App\Models\Logbook;
use App\Models\Project;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WageService;

// Regression: rows that aren't saved yet all have the id null and were removed
// from the grid by id, so saving with one removed new row dropped every other
// new row too. One the server rejected was lost behind a success message.
function pickFormOption($page, string $label, string $option)
{
    return $page
        ->click(".q-card__body > div:has(> label:text-is(\"{$label}\")) > .v-select .vs__search")
        ->click(".vs__dropdown-option:has-text(\"{$option}\")");
}

test('a rejected new trip stays in the logbook when another new trip was removed', function () {
    $user = User::factory()->create();
    grantPermission($user, 'logbook.view.own');
    grantPermission($user, 'logbook.create');
    Logbook::factory()->create([
        'vehicle_id' => Vehicle::factory()->create(['registration_identifier' => 'W-12345X'])->id,
        'origin' => 'Wien',
        'destination' => 'Graz',
    ]);

    $this->actingAs($user);

    $page = visit(route('logbook.index'))->on()->desktop()->assertSee('Fahrt eintragen');
    pickFormOption($page, 'Fahrzeug', 'W-12345X');

    // The driven kilometres don't match start and end, which only the server checks.
    foreach ([[1000, 1050], [2000, 2050]] as [$start, $end]) {
        pickFormOption($page, 'Start', 'Wien');
        pickFormOption($page, 'Ziel', 'Graz');
        $page->fill('#start_kilometres', (string) $start)
            ->fill('#end_kilometres', (string) $end)
            ->fill('#driven_kilometres', '7')
            ->click('#addlogbook');
    }

    $page->assertCount('.q-dtable__row', 2)
        ->click('.q-dtable__row >> nth=1 >> .btn-outline-danger')
        ->click('button:has-text("Änderungen speichern"):visible')
        ->assertSee('Beim Speichern der Änderungen traten Probleme auf.')
        ->assertCount('.q-dtable__row', 1);
});

test('a rejected new accounting row stays in the grid when another new row was removed', function () {
    $user = User::factory()->create();
    grantPermission($user, 'accounting.view.own');
    grantPermission($user, 'accounting.create');
    Project::factory()->create(['name' => 'Testprojekt']);
    $service = WageService::factory()->create(['name' => 'Testleistung', 'unit' => 'Stk']);

    $this->actingAs($user);

    $page = visit(route('accounting.index'))->on()->desktop()->assertVisible('#addaccounting');

    foreach ([1, 2] as $amount) {
        pickFormOption($page, 'Projekt', 'Testprojekt');
        pickFormOption($page, 'Leistung', 'Testleistung');
        $page->fill('#amount', (string) $amount)->click('#addaccounting');
    }

    $page->assertCount('.q-dtable__row', 2);

    // The service disappears in the meantime, so the server rejects the row.
    $service->delete();

    $page->click('.q-dtable__row >> nth=1 >> .btn-outline-danger')
        ->click('button:has-text("Änderungen speichern"):visible')
        ->assertSee('Beim Speichern der Änderungen traten Probleme auf.')
        ->assertCount('.q-dtable__row', 1);
});
