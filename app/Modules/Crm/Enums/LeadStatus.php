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
}
