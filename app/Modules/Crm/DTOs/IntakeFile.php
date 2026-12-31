<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use Illuminate\Http\UploadedFile;

/**
 * One file a visitor sent with a form (S27): the key of the answer it belongs to, its
 * cleaned name (UploadName), and the file, already checked for its type and size.
 */
final readonly class IntakeFile
{
    public function __construct(
        public string $field,
        public string $name,
        public UploadedFile $file,
    ) {}
}
