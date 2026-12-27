<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\UpdateLocaleRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /**
     * Remember the language picked in the switcher for this session.
     *
     * Saving it to the user's profile comes with user settings (P0-09).
     */
    public function update(UpdateLocaleRequest $request): RedirectResponse
    {
        $request->session()->put(SetLocale::SESSION_KEY, $request->chosenLocale()->value);

        return redirect()->back();
    }
}
