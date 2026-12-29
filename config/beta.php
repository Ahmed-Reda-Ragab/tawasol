<?php

declare(strict_types=1);

/*
 * The private beta (P2-16, roadmap §6). Read through the Platform module's BetaAccess
 * contract, and the beta plan through Billing's Entitlements, never in a view.
 *
 * - mode: who may sign up.
 *     open      anyone; the account is not a beta account.
 *     invite    an invite code is required (staff create them in /admin/invites).
 *     waitlist  the sign-up page takes a waitlist entry instead; staff approve it in
 *               /admin/waitlist, which emails a single-use, signed invite link.
 *   Anything else counts as "invite", so a typo never opens sign-up.
 * - plan: what a beta workspace is on, until pro_until.
 * - pro_until: the last day (Y-m-d, app timezone) beta workspaces keep that plan. Empty
 *   means until Phase 4, when subscriptions replace config/plans.php.
 * - invite_link_days: how long the link a waitlist approval emails stays valid.
 * - feedback_per_hour: how many feedback messages one user may send in an hour.
 */

return [

    'mode' => env('BETA_MODE', 'invite'),

    'plan' => env('BETA_PLAN', 'pro'),

    'pro_until' => env('BETA_PRO_UNTIL'),

    'invite_link_days' => (int) env('BETA_INVITE_LINK_DAYS', 14),

    'feedback_per_hour' => (int) env('BETA_FEEDBACK_PER_HOUR', 10),

];
