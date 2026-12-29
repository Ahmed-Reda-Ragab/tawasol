<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Content\Services\LegalPages;
use Illuminate\Contracts\View\View;

/**
 * A legal page (P4-11) in the visitor's language: the terms, the privacy policy, the
 * acceptable use policy or the data-processing terms. Public and indexable; each says it is
 * a draft until config legal.reviewed is on. {document} is one of LegalPages::DOCUMENTS.
 */
class LegalPageController extends Controller
{
    public function show(LegalPages $legal, string $document): View
    {
        $page = $legal->find($document, Locale::current()) ?? abort(404);

        return view('legal.show', [
            'page' => $page,
            'reviewed' => $legal->reviewed(),
            'documents' => LegalPages::DOCUMENTS,
            'current' => $document,
        ]);
    }
}
