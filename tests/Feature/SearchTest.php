<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Support\GlobalSearch\GlobalSearch;
use Illuminate\Support\Facades\DB;

function taskCommentIdsInGlobalSearch(string $query): array
{
    return GlobalSearch::search($query)
        ->filter(fn ($result) => $result->getModel() === TaskComment::class)
        ->map(fn ($result) => $result->getId())
        ->values()
        ->all();
}

function searchingUserWhoSeesAllTasks(): User
{
    $user = User::factory()->create();
    grantPermission($user, 'search');
    grantPermission($user, 'tasks.view.other');

    return $user;
}

test('index is forbidden without search permission', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('search.index', ['query' => 'anything']));

    $response->assertForbidden();
});

test('index finds a matching company for a user with companies.view permission', function () {
    $user = User::factory()->create();
    grantPermission($user, 'search');
    grantPermission($user, 'companies.view');
    $company = Company::factory()->create(['name' => 'Findable Construction AG']);

    $response = $this->actingAs($user)->get(route('search.index', ['query' => 'Findable Construction']));

    $response->assertSuccessful();
    $response->assertViewIs('search.index');
    $response->assertSee($company->name);
});

test('index omits a matching company without companies.view permission', function () {
    $user = User::factory()->create();
    grantPermission($user, 'search');
    $company = Company::factory()->create(['name' => 'Findable Construction AG']);

    $response = $this->actingAs($user)->get(route('search.index', ['query' => 'Findable Construction']));

    $response->assertSuccessful();
    $response->assertDontSee($company->name);
});

test('global search does not return task comments for an unrelated query', function () {
    $this->actingAs(searchingUserWhoSeesAllTasks());
    TaskComment::factory()->count(3)->create(['comment' => 'Pumpe getauscht']);

    expect(taskCommentIdsInGlobalSearch('xyzunrelated'))->toBeEmpty();
});

test('global search finds a task comment by its text', function () {
    $this->actingAs(searchingUserWhoSeesAllTasks());
    $matchingComment = TaskComment::factory()->create(['comment' => 'Druckprobe Zisterne bestanden']);
    TaskComment::factory()->create(['comment' => 'Pumpe getauscht']);

    expect(taskCommentIdsInGlobalSearch('Zisterne'))->toBe([$matchingComment->id]);
});

test('global search finds a task comment by its task name', function () {
    $this->actingAs(searchingUserWhoSeesAllTasks());
    $task = Task::factory()->create(['name' => 'Regenwassertank sanieren']);
    $matchingComment = TaskComment::factory()->for($task)->create(['comment' => 'Erledigt']);

    expect(taskCommentIdsInGlobalSearch('Regenwassertank'))->toBe([$matchingComment->id]);
});

test('task comment global search query count does not grow with the number of comments', function () {
    $this->actingAs(searchingUserWhoSeesAllTasks());

    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        TaskComment::filterGlobalSearch('Zisterne');
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    TaskComment::factory()->create(['comment' => 'Zisterne 1']);
    $countQueries(); // warm up the permission cache
    $queriesForOneComment = $countQueries();

    TaskComment::factory()->count(5)->create(['comment' => 'Zisterne n']);
    $queriesForSixComments = $countQueries();

    expect($queriesForSixComments)->toBe($queriesForOneComment);
});

test('global search only returns task comments on tasks the user may view', function () {
    $user = User::factory()->create();
    grantPermission($user, 'search');
    grantPermission($user, 'tasks.view.responsible');
    $this->actingAs($user);

    $ownTask = Task::factory()->create(['employee_id' => $user->employee_id]);
    $visibleComment = TaskComment::factory()->for($ownTask)->create(['comment' => 'Zisterne eigene Aufgabe']);
    TaskComment::factory()->create(['comment' => 'Zisterne fremde Aufgabe']);
    TaskComment::factory()->for(Task::factory()->create(['private' => true]))->create(['comment' => 'Zisterne private Aufgabe']);

    expect(taskCommentIdsInGlobalSearch('Zisterne'))->toBe([$visibleComment->id]);
});

test('global search hides task comments on other people\'s private tasks', function () {
    $this->actingAs(searchingUserWhoSeesAllTasks());

    $publicComment = TaskComment::factory()->create(['comment' => 'Zisterne öffentlich']);
    TaskComment::factory()->for(Task::factory()->create(['private' => true]))->create(['comment' => 'Zisterne privat']);

    expect(taskCommentIdsInGlobalSearch('Zisterne'))->toBe([$publicComment->id]);
});
