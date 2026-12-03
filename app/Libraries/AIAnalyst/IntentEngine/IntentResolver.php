<?php

namespace App\Libraries\AIAnalyst\IntentEngine;

/**
 * IntentResolver
 * 
 * Stage 4 of the Intent Engine pipeline.
 * Resolves ambiguity and applies business rules to finalize the intent:
 * 
 *   1. If classification is unambiguous → pass through
 *   2. If ambiguous → apply domain-priority rules and context from entities/history
 *   3. Handle conversational follow-ups by resolving from history context
 *   4. Apply reconciliation context routing (provider vs customer)
 */
class IntentResolver
{
    /**
     * Resolve the classified result into a final confirmed intent.
     * 
     * @param array  $classification  Output from IntentClassifier::classify()
     * @param array  $entities        Extracted entities
     * @param string $historyNorm     Normalized history text
     * @param string $normalizedText  Normalized user message text
     * @return array  ['intent_id' => string|null, 'resolved' => bool, 'reason' => string, 'entities' => array]
     */
    public static function resolve(array $classification, array $entities, string $historyNorm = '', string $normalizedText = ''): array
    {
        $top = $classification['top'] ?? null;
        $hasDomain = self::hasExplicitDomainIndicator($normalizedText);
        $isInfoRequest = self::isInformationOrMetricRequest($normalizedText, $entities);

        // ── 0. VAGUE METRICS INQUIRY CHECK ──
        // If the query asks for stats, numbers, count, or has entities (e.g. date range, city)
        // but DOES NOT explicitly mention which domain (providers vs bookings vs revenue vs clients),
        // NEVER guess! Ask for clarification immediately.
        if (!$hasDomain && $isInfoRequest) {
            return [
                'intent_id'        => 'system.clarification',
                'resolved'         => true,
                'is_clarification' => true,
                'reason'           => 'vague_metrics_inquiry_missing_domain',
                'entities'         => $entities,
                'options'          => self::buildStandardClarificationOptions($entities),
            ];
        }

        // No candidates at all
        if ($top === null) {
            if ($isInfoRequest) {
                return [
                    'intent_id'        => 'system.clarification',
                    'resolved'         => true,
                    'is_clarification' => true,
                    'reason'           => 'no_matching_intent_clarification_required',
                    'entities'         => $entities,
                    'options'          => self::buildStandardClarificationOptions($entities),
                ];
            }
            return [
                'intent_id' => null,
                'resolved'  => false,
                'reason'    => 'no_matching_intent',
                'entities'  => $entities,
            ];
        }

        $intentId   = $top['intent_id'];
        $confidence = $classification['confidence'];
        $isAmbiguous = $classification['is_ambiguous'];

        // ── Handle follow-up resolution ──
        if ($intentId === 'conversation.followup') {
            return self::resolveFollowup($entities, $historyNorm);
        }

        // ── Handle reconciliation context routing ──
        if ($intentId === 'provider.reconciliation') {
            $role = $entities['role_context'] ?? 'ambiguous';
            if ($role === 'customer') {
                // Re-route to customer reconciliation
                return [
                    'intent_id' => 'customer.reconciliation',
                    'resolved'  => true,
                    'reason'    => 'context_rerouted_to_customer',
                    'entities'  => $entities,
                ];
            }
        }

        // ── Unambiguous case with explicit domain ──
        if (!$isAmbiguous && $hasDomain) {
            return [
                'intent_id' => $intentId,
                'resolved'  => true,
                'reason'    => "classified_with_confidence_{$confidence}",
                'entities'  => $entities,
            ];
        }

        // ── Ambiguous case: check for cross-domain conflict or try to break tie ──
        $candidates = $classification['candidates'];

        if (count($candidates) >= 2) {
            $first  = $candidates[0];
            $second = $candidates[1];

            // If candidates are in different domains and user didn't explicitly specify the domain, ask for clarification!
            if ($first['domain'] !== $second['domain'] && !$hasDomain) {
                return [
                    'intent_id'        => 'system.clarification',
                    'resolved'         => true,
                    'is_clarification' => true,
                    'reason'           => 'cross_domain_ambiguity',
                    'entities'         => $entities,
                    'options'          => self::buildCandidateClarificationOptions($candidates, $entities),
                ];
            }

            // Entity support check
            $firstEntityMatch  = self::countEntityMatches($first['intent_id'], $entities);
            $secondEntityMatch = self::countEntityMatches($second['intent_id'], $entities);

            if ($firstEntityMatch > $secondEntityMatch) {
                return [
                    'intent_id' => $first['intent_id'],
                    'resolved'  => true,
                    'reason'    => 'tie_broken_by_entity_support',
                    'entities'  => $entities,
                ];
            }
            if ($secondEntityMatch > $firstEntityMatch) {
                return [
                    'intent_id' => $second['intent_id'],
                    'resolved'  => true,
                    'reason'    => 'tie_broken_by_entity_support',
                    'entities'  => $entities,
                ];
            }

            // Prefer the one with lower priority number (higher business priority)
            if ($first['priority'] !== $second['priority']) {
                return [
                    'intent_id' => $first['intent_id'],
                    'resolved'  => true,
                    'reason'    => 'tie_broken_by_priority',
                    'entities'  => $entities,
                ];
            }
        }

        // If domain is explicit, accept top candidate
        if ($hasDomain) {
            return [
                'intent_id' => $intentId,
                'resolved'  => true,
                'reason'    => 'accepted_top_candidate_with_domain',
                'entities'  => $entities,
            ];
        }

        // Missing clear domain — ask for clarification instead of guessing
        return [
            'intent_id'        => 'system.clarification',
            'resolved'         => true,
            'is_clarification' => true,
            'reason'           => 'ambiguous_query_requires_clarification',
            'entities'         => $entities,
            'options'          => self::buildStandardClarificationOptions($entities),
        ];
    }

    /**
     * Resolve a conversational follow-up by inspecting history context.
     */
    private static function resolveFollowup(array $entities, string $historyNorm): array
    {
        if (empty($historyNorm)) {
            return [
                'intent_id' => null,
                'resolved'  => false,
                'reason'    => 'followup_no_history',
                'entities'  => $entities,
            ];
        }

        // Detect the topic from history
        if (preg_match('/\b(?:bookings?|jobs?|service\s*requests?|orders?)\b/i', $historyNorm)) {
            return [
                'intent_id' => 'booking.followup',
                'resolved'  => true,
                'reason'    => 'followup_resolved_from_history_bookings',
                'entities'  => $entities,
                'followup_metrics' => [
                    ['name' => 'active_jobs', 'args' => []],
                    ['name' => 'bookings_summary', 'args' => ['date_range' => 'all_time']],
                ],
            ];
        }

        if (preg_match('/\b(?:customers?|clients?|pet\s*parents?)\b/i', $historyNorm)) {
            return [
                'intent_id' => 'customer.followup',
                'resolved'  => true,
                'reason'    => 'followup_resolved_from_history_customers',
                'entities'  => $entities,
                'followup_metrics' => [
                    ['name' => 'active_customers', 'args' => ['date_range' => 'all_time', 'sort_by' => 'bookings']],
                ],
            ];
        }

        if (preg_match('/\b(?:providers?|sps?|walkers?|groomers?|trainers?)\b/i', $historyNorm)) {
            return [
                'intent_id' => 'provider.followup',
                'resolved'  => true,
                'reason'    => 'followup_resolved_from_history_providers',
                'entities'  => $entities,
                'followup_metrics' => [
                    ['name' => 'provider_stats', 'args' => ['date_range' => 'all_time']],
                ],
            ];
        }

        return [
            'intent_id' => null,
            'resolved'  => false,
            'reason'    => 'followup_unresolvable_topic',
            'entities'  => $entities,
        ];
    }

    /**
     * Check if the normalized query mentions an explicit business domain.
     */
    public static function hasExplicitDomainIndicator(string $text): bool
    {
        $patterns = [
            '/\b(?:providers?|service\s*providers?|sps?|walkers?|groomers?|trainers?|sitters?|boarders?|partners?)\b/i',
            '/\b(?:bookings?|service\s*requests?|orders?|jobs?|walks?|sessions?|cancellations?|cancelled|canceled|halted)\b/i',
            '/\b(?:revenue|income|gmv|gross\s*merchandise|payouts?|earnings?|commissions?|wallets?|gst|refunds?|money|cashfree|collections?|fees?|payments?|payment|withdrawals?|withdrawn|withdrawled)\b/i',
            '/\b(?:clients?|customers?|pet\s*parents?|pet\s*owners?|users?|pets?|dogs?|cats?|breeds?|species)\b/i',
            '/\b(?:tickets?|reviews?|calls?|chats?|interviews?|strikes?|fraud|attendance|funnel|dropoff|loyalty|points?|notifications?|bids?|bidding|coupons?|referrals?|referral|tracking|tracked|untracked|gps|crm|leads?|conversion|metrics\s*can\s*i\s*track|executive\s*(?:summary|overview|report|intelligence|briefing)?|business\s*(?:performance|overview|summary|health|forecast)|kpis?|community|channels?|services?|packages?|questions?|tutorials?)\b/i',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $text)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if a query without explicit domain is requesting metrics or data.
     */
    public static function isInformationOrMetricRequest(string $text, array $entities): bool
    {
        if (!empty($entities['date_range']) || !empty($entities['city']) || !empty($entities['service_type'])) {
            return true;
        }
        return (bool) preg_match('/\b(?:stats?|statistics?|numbers?|count|total|breakdown|overview|performance|growth|data|details|summary|status|how\s+many|how\s+much|show|give|tell|report|what\s+is|what\s+are)\b/i', $text);
    }

    /**
     * Build standard 4-pillar clarification options when domain is missing.
     */
    public static function buildStandardClarificationOptions(array $entities): array
    {
        $timeStr = !empty($entities['date_range']) ? ' for ' . str_replace('_', ' ', $entities['date_range']) : '';
        $cityStr = !empty($entities['city']) ? ' in ' . ucfirst($entities['city']) : '';

        return [
            [
                'id'          => 1,
                'label'       => "Service Provider Onboarding & Registrations{$cityStr}{$timeStr}",
                'description' => "New providers joined, verification status, active accounts & categories",
                'intent_id'   => !empty($entities['date_range']) ? 'provider.registrations' : 'provider.headcount',
                'domain'      => 'providers',
            ],
            [
                'id'          => 2,
                'label'       => "Customer Bookings & Job Requests{$cityStr}{$timeStr}",
                'description' => "Service requests posted, confirmed bookings, completed, halted, cancelled",
                'intent_id'   => 'booking.summary',
                'domain'      => 'bookings',
            ],
            [
                'id'          => 3,
                'label'       => "Platform Revenue & Financial Performance{$cityStr}{$timeStr}",
                'description' => "Net platform earnings, commission fees, GST liability, provider payouts",
                'intent_id'   => 'revenue.overview',
                'domain'      => 'finance',
            ],
            [
                'id'          => 4,
                'label'       => "Clients & Customer Accounts{$cityStr}{$timeStr}",
                'description' => "Registered clients, mobile app OTP signups, active vs inactive users",
                'intent_id'   => 'customer.headcount',
                'domain'      => 'customers',
            ],
        ];
    }

    /**
     * Build clarification options tailored to conflicting top candidates.
     */
    public static function buildCandidateClarificationOptions(array $candidates, array $entities): array
    {
        $options = [];
        $seenDomains = [];
        $id = 1;

        $domainLabels = [
            'providers' => ['label' => 'Service Providers', 'desc' => 'Provider registrations, verification and active headcount'],
            'bookings'  => ['label' => 'Customer Bookings & Requests', 'desc' => 'Jobs posted, confirmed, completed and cancelled'],
            'finance'   => ['label' => 'Platform Revenue & Financials', 'desc' => 'Revenue, payouts, commissions and wallet balances'],
            'customers' => ['label' => 'Clients & Pet Parents', 'desc' => 'Registered users, customer accounts and active clients'],
        ];

        foreach ($candidates as $cand) {
            $domain = $cand['domain'] ?? 'other';
            if (isset($seenDomains[$domain])) continue;
            $seenDomains[$domain] = true;

            $meta = $domainLabels[$domain] ?? [
                'label' => ucfirst(str_replace('.', ' ', $cand['intent_id'])),
                'desc'  => 'Statistics and details for this area'
            ];

            $options[] = [
                'id'          => $id++,
                'label'       => $meta['label'],
                'description' => $meta['desc'],
                'intent_id'   => $cand['intent_id'],
                'domain'      => $domain,
            ];

            if ($id > 4) break;
        }

        if (count($options) < 2) {
            return self::buildStandardClarificationOptions($entities);
        }

        return $options;
    }

    /**
     * Count how many of an intent's optional entities are actually present.
     * Higher count = better entity support = more likely the correct intent.
     */
    private static function countEntityMatches(string $intentId, array $entities): int
    {
        $def = IntentRegistry::getIntent($intentId);
        if ($def === null) return 0;

        $optionalEntities = $def['optional_entities'] ?? [];
        $count = 0;
        foreach ($optionalEntities as $entityType) {
            if (!empty($entities[$entityType])) {
                $count++;
            }
        }
        return $count;
    }
}
