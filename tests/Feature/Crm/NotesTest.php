<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crm\Actions\AddNote;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\Lead;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['name' => 'Sara Owner'])->save();
    $this->actingAs($this->workspace->owner);
    app()->setLocale('en');
});

/**
 * A lead from a contact named Omar.
 */
function notesLead(): Lead
{
    return Lead::factory()->for(Contact::factory()->state(['name' => 'Omar Client']))->create();
}

it('writes a note on a lead, encrypted, with its author on the timeline', function (): void {
    $lead = notesLead();

    $this->post(route('leads.notes.store', $lead), ['body' => "  Called him back.\nWants a quote by Sunday.  "])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.notes.added'));

    $note = CrmNote::query()->sole();
    expect($note)
        ->body->toBe("Called him back.\nWants a quote by Sunday.")
        ->lead_id->toBe($lead->id)
        ->contact_id->toBe($lead->contact_id)
        ->author_id->toBe($this->workspace->owner->id)
        ->workspace_id->toBe($this->workspace->id);

    $stored = (string) DB::table('crm_notes')->where('id', $note->id)->value('body');
    expect($stored)->not->toContain('Called him back')
        ->and(Crypt::decryptString($stored))->toBe("Called him back.\nWants a quote by Sunday.");

    expect(CrmActivity::query()->where('type', ActivityType::NoteAdded)->sole())
        ->note_id->toBe($note->id)
        ->lead_id->toBe($lead->id)
        ->contact_id->toBe($lead->contact_id)
        ->actor_id->toBe($this->workspace->owner->id);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSeeInOrder([
            __('crm.activity.note_added', ['actor' => 'Sara Owner']),
            "Called him back.\nWants a quote by Sunday.",
            '<time datetime=',
        ], false)
        ->assertSee('data-note="'.$note->id.'"', false);

    $this->get(route('contacts.show', $lead->contact))
        ->assertOk()
        ->assertSee("Called him back.\nWants a quote by Sunday.");
});

it('writes a note on a contact alone, shown on the contact\'s page only', function (): void {
    $lead = notesLead();

    $this->post(route('contacts.notes.store', $lead->contact), ['body' => 'Prefers WhatsApp after 6 pm.'])
        ->assertRedirect(route('contacts.show', $lead->contact));

    expect(CrmNote::query()->sole())->lead_id->toBeNull()->contact_id->toBe($lead->contact_id);

    $this->get(route('contacts.show', $lead->contact))->assertOk()->assertSee('Prefers WhatsApp after 6 pm.');
    $this->get(route('leads.show', $lead))->assertOk()->assertDontSee('Prefers WhatsApp after 6 pm.');
});

it('refuses an empty or too long note', function (string $body): void {
    $lead = notesLead();

    $this->from(route('leads.show', $lead))
        ->post(route('leads.notes.store', $lead), ['body' => $body])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHasErrors('body');

    expect(CrmNote::query()->exists())->toBeFalse()
        ->and(CrmActivity::query()->where('type', ActivityType::NoteAdded)->exists())->toBeFalse();
})->with([
    'empty' => '   ',
    'too long' => str_repeat('a', CrmNote::BODY_MAX_LENGTH + 1),
]);

it('lets the author edit a note, which keeps its place and says it was edited', function (): void {
    $lead = notesLead();
    $this->post(route('leads.notes.store', $lead), ['body' => 'First draft']);
    $note = CrmNote::query()->sole();
    $occurredAt = CrmActivity::query()->where('note_id', $note->id)->sole()->occurred_at;

    $this->travel(5)->minutes();

    $this->from(route('leads.show', $lead))
        ->put(route('notes.update', $note), ['body' => 'Second draft'])
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.notes.updated'));

    expect($note->refresh()->body)->toBe('Second draft')
        ->and(CrmActivity::query()->where('note_id', $note->id)->sole()->occurred_at->equalTo($occurredAt))->toBeTrue();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('Second draft')
        ->assertDontSee('First draft')
        ->assertSee('· '.__('crm.notes.edited'));
});

it('keeps an edit\'s errors to that note', function (): void {
    $lead = notesLead();
    $note = CrmNote::factory()->forLead($lead)->create(['author_id' => $this->workspace->owner->id]);

    $this->from(route('leads.show', $lead))
        ->put(route('notes.update', $note), ['body' => ''])
        ->assertSessionHasErrorsIn('note-'.$note->id, 'body');

    expect($note->refresh()->body)->not->toBe('');
});

it('lets the author delete a note and its timeline entry', function (): void {
    $lead = notesLead();
    $this->post(route('leads.notes.store', $lead), ['body' => 'Delete me']);
    $note = CrmNote::query()->sole();

    $this->from(route('leads.show', $lead))
        ->delete(route('notes.destroy', $note))
        ->assertRedirect(route('leads.show', $lead))
        ->assertSessionHas('status', __('crm.notes.deleted'));

    expect(CrmNote::query()->exists())->toBeFalse()
        ->and(CrmActivity::query()->where('type', ActivityType::NoteAdded)->exists())->toBeFalse();

    $this->get(route('leads.show', $lead))->assertOk()->assertDontSee('Delete me');
});

it('forbids changing or deleting another member\'s note, and offers no controls for it', function (): void {
    $lead = notesLead();
    $colleague = User::factory()->create(['name' => 'Karim Colleague']);
    app(AddNote::class)->handle($lead, $colleague, 'Karim\'s note');
    $note = CrmNote::query()->sole();

    $this->put(route('notes.update', $note), ['body' => 'Hijacked'])->assertForbidden();
    $this->delete(route('notes.destroy', $note))->assertForbidden();

    expect($note->refresh()->body)->toBe('Karim\'s note');

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee(__('crm.activity.note_added', ['actor' => 'Karim Colleague']))
        ->assertSee('Karim&#039;s note', false)
        ->assertDontSee(route('notes.update', $note));
});

it('shows the controls on the author\'s own notes', function (): void {
    $lead = notesLead();
    $this->post(route('leads.notes.store', $lead), ['body' => 'Mine']);
    $note = CrmNote::query()->sole();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee('action="'.route('notes.update', $note).'"', false)
        ->assertSee('action="'.route('notes.destroy', $note).'"', false)
        ->assertSee('x-on:open-modal.window="if ($event.detail === \'delete-note\') $el.showModal()"', false);
});

it('keeps a note whose author left, without a name', function (): void {
    $lead = notesLead();
    $colleague = User::factory()->create();
    app(AddNote::class)->handle($lead, $colleague, 'Left behind');
    $colleague->delete();

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertSee(__('crm.activity.note_added_by_former_member'))
        ->assertSee('Left behind');
});

it('escapes what members write', function (): void {
    $lead = notesLead();
    $this->post(route('leads.notes.store', $lead), ['body' => '<script>alert("x")</script>']);

    $this->get(route('leads.show', $lead))
        ->assertOk()
        ->assertDontSee('<script>alert("x")</script>', false)
        ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false);
});

it('keeps notes inside their workspace', function (): void {
    workspaceIsolation(fn (): CrmNote => app(AddNote::class)->handle(notesLead(), User::factory()->create(), 'Isolated note'))
        ->update(fn (CrmNote $note): string => route('notes.update', $note), ['body' => 'Changed'])
        ->delete(fn (CrmNote $note): string => route('notes.destroy', $note))
        ->assert();
});

it('keeps writing notes inside the workspace', function (): void {
    workspaceIsolation(fn (): Lead => notesLead())
        ->view(fn (Lead $lead): string => route('leads.show', $lead))
        ->update(fn (Lead $lead): string => route('leads.notes.store', $lead), ['body' => 'Sneaky'], 'POST')
        ->assert();

    workspaceIsolation(fn (): Contact => notesLead()->contact)
        ->view(fn (Contact $contact): string => route('contacts.show', $contact))
        ->update(fn (Contact $contact): string => route('contacts.notes.store', $contact), ['body' => 'Sneaky'], 'POST')
        ->assert();

    expect(CrmNote::withoutWorkspaceScope()->count())->toBe(0);
});
