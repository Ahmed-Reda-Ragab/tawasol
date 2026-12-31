<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Enums\FilesIssue;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\SpamReason;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * The raw record of what a visitor sent through a website form (plan §6.1).
 * Written before anything else and never changed afterwards, except to link
 * the contact and lead made from it. The files sent with it (S27) are its media, on the
 * private disk only; members download them through LeadFileController.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $website_id
 * @property string|null $page_id
 * @property string|null $section_id
 * @property FormType $form_type
 * @property string $locale
 * @property list<array{key: string, label: string, value: string|int|float|bool|list<string>|null, type: string}> $answers labels as the visitor saw them
 * @property FilesIssue|null $files_issue why files named in the answers were not kept (S27)
 * @property string|null $service_id
 * @property array<string, mixed>|null $package the service as it was then (RequestedPackage)
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property string|null $utm_term
 * @property string|null $utm_content
 * @property string|null $referrer origin and path only
 * @property LeadSource|null $source where the visitor came from (S24); null on older ones
 * @property string|null $ip_hash
 * @property string|null $user_agent
 * @property SpamVerdict $spam_verdict
 * @property SpamReason|null $spam_reason why it was held as spam (P3-08)
 * @property Carbon|null $processed_at null while the contact and lead are still to be made
 * @property string|null $contact_id
 * @property string|null $lead_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Contact|null $contact
 * @property-read Lead|null $lead
 */
#[Fillable([
    'website_id', 'page_id', 'section_id', 'form_type', 'locale', 'answers', 'service_id', 'package',
    'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'referrer',
    'source', 'ip_hash', 'user_agent', 'spam_verdict', 'spam_reason', 'processed_at', 'contact_id', 'lead_id',
])]
class FormSubmission extends Model implements HasMedia
{
    /** @use HasFactory<FormSubmissionFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids, InteractsWithMedia;

    /** The media collection of the files sent with it. */
    public const string FILES = 'files';

    /** The media property that names the answer a file belongs to. */
    public const string FILE_FIELD = 'field';

    /**
     * The UTM parameters kept from a submission; any other key is dropped.
     *
     * @var list<string>
     */
    public const array UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::FILES)
            ->useDisk((string) config('media.disks.originals'))
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_type' => FormType::class,
            'answers' => 'encrypted:array',
            'files_issue' => FilesIssue::class,
            'package' => 'array',
            'source' => LeadSource::class,
            'spam_verdict' => SpamVerdict::class,
            'spam_reason' => SpamReason::class,
            'processed_at' => 'datetime',
        ];
    }
}
