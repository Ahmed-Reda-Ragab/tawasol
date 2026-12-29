<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * The pipeline a lead moves through (plan §6.4): New → Contacted → Qualified →
 * Proposal sent → Won or Lost.
 */
enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case ProposalSent = 'proposal_sent';
    case Won = 'won';
    case Lost = 'lost';

    /**
     * Won and Lost close a lead; the others keep it open.
     */
    public function isClosed(): bool
    {
        return $this === self::Won || $this === self::Lost;
    }

    public function label(): string
    {
        return __('crm.statuses.'.$this->value);
    }

    /**
     * Badge color in the dashboard.
     */
    public function color(): string
    {
        return match ($this) {
            self::New => 'brand',
            self::Contacted, self::Qualified => 'blue',
            self::ProposalSent => 'amber',
            self::Won => 'green',
            self::Lost => 'stone',
        };
    }
}
