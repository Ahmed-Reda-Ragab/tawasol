<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Reviews\Models\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A client's review of the work behind one won lead. It starts as an invitation (a single-use
 * link, of which only the hash is kept); the client fills it in once and agrees to its
 * publication, then the owner publishes or hides it but never edits it.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $website_id
 * @property string $lead_id
 * @property string $token_hash
 * @property string $locale the language the client is written to in
 * @property int $requests_count
 * @property Carbon $expires_at when an unanswered link stops working
 * @property int|null $rating 1 to 5
 * @property string|null $body
 * @property string|null $display_name
 * @property Carbon|null $submitted_at when the client sent it, agreeing to its publication
 * @property Carbon|null $published_at
 * @property Carbon|null $decided_at when the owner last published or hid it; null while it waits for them
 * @property Carbon|null $created_at
 */
#[Fillable(['website_id', 'lead_id', 'token_hash', 'locale', 'requests_count', 'expires_at', 'rating', 'body', 'display_name', 'submitted_at', 'published_at', 'decided_at'])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /** @var list<string> */
    protected $hidden = ['token_hash'];

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function isPublished(): bool
    {
        return $this->isSubmitted() && $this->published_at !== null;
    }

    public function isExpired(): bool
    {
        return ! $this->isSubmitted() && $this->expires_at->isPast();
    }

    /**
     * @param  Builder<Review>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('submitted_at')->whereNotNull('published_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requests_count' => 'integer',
            'rating' => 'integer',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
