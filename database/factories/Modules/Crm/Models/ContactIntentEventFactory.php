<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Crm\Models;

use App\Modules\Crm\Enums\ContactIntentKind;
use App\Modules\Crm\Models\ContactIntentEvent;
use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A WhatsApp click on an Arabic page. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<ContactIntentEvent>
 */
class ContactIntentEventFactory extends Factory
{
    /** @var class-string<ContactIntentEvent> */
    protected $model = ContactIntentEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => Website::factory(),
            'section_id' => strtolower((string) str()->ulid()),
            'kind' => ContactIntentKind::WhatsappClick,
            'locale' => 'ar',
            'ip_hash' => hash('sha256', fake()->ipv4()),
        ];
    }
}
