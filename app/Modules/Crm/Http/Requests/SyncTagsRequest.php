<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Models\Tag;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The tags chosen for a lead or a contact, plus an optional new tag (P3-07).
 * Only the current workspace's tags can be chosen.
 */
class SyncTagsRequest extends FormRequest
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
            'tags' => ['nullable', 'array', 'max:50'],
            'tags.*' => ['string', 'distinct', $this->workspaceTag(...)],
            'new_tag' => ['nullable', 'string', 'max:'.Tag::NAME_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tags' => __('crm.tags.title'),
            'tags.*' => __('crm.tags.title'),
            'new_tag' => __('crm.tags.new_tag'),
        ];
    }

    /**
     * @return list<string>
     */
    public function tagIds(): array
    {
        $tags = $this->validated('tags');

        return is_array($tags) ? array_values(array_map(strval(...), $tags)) : [];
    }

    public function newTagName(): ?string
    {
        $name = $this->validated('new_tag');

        return is_string($name) && trim($name) !== '' ? $name : null;
    }

    /**
     * @param  Closure(string): mixed  $fail
     */
    private function workspaceTag(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Tag::query()->whereKey($value)->exists()) {
            $fail(__('crm.tags.unknown'));
        }
    }
}
