<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Read-only list of every account, for staff.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());

        $users = User::query()
            ->when($term !== '', static fn (Builder $query): Builder => $query->where(
                static fn (Builder $matches): Builder => $matches->whereLike('name', "%{$term}%")->orWhereLike('email', "%{$term}%"),
            ))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'term' => $term,
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
