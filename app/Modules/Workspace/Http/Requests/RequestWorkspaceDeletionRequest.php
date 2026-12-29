<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Asking to delete the workspace (P3-13) takes the owner's password, so a session
 * left open cannot do it. Errors go to their own bag, so they show on the deletion
 * form, not on the password change form of the same page.
 */
class RequestWorkspaceDeletionRequest extends FormRequest
{
    /** @var string */
    protected $errorBag = 'workspaceDeletion';

    /**
     * Authorization is the owner check in WorkspaceDeletionController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password:web'],
        ];
    }
}
