<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The CRM in the workspace export (P3-13): contacts, leads, their activity and
 * the form submissions, with the answers decrypted for the owner. Deleted
 * contacts and leads are left out; the internal IP hash is never exported.
 */
final class CrmWorkspaceExport implements WorkspaceExportSection
{
    private const int CHUNK = 500;

    /**
     * @return array{contacts: list<array<string, mixed>>, leads: list<array<string, mixed>>, activities: list<array<string, mixed>>, submissions: list<array<string, mixed>>}
     */
    public function export(): array
    {
        return [
            'contacts' => $this->rows(Contact::query()),
            'leads' => $this->rows(Lead::query()),
            'activities' => $this->rows(CrmActivity::query()),
            'submissions' => $this->rows(FormSubmission::query(), ['ip_hash']),
        ];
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
