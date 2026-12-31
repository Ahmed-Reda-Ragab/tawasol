<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Enums\SpamBlockType;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Crm\Models\SpamBlock;
use App\Modules\Crm\Models\Tag;
use App\Modules\Crm\Models\Taggable;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The CRM in the workspace export (P3-13): contacts, leads, their activity, the
 * form submissions, the notes (P3-04), the tags and what they sit on (P3-07) and
 * the appointments (P3-16) and the blocked emails (P3-08), with answers, notes and
 * appointment notes decrypted for the owner. Deleted contacts and leads are left
 * out; the internal IP hash is never exported, so blocked IPs are left out too. Each
 * submission lists the files sent with it, which SubmissionFilesExport adds (S27).
 */
final class CrmWorkspaceExport implements WorkspaceExportSection
{
    private const int CHUNK = 500;

    /**
     * @return array{contacts: list<array<string, mixed>>, leads: list<array<string, mixed>>, activities: list<array<string, mixed>>, submissions: list<array<string, mixed>>, notes: list<array<string, mixed>>, tags: list<array<string, mixed>>, taggings: list<array<string, mixed>>, appointments: list<array<string, mixed>>, blocked_emails: list<array<string, mixed>>}
     */
    public function export(): array
    {
        return [
            'contacts' => $this->rows(Contact::query()),
            'leads' => $this->rows(Lead::query()),
            'activities' => $this->rows(CrmActivity::query()),
            'submissions' => $this->submissions(),
            'notes' => $this->rows(CrmNote::query()),
            'tags' => $this->rows(Tag::query()),
            'taggings' => $this->taggings(),
            'appointments' => $this->rows(Appointment::query()),
            'blocked_emails' => $this->rows(SpamBlock::query()->where('type', SpamBlockType::Email)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function submissions(): array
    {
        $rows = [];

        foreach (FormSubmission::query()->with('media')->lazyById(self::CHUNK) as $submission) {
            $rows[] = [
                ...Arr::except($submission->attributesToArray(), ['workspace_id', 'ip_hash']),
                'files' => $submission->media->map(static fn (Media $file): string => SubmissionFilesExport::zipPath($submission, $file))->values()->all(),
            ];
        }

        return $rows;
    }

    /**
     * Which tag sits on which lead or contact. The pivot has no id of its own, so
     * it is read in key order rather than by id.
     *
     * @return list<array<string, mixed>>
     */
    private function taggings(): array
    {
        return Taggable::query()
            ->orderBy('tag_id')
            ->orderBy('taggable_type')
            ->orderBy('taggable_id')
            ->get()
            ->map(static fn (Taggable $tagging): array => Arr::except($tagging->attributesToArray(), ['workspace_id']))
            ->values()
            ->all();
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  list<string>  $without
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query, array $without = []): array
    {
        $rows = [];

        foreach ($query->lazyById(self::CHUNK) as $model) {
            $rows[] = Arr::except($model->attributesToArray(), ['workspace_id', ...$without]);
        }

        return $rows;
    }
}
