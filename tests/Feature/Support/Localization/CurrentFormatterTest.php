<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;

it('shows times in the user\'s time zone, then the workspace\'s, then Cairo\'s', function (?string $userTimezone, ?string $workspaceTimezone, string $expected): void {
    app()->setLocale('en');
    $noonUtc = CarbonImmutable::parse('2026-12-27 12:00:00', 'UTC');

    if ($workspaceTimezone !== null) {
        enterWorkspace(Workspace::factory()->create(['timezone' => $workspaceTimezone]));
    }

    if ($userTimezone !== null) {
        $this->actingAs(User::factory()->create(['timezone' => $userTimezone]));
    }

    expect(LocalizedFormatter::current()->dateTime($noonUtc))->toBe($expected);
})->with([
    'user time zone first' => ['Asia/Dubai', 'Europe/London', 'December 27, 2026 4:00 PM'],
    'then the workspace\'s' => [null, 'Europe/London', 'December 27, 2026 12:00 PM'],
    'then Cairo' => [null, null, 'December 27, 2026 2:00 PM'],
]);
