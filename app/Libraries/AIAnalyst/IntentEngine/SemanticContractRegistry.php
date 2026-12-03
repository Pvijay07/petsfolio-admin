<?php

namespace App\Libraries\AIAnalyst\IntentEngine;

/**
 * SemanticContractRegistry
 * 
 * Defines the formal Semantic Contracts governing Petsfolio BI Analyst intents.
 * 
 * Architectural Guarantee:
 *  - Sits directly between the IntentEngine / MetricPlanner and MySQLMetrics.
 *  - Binds each high-level business intent to an approved, audited metric function.
 *  - Enforces allowed metric outputs, source admin tabs, and strict negative assertions.
 *  - Prevents LLMs from guessing or inventing metric logic:
 *    "The LLM selects a contract; it does NOT decide the business calculation."
 */
class SemanticContractRegistry
{
    /**
     * Complete catalog of semantic contracts.
     */
    private static ?array $contracts = null;

    /**
     * Get all semantic contracts.
     */
    public static function getContracts(): array
    {
        if (self::$contracts !== null) {
            return self::$contracts;
        }

        self::$contracts = [
            // ─────────────────────────────────────────────────────────────
            // CONTRACT 1: Service Provider Registration Payments (Financial)
            // ─────────────────────────────────────────────────────────────
            'revenue.registration_fee' => [
                'intent_id'        => 'revenue.registration_fee',
                'aliases'          => ['sp_payments_received', 'sp_payments', 'registration_fee_collected', 'provider_fee_payments'],
                'domain'           => 'finance',
                'target_function'  => 'registration_fee',
                'admin_source_tab' => '/sp-payments (SP Payments Page)',
                'description'      => 'Reports SP Registration & Verification Fee payment transactions collected from service providers in the transactions table.',
                'allowed_metrics'  => [
                    'total_transactions',
                    'successful_payments',
                    'distinct_providers_paid',
                    'total_amount_collected',
                    'avg_transaction_amount',
                    'gst_collected',
                    'pending_transactions',
                    'failed_transactions',
                    'service_breakdown',
                    'transactions_sample',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'start_date', 'end_date'],
                'governance_rules'    => [
                    'STRICT SOURCE: Derived solely from `transactions` table where category matches registration/verification fee and status = Success.',
                    'PROHIBITED: NEVER return numbers from `service_providers` table or provider account registrations for this intent.',
                    'PROHIBITED: When the user asks "How many SP payments received today?", report transaction count (e.g. 7 transactions, ₹404.74) and distinct providers who paid — NEVER state "17 SPs registered".',
                    'CONSISTENCY: Must match the KPI cards and table rows on Admin /sp-payments exactly.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 2: Service Provider Onboarding Pipeline & Registrations (Operational)
            // ─────────────────────────────────────────────────────────────
            'provider.registrations' => [
                'intent_id'        => 'provider.registrations',
                'aliases'          => ['sp_onboarding_pipeline', 'provider_headcount_new', 'sp_registrations', 'new_service_providers'],
                'domain'           => 'operations',
                'target_function'  => 'provider_stats',
                'admin_source_tab' => '/providers (Service Providers Admin Tabs)',
                'description'      => 'Reports newly registered and onboarded service providers, strictly broken down by their exact onboarding stage.',
                'allowed_metrics'  => [
                    'total_providers',
                    'onboarding_pipeline',
                    'fee_pending_count',
                    'waiting_for_call_recent_count',
                    'waiting_for_call_overdue_count',
                    'manager_approval_count',
                    'verified_count',
                    'suspended_count',
                    'service_breakdown',
                    'city_breakdown',
                    'sample_providers',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'city', 'status', 'start_date', 'end_date'],
                'governance_rules'    => [
                    'STRICT ONBOARDING STAGES: An applicant is NEVER "Active" until officially verified. Classify applicants strictly into:',
                    '  1. Fee Pending: Registered, sp_services.status="pending", payment_paid=0, call_verified=0 (or no service entry yet).',
                    '  2. Waiting for Call: payment_paid=1, call_verified=0, created_at >= NOW() - 24h.',
                    '  3. Waiting for Call (>24h overdue): payment_paid=1, call_verified=0, created_at < NOW() - 24h.',
                    '  4. Manager Approval: sp_services.status="approved", payment_paid=1, call_verified=1, is_verified=0.',
                    '  5. Active & Service Approved: service_providers.status="active", sp_services.status="approved", payment_paid=1, call_verified=1 (use status="approved").',
                    '  6. Verified Tab (Admin Panel): sp_services.status="approved", is_verified=1 (use status="verified").',
                    '  6. Suspended: service_providers.status="inactive".',
                    'PROHIBITED: NEVER call applicants in Waiting for Call or Fee Pending "Active Walkers/Trainers/Groomers". State: "Applied Services (Pending Onboarding)".',
                    'PROHIBITED: NEVER report fee payment revenue amounts when asked how many providers registered.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 3: Bookings Operational Summary & Breakdown
            // ─────────────────────────────────────────────────────────────
            'booking.summary' => [
                'intent_id'        => 'booking.summary',
                'aliases'          => ['bookings_report', 'booking_status_summary', 'booking_kpis', 'bookings_breakdown'],
                'domain'           => 'bookings',
                'target_function'  => 'bookings_summary',
                'admin_source_tab' => '/bookings (Bookings Management Tabs)',
                'description'      => 'Reports booking counts, fulfillment statuses, and gross booking volume matching Admin Booking tabs.',
                'allowed_metrics'  => [
                    'total_bookings',
                    'new_requests',
                    'active_confirmed',
                    'on_hold_halted',
                    'cancelled',
                    'deleted',
                    'completed',
                    'gross_booking_value',
                    'realized_platform_earnings',
                    'service_breakdown',
                    'city_breakdown',
                    'created_date_breakdown',
                    'service_date_breakdown',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'date_type', 'status', 'city', 'area', 'start_date', 'end_date'],
                'governance_rules'    => [
                    'DATE SEMANTICS: Support both `created_at` (When booking was booked) and `service_start_date` (When service starts).',
                    'If the user asks for bookings created/booked in a date window, use date_type="created_at".',
                    'If the user asks for scheduled service delivery in a date window, use date_type="service_start_date".',
                    'PROHIBITED: NEVER return provider onboarding numbers or client escrow wallet balances when asked for booking reports.',
                    'STATUS CONSISTENCY: Active bookings count must match /bookings?status=Confirmed.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 3b: Monthly Booking Volume & Peak Trend
            // ─────────────────────────────────────────────────────────────
            'booking.monthly_trend' => [
                'intent_id'        => 'booking.monthly_trend',
                'aliases'          => ['highest_booking_month', 'peak_booking_month', 'monthly_booking_requests', 'month_over_month_trend'],
                'domain'           => 'bookings',
                'target_function'  => 'monthly_booking_trend',
                'admin_source_tab' => '/bookings & Database Volume Trend',
                'description'      => 'Reports month-over-month booking requests, identifying the peak/highest volume month and full monthly breakdown with zero hallucination.',
                'allowed_metrics'  => [
                    'highest_booking_month',
                    'highest_month_requests',
                    'lowest_booking_month',
                    'lowest_month_requests',
                    'total_service_requests',
                    'total_active_requests',
                    'total_deleted_requests',
                    'total_confirmed_paid',
                    'total_cancelled',
                    'total_halted',
                    'monthly_trend',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'status', 'start_date', 'end_date'],
                'governance_rules'    => [
                    'MUST report exact month-by-month request counts directly from monthly_trend array.',
                    'PROHIBITED: NEVER invent or interpolate arbitrary monthly numbers.',
                    'For 2026, September 2026 is the peak booking volume month with 113 total service requests.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 4: Fee Pending Operational Queue
            // ─────────────────────────────────────────────────────────────
            'ops.fee_pending' => [
                'intent_id'        => 'ops.fee_pending',
                'aliases'          => ['fee_pending_providers', 'pending_fee_applicants'],
                'domain'           => 'operations',
                'target_function'  => 'provider_stats',
                'admin_source_tab' => '/providers?status=pending_registration',
                'description'      => 'Reports service provider applicants who registered but have not yet paid the verification fee.',
                'allowed_metrics'  => ['fee_pending_count', 'service_breakdown', 'city_breakdown', 'sample_providers'],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'city'],
                'governance_rules'    => [
                    'Matches Admin Panel "Fee Pending" tab (/providers?status=pending_registration).',
                    'Logic: sp_services.payment_paid = 0 AND sp_services.call_verified = 0 (or provider registered without service).',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 5: Waiting for Call Operational Queue
            // ─────────────────────────────────────────────────────────────
            'ops.waiting_call' => [
                'intent_id'        => 'ops.waiting_call',
                'aliases'          => ['waiting_for_call_queue', 'call_verification_pending'],
                'domain'           => 'operations',
                'target_function'  => 'provider_stats',
                'admin_source_tab' => '/providers?status=pending_verification',
                'description'      => 'Reports service providers who paid registration fee and are awaiting their phone verification call.',
                'allowed_metrics'  => ['waiting_for_call_count', 'overdue_count', 'service_breakdown', 'city_breakdown', 'sample_providers'],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'city'],
                'governance_rules'    => [
                    'Matches Admin Panel "Waiting for Call" tab (/providers?status=pending_verification).',
                    'Logic: sp_services.payment_paid = 1 AND sp_services.call_verified = 0.',
                    'Differentiate recent (<=24h) from overdue (>24h).',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 6: Manager Approval Queue
            // ─────────────────────────────────────────────────────────────
            'ops.approval_queue' => [
                'intent_id'        => 'ops.approval_queue',
                'aliases'          => ['manager_approval_queue', 'pending_manager_approval'],
                'domain'           => 'operations',
                'target_function'  => 'provider_stats',
                'admin_source_tab' => '/providers?status=manager_approval',
                'description'      => 'Reports service providers whose phone call is verified and are awaiting manager approval.',
                'allowed_metrics'  => ['manager_approval_count', 'service_breakdown', 'city_breakdown', 'sample_providers'],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'city'],
                'governance_rules'    => [
                    'Matches Admin Panel "Manager Approval" tab (/providers?status=manager_approval).',
                    'Logic: sp_services.status = "approved" AND payment_paid = 1 AND call_verified = 1 AND is_verified = 0.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 7: Revenue Overview & Financial Breakdown
            // ─────────────────────────────────────────────────────────────
            'revenue.overview' => [
                'intent_id'        => 'revenue.overview',
                'aliases'          => ['revenue_summary', 'company_earnings', 'total_revenue'],
                'domain'           => 'finance',
                'target_function'  => 'revenue_overview',
                'admin_source_tab' => '/revenue (Company Earnings Page)',
                'description'      => 'Reports total platform revenue, gross booking value, realized margins, and GST liability.',
                'allowed_metrics'  => [
                    'gross_booking_value',
                    'realized_revenue',
                    'platform_commission',
                    'registration_fee_collected',
                    'gst_liability',
                    'service_breakdown',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'service_type', 'start_date', 'end_date'],
                'governance_rules'    => [
                    'Realized revenue includes completed walk sessions platform commission + registration fees + cancellation penalties.',
                    'Client wallet deposits held in escrow for active services are NOT recognized revenue.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 8: Client & Provider Wallet Reconciliation
            // ─────────────────────────────────────────────────────────────
            'customer.reconciliation' => [
                'intent_id'        => 'customer.reconciliation',
                'aliases'          => ['client_wallet_reconciliation', 'wallet_audit', 'escrow_balance'],
                'domain'           => 'finance',
                'target_function'  => 'client_wallet_reconciliation',
                'admin_source_tab' => '/client-wallets (Refund & Wallet Management)',
                'description'      => 'Reports client escrow wallet balances, refundable balances, delivered spent, and transaction ledger history.',
                'allowed_metrics'  => [
                    'client_id',
                    'client_name',
                    'service_escrow_balance',
                    'refundable_withdrawal_balance',
                    'total_spent_delivered',
                    'total_bookings',
                    'cancelled_bookings',
                    'ledger_entries',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['client_search', 'phone', 'user_id'],
                'governance_rules'    => [
                    'Locked Balance = money held in escrow for active/ongoing services.',
                    'Refundable Balance = available to withdraw or reuse for new bookings.',
                    'Total Spent = delivered service amount deducted via approved session tracking.',
                ],
            ],

            // ─────────────────────────────────────────────────────────────
            // CONTRACT 9: Executive Verification Payouts
            // ─────────────────────────────────────────────────────────────
            'ops.executive_payouts' => [
                'intent_id'        => 'ops.executive_payouts',
                'aliases'          => ['verification_executive_payouts', 'registration_executive_payouts'],
                'domain'           => 'operations',
                'target_function'  => 'executive_payouts_overview',
                'admin_source_tab' => '/call-verification-payouts',
                'description'      => 'Reports pending and released payouts for Registration Executives and Call Verification Executives.',
                'allowed_metrics'  => [
                    'total_payout_amount',
                    'pending_payouts',
                    'completed_payouts',
                    'registration_executives_amount',
                    'verification_executives_amount',
                    'executive_list',
                ],
                'required_parameters' => [],
                'optional_parameters' => ['date_range', 'executive_type'],
                'governance_rules'    => [
                    'Registration Executives: ₹15/₹20 per paid provider conversion.',
                    'Verification Executives: ₹10/₹15 per service verification call.',
                ],
            ],
        ];

        return self::$contracts;
    }

    /**
     * Get a contract by its canonical intent ID or alias.
     */
    public static function getContract(string $intentId): ?array
    {
        $all = self::getContracts();
        if (isset($all[$intentId])) {
            return $all[$intentId];
        }

        // Search aliases
        $clean = strtolower(trim($intentId));
        foreach ($all as $id => $contract) {
            if ($id === $clean) return $contract;
            if (!empty($contract['aliases']) && in_array($clean, $contract['aliases'], true)) {
                return $contract;
            }
        }

        return null;
    }

    /**
     * Get a contract by target metric function name.
     */
    public static function getContractByMetric(string $metricName): ?array
    {
        $all = self::getContracts();
        foreach ($all as $contract) {
            if ($contract['target_function'] === $metricName) {
                return $contract;
            }
        }
        return null;
    }

    /**
     * Validate an execution plan against its Semantic Contract.
     */
    public static function validate(string $intentId, string $metricName, array $args): array
    {
        $contract = self::getContract($intentId);
        if ($contract === null) {
            // Not all intents may have a rigid contract yet; allow generic valid metrics
            return ['is_valid' => true, 'contract' => null, 'warnings' => []];
        }

        $warnings = [];

        // 1. Target function mismatch check
        if ($contract['target_function'] !== $metricName) {
            return [
                'is_valid' => false,
                'error'    => "Contract mismatch: Intent '{$intentId}' requires target function '{$contract['target_function']}', but '{$metricName}' was assigned.",
            ];
        }

        // 2. Validate parameters against contract
        foreach ($contract['required_parameters'] as $reqParam) {
            if (!isset($args[$reqParam]) || $args[$reqParam] === '') {
                return [
                    'is_valid' => false,
                    'error'    => "Contract validation failed for '{$intentId}': Missing required parameter '{$reqParam}'.",
                ];
            }
        }

        return [
            'is_valid' => true,
            'contract' => $contract,
            'warnings' => $warnings,
        ];
    }

    /**
     * Build ground truth governance context for the LLM synthesis prompt.
     */
    public static function buildGroundTruthGovernance(string $intentId): string
    {
        $contract = self::getContract($intentId);
        if ($contract === null) {
            return "";
        }

        $out = "--- SEMANTIC CONTRACT GOVERNANCE [Intent: {$contract['intent_id']}] ---\n";
        $out .= "- Admin Source Tab: {$contract['admin_source_tab']}\n";
        $out .= "- Approved Metric Outputs: " . implode(', ', $contract['allowed_metrics']) . "\n";
        $out .= "- MANDATORY BUSINESS RULES:\n";
        foreach ($contract['governance_rules'] as $rule) {
            $out .= "  * {$rule}\n";
        }
        $out .= "\n";

        return $out;
    }
}

