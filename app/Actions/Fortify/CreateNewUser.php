<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registers a user together with their first workspace, in one transaction.
 * The language of the sign-up page becomes their dashboard language.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private readonly ProvisionsWorkspaces $workspaces) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        /** @var array{name: string, email: string, password: string} $validated */
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'locale' => Locale::current()->value,
            ]);

            $this->workspaces->provisionFor($user, $validated['name']);

            return $user;
        });
    }
}
