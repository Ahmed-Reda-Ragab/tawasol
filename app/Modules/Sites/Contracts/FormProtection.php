<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Modules\Sites\DTOs\FormScreening;
use Illuminate\Http\Request;

/**
 * The spam protection of website forms (signed token, hidden field, Turnstile) for a public
 * form on one of Tawasol's own pages.
 */
interface FormProtection
{
    /**
     * The inputs to print in the form.
     *
     * @return array{token_name: string, token: string, honeypot: string, site_key: string|null, script: string, origin: string, response_name: string}
     */
    public function inputs(string $form): array;

    /**
     * Call it after the form's own validation: a Turnstile answer works only once.
     */
    public function screen(string $form, Request $request): FormScreening;
}
