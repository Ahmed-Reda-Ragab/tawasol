<?php

declare(strict_types=1);

use App\Exceptions\Tenancy\MissingWorkspaceContext;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

dataset('crm models', [
    'form submissions' => FormSubmission::class,
    'contacts' => Contact::class,
    'leads' => Lead::class,
    'activities' => CrmActivity::class,
]);

it('refuses to read CRM records when no workspace is current', function (string $model): void {
    $model::query()->get();
})->with('crm models')->throws(MissingWorkspaceContext::class);

it('only returns the current workspace\'s CRM records', function (string $model): void {
    /** @var class-string<Model> $model */
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Model => $model::factory()->create());
    enterWorkspace();
    $own = $model::factory()->create();

    expect($model::query()->pluck('id')->all())->toBe([$own->id]);
})->with('crm models');

it('lets members open their workspace\'s leads and hides other workspaces\' leads as not found', function (): void {
    $other = Workspace::factory()->create();
    $theirs = app(CurrentWorkspace::class)->runAs($other->toContext(), fn (): Lead => Lead::factory()->create());
    $workspace = enterWorkspace();
    $own = Lead::factory()->create();
    $gate = Gate::forUser($workspace->owner);

    expect($gate->allows('viewAny', Lead::class))->toBeTrue()
        ->and($gate->allows('view', $own))->toBeTrue()
        ->and($gate->allows('update', $own))->toBeTrue()
        ->and($gate->inspect('view', $theirs)->status())->toBe(404)
        ->and($gate->inspect('update', $theirs)->status())->toBe(404);
});

it('lists leads only inside a workspace', function (): void {
    $workspace = Workspace::factory()->create();

    expect(Gate::forUser($workspace->owner)->inspect('viewAny', Lead::class)->status())->toBe(404);
});
