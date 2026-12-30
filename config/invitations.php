<?php

declare(strict_types=1);

/*
 * "Invite a colleague" (Invitations module). When someone who signed up through a workspace's
 * link publishes their first website, both workspaces get plan days (Billing's PlanCredits).
 *
 * - reward_days: the days each side gets.
 * - max_rewards_per_year: how many times one workspace is rewarded for inviting in any 12
 *   months. The colleague always gets their own days.
 */

return [

    'reward_days' => (int) env('INVITE_REWARD_DAYS', 14),

    'max_rewards_per_year' => (int) env('INVITE_MAX_REWARDS_PER_YEAR', 6),

];
