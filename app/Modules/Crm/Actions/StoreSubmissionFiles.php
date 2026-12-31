<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Crm\DTOs\IntakeFile;
use App\Modules\Crm\Enums\FilesIssue;
use App\Modules\Crm\Enums\SpamVerdict;
use App\Modules\Crm\Models\FormSubmission;
use App\Support\Tenancy\CurrentWorkspace;
use Throwable;

/**
 * Keeps the files sent with a stored submission (S27) on the private disk, counted in the
 * workspace's storage. It never throws, so a file never costs the owner the request: what
 * does not fit, or fails, is left out and files_issue says why. Spam keeps no files.
 */
final class StoreSubmissionFiles
{
    private const int BYTES_PER_MB = 1024 * 1024;

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * @param  list<IntakeFile>  $files
     */
    public function handle(FormSubmission $submission, array $files): void
    {
        if ($files === []) {
            return;
        }

        try {
            $issue = $submission->spam_verdict === SpamVerdict::Spam ? FilesIssue::Spam : $this->store($submission, $files);

            if ($issue !== null) {
                $submission->forceFill(['files_issue' => $issue])->save();
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  list<IntakeFile>  $files
     */
    private function store(FormSubmission $submission, array $files): ?FilesIssue
    {
        $issue = null;

        foreach ($files as $file) {
            try {
                $remaining = $this->entitlements->for($this->current->require())->remaining('storage.mb');

                if ($remaining !== null && (int) $file->file->getSize() > $remaining * self::BYTES_PER_MB) {
                    $issue ??= FilesIssue::StorageFull;

                    continue;
                }

                $submission->addMedia($file->file)
                    ->usingName($file->name)
                    ->withCustomProperties([FormSubmission::FILE_FIELD => $file->field])
                    ->toMediaCollection(FormSubmission::FILES);
            } catch (Throwable $exception) {
                report($exception);
                $issue = FilesIssue::Failed;
            }
        }

        return $issue;
    }
}
