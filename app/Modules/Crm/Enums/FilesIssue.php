<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * Why some or all of the files sent with a form were not kept (S27). Their names stay in
 * the answers, so the owner can ask for them again.
 */
enum FilesIssue: string
{
    /** The plan's storage had no room for them. */
    case StorageFull = 'storage_full';

    /** They could not be stored. */
    case Failed = 'failed';

    /** The form was held as spam, and files of spam are never kept. */
    case Spam = 'spam';

    public function message(): string
    {
        return __('crm.files.issues.'.$this->value);
    }
}
