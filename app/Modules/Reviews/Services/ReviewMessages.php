<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Services;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Reviews\Mail\ReviewRequestMail;
use App\Modules\Reviews\Models\Review;
use App\Modules\Sites\Contracts\WebsiteDirectory;

/**
 * How the link reaches the client, in the client's language: a WhatsApp chat with the message
 * already written, or an email.
 */
final class ReviewMessages
{
    public function __construct(private readonly WebsiteDirectory $websites) {}

    public function link(Review $review, string $token): string
    {
        return route('review.show', ['token' => $token, 'lang' => $review->locale]);
    }

    /**
     * Null without a number WhatsApp can read.
     */
    public function whatsapp(LeadSummary $lead, Review $review, string $token): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $lead->phoneE164);

        if ($digits === '') {
            return null;
        }

        $text = implode("\n", [
            $this->greeting($lead, $review),
            $this->line($review, 'message.ask', ['business' => $this->business($review)]),
            $this->link($review, $token),
        ]);

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    public function mail(LeadSummary $lead, Review $review, string $token): ReviewRequestMail
    {
        $business = $this->business($review);

        return new ReviewRequestMail(
            subjectLine: $this->line($review, 'message.subject', ['business' => $business]),
            greeting: $this->greeting($lead, $review),
            ask: $this->line($review, 'message.ask', ['business' => $business]),
            action: $this->line($review, 'message.action'),
            url: $this->link($review, $token),
            note: $this->line($review, 'message.note'),
            signature: $business,
            direction: (Locale::tryFrom($review->locale) ?? Locale::default())->direction(),
        );
    }

    public function business(Review $review): string
    {
        return $this->websites->names([$review->website_id])[$review->website_id] ?? (string) config('app.name');
    }

    private function greeting(LeadSummary $lead, Review $review): string
    {
        $name = trim((string) $lead->contactName);

        return $name === '' ? $this->line($review, 'message.greeting_unnamed') : $this->line($review, 'message.greeting', ['name' => $name]);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(Review $review, string $key, array $replace = []): string
    {
        return (string) __('reviews.'.$key, $replace, $review->locale);
    }
}
