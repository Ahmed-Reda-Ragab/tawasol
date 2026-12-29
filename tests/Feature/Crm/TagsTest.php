<?php

declare(strict_types=1);

use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Models\Taggable;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead from a contact named Sara.
 */
function tagsLead(): Lead
{
    return Lead::factory()->for(Contact::factory()->state(['name' => 'Sara Ahmed']))->create();
}

it('lists the tags with how many leads and contacts carry each', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP', 'color' => 'amber']);
    Tag::factory()->create(['name' => 'Referral']);
    $lead = tagsLead();
    $lead->tags()->attach($vip);
    $lead->contact->tags()->attach($vip);

    $this->get(route('tags.index'))
        ->assertOk()
        ->assertSeeInOrder(['Referral', __('crm.tags.usage', ['leads' => 0, 'contacts' => 0]), 'VIP', __('crm.tags.usage', ['leads' => 1, 'contacts' => 1])])
        ->assertSee('bg-amber-50', false);
});

it('explains tags while there are none', function (): void {
    $this->get(route('tags.index'))
        ->assertOk()
        ->assertSee(__('crm.tags.empty_title'));
});

it('creates a tag with a color', function (): void {
    $this->post(route('tags.store'), ['name' => '  Big   client ', 'color' => 'green'])
        ->assertRedirect(route('tags.index'))
        ->assertSessionHas('status', __('crm.tags.created', ['name' => 'Big client']));

    expect(Tag::query()->sole())
        ->name->toBe('Big client')
        ->color->toBe('green')
        ->workspace_id->toBe($this->workspace->id);
});

it('refuses a tag name the workspace already uses, whatever the case', function (): void {
    Tag::factory()->create(['name' => 'VIP']);

    $this->from(route('tags.index'))
        ->post(route('tags.store'), ['name' => 'vip '])
        ->assertRedirect(route('tags.index'))
        ->assertSessionHasErrors(['name' => __('crm.tags.name_taken')]);

    expect(Tag::query()->count())->toBe(1);
});

it('allows a name another workspace uses', function (): void {
    app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Tag => Tag::factory()->create(['name' => 'VIP']));

    $this->post(route('tags.store'), ['name' => 'VIP'])->assertSessionHasNoErrors();

    expect(Tag::query()->count())->toBe(1);
});

it('refuses an empty or too long name and an unknown color', function (array $input, string $field): void {
    $this->post(route('tags.store'), $input)->assertSessionHasErrors($field);

    expect(Tag::query()->exists())->toBeFalse();
})->with([
    'empty name' => [['name' => ' '], 'name'],
    'long name' => [['name' => str_repeat('a', 41)], 'name'],
    'unknown color' => [['name' => 'VIP', 'color' => 'pink'], 'color'],
]);

it('renames a tag, which stays on its records', function (): void {
    $tag = Tag::factory()->create(['name' => 'VIP']);
    $lead = tagsLead();
    $lead->tags()->attach($tag);

    $this->put(route('tags.update', $tag), ['name' => 'Key client', 'color' => 'red'])
        ->assertRedirect(route('tags.index'))
        ->assertSessionHas('status', __('crm.tags.updated', ['name' => 'Key client']));

    expect($tag->refresh())->name->toBe('Key client')->color->toBe('red')
        ->and($lead->tags()->pluck('name')->all())->toBe(['Key client']);
});

it('lets a tag keep its own name in another case, but not take another tag\'s', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    Tag::factory()->create(['name' => 'Referral']);

    $this->put(route('tags.update', $vip), ['name' => 'Vip'])->assertSessionHasNoErrors();
    expect($vip->refresh()->name)->toBe('Vip');

    $this->put(route('tags.update', $vip), ['name' => 'referral'])
        ->assertSessionHasErrorsIn('tag-'.$vip->id, ['name' => __('crm.tags.name_taken')]);
    expect($vip->refresh()->name)->toBe('Vip');
});

it('shows a rename error in that tag\'s form only', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    Tag::factory()->create(['name' => 'Referral']);
    $errors = ['tag-'.$vip->id => ['messages' => ['name' => [__('crm.tags.name_taken')]], 'format' => ':message']];

    $html = (string) $this->withSession(['errors' => $errors, '_old_input' => ['name' => 'Referral']])
        ->get(route('tags.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('#<details class="group ms-auto w-full sm:w-auto"\s+open\s*>#')
        ->and(substr_count($html, __('crm.tags.name_taken')))->toBe(1)
        ->and($html)->toContain('id="tag-'.$vip->id.'-name-error"');
});

it('deletes a tag and takes it off every lead and contact, which stay', function (): void {
    $tag = Tag::factory()->create(['name' => 'VIP']);
    $other = Tag::factory()->create(['name' => 'Referral']);
    $lead = tagsLead();
    $lead->tags()->attach([$tag->id, $other->id]);
    $lead->contact->tags()->attach($tag);

    $this->delete(route('tags.destroy', $tag))
        ->assertRedirect(route('tags.index'))
        ->assertSessionHas('status', __('crm.tags.deleted', ['name' => 'VIP']));

    expect(Tag::query()->whereKey($tag->id)->exists())->toBeFalse()
        ->and(Taggable::query()->where('tag_id', $tag->id)->exists())->toBeFalse()
        ->and($lead->tags()->pluck('name')->all())->toBe(['Referral'])
        ->and(Lead::query()->whereKey($lead->id)->exists())->toBeTrue()
        ->and(Contact::query()->whereKey($lead->contact_id)->exists())->toBeTrue();
});

it('sets the tags on a lead, adding a new one by name', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    $old = Tag::factory()->create(['name' => 'Cold']);
    $lead = tagsLead();
    $lead->tags()->attach($old);

    $this->put(route('leads.tags.update', $lead), ['tags' => [$vip->id], 'new_tag' => ' Spring  offer '])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.tags.saved'));

    expect($lead->tags()->pluck('name')->all())->toBe(['Spring offer', 'VIP'])
        ->and(Taggable::query()->pluck('workspace_id')->unique()->all())->toBe([$this->workspace->id])
        ->and(Taggable::query()->pluck('taggable_type')->unique()->all())->toBe(['lead']);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('Spring offer')
        ->assertSee('id="lead-tag-'.$vip->id.'"', false);
});

it('reuses the workspace\'s tag when the new name matches it in another case', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    $lead = tagsLead();

    $this->put(route('leads.tags.update', $lead), ['new_tag' => 'vip'])->assertSessionHasNoErrors();

    expect(Tag::query()->count())->toBe(1)
        ->and($lead->tags()->pluck('tags.id')->all())->toBe([$vip->id]);
});

it('takes every tag off when none is chosen', function (): void {
    $lead = tagsLead();
    $lead->tags()->attach(Tag::factory()->create());

    $this->put(route('leads.tags.update', $lead), [])->assertRedirect(route('leads.show', $lead));

    expect($lead->tags()->count())->toBe(0);
});

it('refuses another workspace\'s tag', function (): void {
    $lead = tagsLead();
    $foreign = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Tag => Tag::factory()->create());

    $this->putJson(route('leads.tags.update', $lead), ['tags' => [$foreign->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('tags.0');

    expect(Taggable::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('sets the tags on a contact, shown on every one of their leads', function (): void {
    $vip = Tag::factory()->create(['name' => 'VIP']);
    $lead = tagsLead();

    $this->put(route('contacts.tags.update', $lead->contact), ['tags' => [$vip->id]])
        ->assertRedirect(route('contacts.show', $lead->contact))
        ->assertSessionHas('status', __('crm.tags.saved'));

    expect($lead->contact->tags()->pluck('name')->all())->toBe(['VIP'])
        ->and(Taggable::query()->sole()->taggable_type)->toBe('contact');

    $this->get(route('leads.index'))->assertSee('VIP');
    $this->get(route('leads.show', $lead))->assertSee(__('crm.show.contact_tags'));
});

it('keeps tags inside their workspace', function (): void {
    workspaceIsolation(fn (): Tag => Tag::factory()->create(['name' => 'Isolated tag']))
        ->list(route('tags.index'), fn (Tag $tag): string => 'Isolated tag')
        ->update(fn (Tag $tag): string => route('tags.update', $tag), ['name' => 'Changed'])
        ->delete(fn (Tag $tag): string => route('tags.destroy', $tag))
        ->assert();
});

it('keeps a lead\'s tags inside its workspace', function (): void {
    workspaceIsolation(fn (): Lead => tagsLead())
        ->view(fn (Lead $lead): string => route('leads.show', $lead))
        ->update(fn (Lead $lead): string => route('leads.tags.update', $lead), ['tags' => []])
        ->assert();
});

it('keeps a contact\'s tags inside its workspace', function (): void {
    workspaceIsolation(fn (): Contact => tagsLead()->contact)
        ->view(fn (Contact $contact): string => route('contacts.show', $contact))
        ->update(fn (Contact $contact): string => route('contacts.tags.update', $contact), ['tags' => []])
        ->assert();
});

it('sends guests to the sign-in page', function (): void {
    auth()->logout();

    $this->get(route('tags.index'))->assertRedirect(route('login'));
});
