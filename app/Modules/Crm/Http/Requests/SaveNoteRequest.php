<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Models\CrmNote;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A note's text, when it is written or edited (P3-04). An edit's errors go to
 * the note's own error bag ("note-{id}"), so they show under that note only.
 */
class SaveNoteRequest extends FormRequest
{
    /**
     * Authorization is the policy check in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:'.CrmNote::BODY_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => __('crm.notes.body'),
        ];
    }

    public function body(): string
    {
        return $this->string('body')->trim()->toString();
    }

    protected function prepareForValidation(): void
    {
        $note = $this->route('note');

        if ($note instanceof CrmNote) {
            $this->errorBag = 'note-'.$note->id;
        }
    }
}
