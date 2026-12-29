<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Requests;

use App\Modules\Crm\Models\Tag;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A tag's name and color, when it is created or renamed (P3-07). The name is
 * unique inside the workspace without regard to case or extra spaces. A
 * rename's errors go to the tag's own error bag ("tag-{id}"), so they show in
 * that tag's form only.
 */
class SaveTagRequest extends FormRequest
{
    /**
     * Authorization is the policy check in TagController.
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
            'name' => ['required', 'string', 'max:'.Tag::NAME_MAX_LENGTH, $this->uniqueName(...)],
            'color' => ['nullable', 'string', Rule::in(Tag::COLORS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('crm.tags.name'),
            'color' => __('crm.tags.color'),
        ];
    }

    public function name(): string
    {
        return $this->string('name')->squish()->toString();
    }

    public function color(): ?string
    {
        $color = $this->validated('color');

        return is_string($color) ? $color : null;
    }

    protected function prepareForValidation(): void
    {
        $tag = $this->route('tag');

        if ($tag instanceof Tag) {
            $this->errorBag = 'tag-'.$tag->id;
        }
    }

    /**
     * @param  Closure(string): mixed  $fail
     */
    private function uniqueName(string $attribute, mixed $value, Closure $fail): void
    {
        $name = mb_strtolower(Str::squish((string) $value));
        $current = $this->route('tag');
        $currentId = $current instanceof Tag ? $current->id : null;

        $taken = Tag::query()->get(['id', 'name'])->contains(
            static fn (Tag $tag): bool => $tag->id !== $currentId && mb_strtolower($tag->name) === $name,
        );

        if ($taken) {
            $fail(__('crm.tags.name_taken'));
        }
    }
}
