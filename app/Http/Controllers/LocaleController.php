<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\UpdateLocaleRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /**
     * Remember the language picked in the switcher: for this session, and as
     * the signed-in user's dashboard language (it outranks the session in SetLocale).
     */
    public function update(UpdateLocaleRequest $request): RedirectResponse
    {
        $locale = $request->chosenLocale()->value;

        $request->session()->put(SetLocale::SESSION_KEY, $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return redirect()->back();
    }
}
