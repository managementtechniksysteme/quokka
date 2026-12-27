<?php

namespace Tests\Feature;

use App\Models\AdditionsReport;
use App\Models\ConstructionReport;
use App\Models\FlowMeterInspectionReport;
use App\Models\InspectionReport;
use App\Models\Project;
use App\Models\ServiceReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

dataset('reports with a sent date', [
    'service report' => ['service-reports', ServiceReport::class],
    'additions report' => ['additions-reports', AdditionsReport::class],
    'construction report' => ['construction-reports', ConstructionReport::class],
    'inspection report' => ['inspection-reports', InspectionReport::class],
    'flow meter inspection report' => ['flow-meter-inspection-reports', FlowMeterInspectionReport::class],
]);

function sentReport(string $modelClass, User $user, Project $project, string $status = 'new')
{
    $factory = $modelClass::factory();

    if ($modelClass === ServiceReport::class) {
        $factory = $factory->withServices();
    }

    $report = $factory->create(['employee_id' => $user->employee_id, 'project_id' => $project->id, 'status' => $status, 'created_at' => '2018-02-02 10:00:00']);

    test()->travelTo('2019-03-14 10:00:00', fn () => $report->generateSignatureRequest());

    return $report;
}

function reportListUrls(string $slug, Project $project): array
{
    return [
        route("{$slug}.index", ['search' => '']),
        route('projects.show', ['project' => $project, 'tab' => str_replace('-', '_', $slug), 'search' => '']),
    ];
}

function reportViewer(string $slug): User
{
    $user = User::factory()->create();
    grantPermission($user, "{$slug}.view.own");
    grantPermission($user, 'projects.view');

    return $user;
}

test('report lists show when the signature request was sent instead of the creation date', function (string $slug, string $modelClass) {
    $user = reportViewer($slug);
    $project = Project::factory()->create();
    sentReport($modelClass, $user, $project);

    foreach (reportListUrls($slug, $project) as $url) {
        $this->actingAs($user)->get($url)->assertSuccessful()->assertSee('14.03.2019')->assertDontSee('02.02.2018');
    }
})->with('reports with a sent date');

test('report lists show the creation date when no signature is pending', function (string $slug, string $modelClass) {
    $user = reportViewer($slug);
    $project = Project::factory()->create();
    sentReport($modelClass, $user, $project, 'finished');

    foreach (reportListUrls($slug, $project) as $url) {
        $this->actingAs($user)->get($url)->assertSuccessful()->assertSee('02.02.2018')->assertDontSee('14.03.2019');
    }
})->with('reports with a sent date');

test('report lists load all signature requests with a single query', function (string $slug, string $modelClass) {
    $user = reportViewer($slug);
    $project = Project::factory()->create();
    sentReport($modelClass, $user, $project);
    sentReport($modelClass, $user, $project);

    foreach (reportListUrls($slug, $project) as $url) {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($user)->get($url)->assertSuccessful();

        expect(collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'signature_requests')))->toHaveCount(1);
    }
})->with('reports with a sent date');
