<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Platform\Contracts\BetaAccess;
use App\Modules\Workspace\Contracts\BetaWorkspaces;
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
 *
 * During the private beta (P2-16, config beta.mode) the same transaction takes one use of
 * the invite code first, so a code is never counted for an account that was not made, and
 * marks the new workspace as a beta workspace.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private readonly ProvisionsWorkspaces $workspaces,
        private readonly BetaAccess $beta,
        private readonly BetaWorkspaces $betaWorkspaces,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        /** @var array{name: string, email: string, password: string, invite_code?: string} $validated */
        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            ...$this->beta->rules(),
        ])->validate();

        return DB::transaction(function () use ($validated): User {
            $joinsBeta = $this->beta->admit($validated['invite_code'] ?? null);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'locale' => Locale::current()->value,
            ]);

            $workspace = $this->workspaces->provisionFor($user, $validated['name']);

            if ($joinsBeta) {
                $this->betaWorkspaces->enrol($workspace->id);
            }

            return $user;
        });
    }
}
