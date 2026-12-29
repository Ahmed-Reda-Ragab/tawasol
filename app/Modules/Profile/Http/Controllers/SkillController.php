<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Modules\Profile\Actions\DeleteProfileItem;
use App\Modules\Profile\Actions\SaveSkill;
use App\Modules\Profile\Enums\ProfileCollection;
use App\Modules\Profile\Http\Requests\SaveSkillRequest;
use App\Modules\Profile\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The owner's skills: list, add, edit and delete.
 */
class SkillController extends ProfileItemController
{
    public function index(): View
    {
        return $this->listPage(ProfileCollection::Skills);
    }

    public function create(): View
    {
        Gate::authorize('create', Skill::class);

        return $this->formPage(ProfileCollection::Skills, new Skill);
    }

    public function store(SaveSkillRequest $request, SaveSkill $save): RedirectResponse
    {
        Gate::authorize('create', Skill::class);

        $save->handle(new Skill, $request->validated());

        return $this->backToList(ProfileCollection::Skills, 'created');
    }

    public function edit(Skill $skill): View
    {
        Gate::authorize('update', $skill);

        return $this->formPage(ProfileCollection::Skills, $skill);
    }

    public function update(SaveSkillRequest $request, Skill $skill, SaveSkill $save): RedirectResponse
    {
        Gate::authorize('update', $skill);

        $save->handle($skill, $request->validated());

        return $this->backToList(ProfileCollection::Skills, 'updated');
    }

    public function destroy(Skill $skill, DeleteProfileItem $delete): RedirectResponse
    {
        Gate::authorize('delete', $skill);

        $delete->handle($skill);

        return $this->backToList(ProfileCollection::Skills, 'deleted');
    }
}
