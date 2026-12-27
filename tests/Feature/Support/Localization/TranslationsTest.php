<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Support\Localization\TranslatedContent;
use App\Support\Localization\Translations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Spatie\Translatable\HasTranslations;

function translatedRecord(): Model&TranslatedContent
{
    return new class extends Model implements TranslatedContent
    {
        use HasTranslations;

        /** @var list<string> */
        public array $translatable = ['name', 'summary'];
    };
}

/**
 * @param  array<string, mixed>  $input
 */
function failingFields(array $input): array
{
    $rules = Translations::rules('name', required: [Locale::Arabic], rules: ['string', 'max:10']);

    return array_keys(Validator::make(['name' => $input], $rules)->errors()->toArray());
}

it('requires the required languages, leaves the others optional and limits each value', function (array $input, array $failing): void {
    expect(failingFields($input))->toBe($failing);
})->with([
    'Arabic only' => [['ar' => 'تصميم'], []],
    'both' => [['ar' => 'تصميم', 'en' => 'Design'], []],
    'Arabic missing' => [['en' => 'Design'], ['name.ar']],
    'Arabic blank' => [['ar' => null, 'en' => 'Design'], ['name.ar']],
    'too long in English' => [['ar' => 'تصميم', 'en' => 'Design and development'], ['name.en']],
    'an unsupported language' => [['ar' => 'تصميم', 'fr' => 'Conception'], ['name']],
]);

it('keeps blank languages out of storage', function (): void {
    expect(Translations::filled(['ar' => 'تصميم', 'en' => null]))->toBe(['ar' => 'تصميم'])
        ->and(Translations::filled(['ar' => '', 'en' => 'Design']))->toBe(['en' => 'Design'])
        ->and(Translations::filled(null))->toBe([]);
});

it('lists the languages in which any of the attributes is still empty', function (): void {
    $record = translatedRecord();
    $record->setTranslations('name', ['ar' => 'تصميم', 'en' => 'Design']);
    $record->setTranslations('summary', ['ar' => 'هويات بصرية']);

    expect(Translations::missing($record, ['name'], Locale::cases()))->toBe([])
        ->and(Translations::missing($record, ['name', 'summary'], Locale::cases()))->toBe([Locale::English])
        ->and(Translations::missing($record, ['name', 'summary'], [Locale::Arabic]))->toBe([]);
});

it('shows a badge per missing language, named in that language, and nothing otherwise', function (): void {
    app()->setLocale('ar');

    expect(Blade::render('<x-ui.missing-translations :locales="$locales" />', ['locales' => [Locale::English]]))
        ->toContain('بدون English')
        ->and(trim(Blade::render('<x-ui.missing-translations :locales="[]" />')))->toBe('');
});
