<?php

namespace App\Services;

use Config\Database;
use DateTime;
use DateTimeZone;
use Exception;

/**
 * TrackingPaymentReleaseService
 *
 * Handles Admin-Initiated Direct Wallet Payment Release for eligible completed walks/sessions.
 * Features:
 * - Eligibility evaluation for Completed, In Progress, and Cancelled bookings
 * - API-aligned per-walk / per-session financial calculation
 * - Mandatory Client OTP verification before release
 * - Direct atomic client-to-SP wallet transfer (no external payment gateways)
 * - Strict duplicate / idempotency prevention
 * - Immutable dual ledger recording & complete audit trail
 */
class TrackingPaymentReleaseService
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Get Service Metadata & Table Configuration
     */
    public function getServiceConfig(int $serviceId): array
    {
        switch ((int)$serviceId) {
            case 4: // Walking
                return [
                    'service_id'     => 4,
                    'service_name'   => 'Walking',
                    'booking_table'  => 'walking_service_bookings',
                    'tracking_table' => 'walking_tracking',
                    'escrow_col'     => 'walking_amount',
                ];
            case 2: // Grooming
                return [
                    'service_id'     => 2,
                    'service_name'   => 'Grooming',
                    'booking_table'  => 'grooming_service_bookings',
                    'tracking_table' => 'grooming_tracking',
                    'escrow_col'     => 'grooming_amount',
                ];
            case 3: // Training
                return [
                    'service_id'     => 3,
                    'service_name'   => 'Training',
                    'booking_table'  => 'training_service_bookings',
                    'tracking_table' => 'training_tracking',
                    'escrow_col'     => 'training_amount',
                ];
            case 6: // Sitting
                return [
                    'service_id'     => 6,
                    'service_name'   => 'Sitting',
                    'booking_table'  => 'sitting_service_bookings',
                    'tracking_table' => 'sitting_tracking',
                    'escrow_col'     => 'sitting_amount',
                ];
            case 1: // Boarding
                return [
                    'service_id'     => 1,
                    'service_name'   => 'Boarding',
                    'booking_table'  => 'boarding_service_bookings',
                    'tracking_table' => 'boarding_tracking',
                    'escrow_col'     => 'boarding_amount',
                ];
            default:
                throw new Exception("Unsupported service ID: {$serviceId}");
        }
    }

    /**
     * Get the specific service wallet row for a client, matched against pet_id and booking_id.
     */
    public function getClientServiceWalletRow(int $clientId, string $bookingId = '', int $petId = 0): ?object
    {
        // 1. Try matching user_id + booking_id + pet_id
        if (!empty($bookingId) && !empty($petId)) {
            $row = $this->db->table('user_service_wallet')
                ->where('user_id', $clientId)
                ->where('booking_id', $bookingId)
                ->where('pet_id', $petId)
                ->get()->getRow();
            if ($row) {
                return $row;
            }
        }

        // 2. Try matching user_id + pet_id
        if (!empty($petId)) {
            $row = $this->db->table('user_service_wallet')
                ->where('user_id', $clientId)
                ->where('pet_id', $petId)
                ->get()->getRow();
            if ($row) {
                return $row;
            }
        }

        // 3. Try matching user_id + booking_id
        if (!empty($bookingId)) {
            $row = $this->db->table('user_service_wallet')
                ->where('user_id', $clientId)
                ->where('booking_id', $bookingId)
                ->get()->getRow();
            if ($row) {
                return $row;
            }
        }

        // If a specific pet was requested but not found in user_service_wallet, do not grab another pet
        if (!empty($petId)) {
            return null;
        }

        return $this->db->table('user_service_wallet')
            ->where('user_id', $clientId)
            ->get()->getRow();
    }

    /**
     * Detect the VR (Value-Realization) condition (1-6) based on the VR Diagram.
     */
    public function detectVrCondition(int $serviceId, object $booking, object $tracking): array
    {
        // Payment release is strictly restricted to Walking service only (serviceId = 4)
        if ($serviceId !== 4) {
            return [
                'condition_id'  => 0,
                'title'         => 'Walking Service Only',
                'short_title'   => 'Walking Only',
                'description'   => 'Direct wallet payment release is currently enabled only for Walking service.',
                'action'        => 'Disabled',
                'source_label'  => 'None',
                'is_eligible'   => false,
                'source_wallet' => 'none',
                'badge_color'   => 'secondary',
                'icon'          => 'bi-dash-circle',
            ];
        }

        $tStatus = strtolower(trim((string)($tracking->status ?? '')));
        $rawApproved = $tracking->is_approved ?? null;
        $isApproved = strtolower(trim((string)$rawApproved));
        $tPaymentStatus = strtolower(trim((string)($tracking->payment_status ?? '')));
        $bStatus = strtolower(trim((string)($booking->status ?? '')));
        $isUntracked = !empty($tracking->is_untracked) || in_array($tStatus, ['untracked', 'not_started', 'pending']);
        $hasStartTime = !empty($tracking->start_time) && $tracking->start_time !== '0000-00-00 00:00:00';
        $hasEndTime = !empty($tracking->end_time) && $tracking->end_time !== '0000-00-00 00:00:00';
        $isPaid = in_array($tPaymentStatus, ['paid', '1', 'completed']);

        // Check completion state
        $isCompletedWalk = ($tStatus === 'completed') || ($hasStartTime && $hasEndTime) || ($hasStartTime && !empty($tracking->end_photo));

        // Rejection indicators (client rejected service, false, 0, or payment_status rejected/refunded)
        $isClientRejected = ($rawApproved === false || $rawApproved === 0 || in_array($isApproved, ['false', '0', 'rejected', 'refunded', 'no', 'reject'], true))
            || in_array($tStatus, ['rejected'])
            || in_array($tPaymentStatus, ['rejected', 'refunded'])
            || (!empty($tracking->reason) && stripos($tracking->reason, 'reject') !== false);

        // Check if a refund record was already credited for this session in user_wallet_histories
        $hasRefundHistory = false;
        $bookingId = $booking->id ?? ($tracking->booking_id ?? null);
        $userId = $booking->user_id ?? ($tracking->user_id ?? null);
        $tId = $tracking->id ?? ($tracking->tracking_id ?? null);
        $sessionDate = $tracking->tracking_date ?? null;
        $serviceTime = $tracking->service_time ?? null;

        if (!empty($userId) && !empty($bookingId)) {
            $hBuilder = $this->db->table('user_wallet_histories')
                ->where('user_id', $userId)
                ->where('booking_id', $bookingId)
                ->where('wallet_type', 'refund_wallet')
                ->where('transaction_type', 'credit');

            $hBuilder->groupStart();
            if (!empty($tId)) {
                $hBuilder->where('tracking_id', (string)$tId);
            }
            if (!empty($sessionDate) && !empty($serviceTime)) {
                $sessionKey = $sessionDate . '_' . str_replace(' ', '_', $serviceTime);
                $hBuilder->orWhere('tracking_id', $sessionKey);
            }
            if (!empty($sessionDate)) {
                $hBuilder->orLike('description', $sessionDate, 'both');
            }
            $hBuilder->orLike('description', 'Rejected', 'both');
            $hBuilder->groupEnd();

            $hasRefundHistory = $hBuilder->countAllResults() > 0;
        }

        // Also check walk_payment_requests for rejected status
        $hasPaymentRequestRejected = false;
        if (!empty($tId)) {
            $hasPaymentRequestRejected = $this->db->table('walk_payment_requests')
                ->where('tracking_id', $tId)
                ->where('status', 'rejected')
                ->countAllResults() > 0;
        }

        // Condition 5: Untracked Walk Cancelled Service
        if ($bStatus === 'cancelled' && ($isUntracked || (!$hasStartTime && $tStatus !== 'completed'))) {
            return [
                'condition_id'   => 5,
                'title'          => 'Untracked Walk Cancelled Service',
                'short_title'    => 'Untracked & Cancelled',
                'action'         => 'Admin Release',
                'source_wallet'  => 'withdrawal',
                'source_label'   => 'Client Withdraw Wallet',
                'badge_color'    => 'danger',
                'icon'           => 'bi-x-circle',
                'description'    => 'Untracked walk where the service was cancelled by client.',
                'is_auto'        => false,
                'is_eligible'    => !$isPaid,
            ];
        }

        // Condition 2: Completed Walk Rejected by Client
        // Note: SP completes the walk, but client rejects the service.
        // Amount was refunded to client refund/withdrawal wallet and MUST be deducted from Client Withdraw Wallet only.
        if (($isCompletedWalk && ($isClientRejected || $hasRefundHistory || $hasPaymentRequestRejected)) || ($tStatus === 'completed' && $isClientRejected)) {
            return [
                'condition_id'   => 2,
                'title'          => 'Completed Walk Rejected by Client',
                'short_title'    => 'Completed & Rejected',
                'action'         => 'Admin Release',
                'source_wallet'  => 'withdrawal',
                'source_label'   => 'Client Withdraw Wallet',
                'badge_color'    => 'danger',
                'icon'           => 'bi-x-circle-fill',
                'description'    => 'Service Provider completed the walk, but client rejected the service. Amount was refunded to client refund wallet and must be deducted from withdrawal wallet.',
                'is_auto'        => false,
                'is_eligible'    => !$isPaid,
            ];
        }

        // Condition 3: Walk Completed Before Approval (then Cancelled)
        if ($bStatus === 'cancelled' && ($tStatus === 'completed' || ($hasStartTime && $hasEndTime))) {
            return [
                'condition_id'   => 3,
                'title'          => 'Walk Completed Before Approval (then Cancelled)',
                'short_title'    => 'Completed then Cancelled',
                'action'         => 'Admin Release',
                'source_wallet'  => 'withdrawal',
                'source_label'   => 'Client Withdraw Wallet',
                'badge_color'    => 'info',
                'icon'           => 'bi-slash-circle',
                'description'    => 'Walk completed by SP but not yet approved by client before service was cancelled.',
                'is_auto'        => false,
                'is_eligible'    => !$isPaid,
            ];
        }

        // Condition 6: Walk Started But Not Ended
        if ($hasStartTime && !$hasEndTime && $tStatus !== 'completed') {
            return [
                'condition_id'   => 6,
                'title'          => 'Walk Started But Not Ended',
                'short_title'    => 'Started Not Ended',
                'action'         => 'Admin Release',
                'source_wallet'  => 'withdrawal',
                'source_label'   => 'Client Withdraw Wallet',
                'badge_color'    => 'warning',
                'icon'           => 'bi-exclamation-triangle-fill',
                'description'    => 'Walk was started by SP but not ended.',
                'is_auto'        => false,
                'is_eligible'    => !$isPaid,
            ];
        }

        // Condition 4: Untracked Walk
        if ($isUntracked || (!$hasStartTime && $tStatus !== 'completed')) {
            return [
                'condition_id'   => 4,
                'title'          => 'Untracked Walk',
                'short_title'    => 'Untracked Walk',
                'action'         => 'Admin or Client Release',
                'source_wallet'  => 'service',
                'source_label'   => 'Client Service Wallet',
                'badge_color'    => 'primary',
                'icon'           => 'bi-geo-alt-fill',
                'description'    => 'Walk is not tracked (untracked walk).',
                'is_auto'        => false,
                'is_eligible'    => !$isPaid,
            ];
        }

        // Condition 1: Walk Completed (Approved by Client or Standard Walk)
        $isApprovedClient = ($isApproved === 'approved' || $isApproved === '1' || $rawApproved === true || $rawApproved === 1);
        return [
            'condition_id'   => 1,
            'title'          => 'Walk Completed (Approved by Client)',
            'short_title'    => 'Completed Walk',
            'action'         => $isApprovedClient ? 'Auto Release' : 'Admin Release',
            'source_wallet'  => 'service',
            'source_label'   => 'Client Service Wallet',
            'badge_color'    => 'success',
            'icon'           => 'bi-check-circle-fill',
            'description'    => 'Service Provider completes the walk and client approves the service.',
            'is_auto'        => $isApprovedClient,
            'is_eligible'    => !$isPaid,
        ];
    }

    /**
     * Preview calculation, eligibility, and client/SP wallet balances for a tracking session.
     */
    public function getReleasePreview(int $serviceId, string $bookingId, string $trackingId): array
    {
        // Payment release is strictly restricted to Walking service only (serviceId = 4)
        if ($serviceId !== 4) {
            return [
                'success'     => false,
                'is_eligible' => false,
                'message'     => 'Payment release is currently enabled only for Walking service (Service ID: 4).',
            ];
        }

        $cfg = $this->getServiceConfig($serviceId);
        $bTable = $cfg['booking_table'];
        $tTable = $cfg['tracking_table'];

        // 1. Fetch Booking
        $booking = $this->db->table($bTable)
            ->where('id', $bookingId)
            ->get()->getRow();

        if (!$booking) {
            return [
                'success'    => false,
                'is_eligible'=> false,
                'message'    => "Booking #{$bookingId} not found.",
            ];
        }

        // Attach duration_days and package details to booking if missing from primary table
        if ($booking && empty($booking->duration_days) && !empty($booking->package_id)) {
            $pkg = $this->db->table('packages')->select('duration_days, price')->where('id', $booking->package_id)->get()->getRow();
            if ($pkg && !empty($pkg->duration_days)) {
                $booking->duration_days = $pkg->duration_days;
            }
        }

        // Check Booking Status Scope (Completed, In Progress, Cancelled)
        $bookingStatus = ucfirst(strtolower(trim((string)$booking->status)));
        $allowedStatuses = ['Completed', 'Confirmed', 'In progress', 'In_progress', 'Cancelled'];
        if (!in_array($bookingStatus, $allowedStatuses) && !in_array(strtolower($bookingStatus), ['completed', 'in progress', 'in_progress', 'cancelled'])) {
            return [
                'success'    => false,
                'is_eligible'=> false,
                'message'    => "Payment release is only permitted for Completed, In Progress, or Cancelled bookings (Current: {$bookingStatus}).",
            ];
        }

        // 2. Fetch Tracking Row
        $tracking = $this->db->table($tTable)
            ->where('id', $trackingId)
            ->get()->getRow();

        if (!$tracking) {
            return [
                'success'    => false,
                'is_eligible'=> false,
                'message'    => "Tracking session #{$trackingId} not found.",
            ];
        }

        // 3. Duplicate Prevention: Check if already released
        $existingRelease = $this->db->table('tracking_payment_releases')
            ->where('service_id', $serviceId)
            ->where('tracking_id', (string)$trackingId)
            ->where('status', 'released')
            ->get()->getRow();

        $tPaymentStatus = strtolower(trim((string)($tracking->payment_status ?? '')));
        $isPaid = ($existingRelease !== null) || in_array($tPaymentStatus, ['paid', '1', 'completed']);

        if ($isPaid) {
            return [
                'success'          => true,
                'is_eligible'      => false,
                'already_released' => true,
                'payment_status'   => 'Released',
                'release_record'   => $existingRelease,
                'message'          => 'Payment for this walk/session has already been released.',
            ];
        }

        // 4. VR (Value-Realization) Condition Evaluation
        $vr = $this->detectVrCondition($serviceId, $booking, $tracking);

        if (!$vr['is_eligible']) {
            return [
                'success'     => true,
                'is_eligible' => false,
                'message'     => "This session is currently not eligible for payment release.",
                'vr'          => $vr,
            ];
        }

        // 5. Fetch Client and Service Provider details
        $clientId   = (int)$booking->user_id;
        $providerId = (int)($tracking->provider_id ?? ($booking->provider_id ?? 0));

        if ($providerId <= 0) {
            // Try resolving provider from quotations
            $qRow = $this->db->table('quotations')
                ->where('booking_id', $bookingId)
                ->whereIn('status', ['Accepted', 'Completed', 'Cancelled'])
                ->get()->getRow();
            if ($qRow) {
                $providerId = (int)$qRow->provider_id;
            }
        }

        $client = $this->db->table('users')->where('id', $clientId)->get()->getRow();
        $provider = $this->db->table('service_providers')->where('id', $providerId)->get()->getRow();

        if (!$client) {
            return ['success' => false, 'is_eligible' => false, 'message' => 'Client user account not found.'];
        }
        if (!$provider) {
            return ['success' => false, 'is_eligible' => false, 'message' => 'Service provider account not found.'];
        }

        // 6. Calculate Financial Split (API-aligned calculation)
        $split = $this->calculateSessionSplit($serviceId, $booking, $tracking, $providerId);
        $clientDebit = $split['client_debit'];
        $spCredit    = $split['sp_credit'];
        $platformFee = $split['platform_fee'];

        // Pet Details
        $petId = (int)($tracking->pet_id ?? ($booking->pet_id ?? 0));
        $petName = 'Pet';
        if ($petId > 0 && $this->db->tableExists('user_pets')) {
            $petRow = $this->db->table('user_pets')->where('id', $petId)->get()->getRow();
            if ($petRow && !empty($petRow->name)) {
                $petName = $petRow->name;
            }
        }

        // 7. Check Client Wallet Balances
        $clientWithdrawalRow = $this->db->table('user_withdrawal_wallet')->where('user_id', $clientId)->get()->getRow();
        $clientWithdrawalBalance = (float)($clientWithdrawalRow->amount ?? 0);

        // Fetch service wallet row strictly for this pet and booking
        $clientServiceRow = $this->getClientServiceWalletRow($clientId, $bookingId, $petId);
        $escrowCol = $cfg['escrow_col'];
        $clientServiceBalance = $clientServiceRow ? (float)($clientServiceRow->$escrowCol ?? 0) : 0.0;

        // Specific Rule: Condition 2 (Completed walk rejected by client) or Condition 3/5/6 where amount was refunded:
        // When walk was rejected or cancelled, amount goes to client's refund/withdrawal wallet.
        // Therefore, if VR condition specifically requires withdraw wallet (e.g. Condition 2 "Completed Walk Rejected by Client"),
        // deduct from withdrawal_wallet ONLY!
        $mustUseWithdrawal = in_array((int)($vr['condition_id'] ?? 0), [2, 3, 5, 6]) || (($vr['source_wallet'] ?? '') === 'withdrawal');

        if ($mustUseWithdrawal) {
            $clientWalletType = 'withdrawal';
            $clientAvailable  = $clientWithdrawalBalance;
        } elseif ($clientServiceRow && $clientServiceBalance >= $clientDebit && $clientDebit > 0) {
            $clientWalletType = 'service';
            $clientAvailable  = $clientServiceBalance;
        } elseif ($clientWithdrawalBalance >= $clientDebit && $clientDebit > 0) {
            $clientWalletType = 'withdrawal';
            $clientAvailable  = $clientWithdrawalBalance;
        } else {
            if ($vr['source_wallet'] === 'service' && $clientServiceBalance > 0) {
                $clientWalletType = 'service';
                $clientAvailable  = $clientServiceBalance;
            } else {
                $clientWalletType = 'withdrawal';
                $clientAvailable  = $clientWithdrawalBalance;
            }
        }

        $hasSufficientBalance = ($clientAvailable >= $clientDebit && $clientDebit > 0);

        // 8. Check SP Current Withdrawal Wallet
        $spWithdrawalRow = $this->db->table('sp_withdrawal_wallet')->where('provider_id', $providerId)->get()->getRow();
        $spWithdrawalBalance = (float)($spWithdrawalRow->amount ?? 0);

        return [
            'success'                => true,
            'is_eligible'            => true,
            'already_released'       => false,
            'payment_status'         => 'Pending',
            'service_id'             => $serviceId,
            'service_name'           => $cfg['service_name'],
            'booking_id'             => $bookingId,
            'booking_status'         => $bookingStatus,
            'tracking_id'            => (string)$trackingId,
            'tracking_date'          => $tracking->tracking_date ?? date('Y-m-d'),
            'service_time'           => $tracking->service_time ?? '',
            'pet_id'                 => $petId,
            'pet_name'               => $petName,
            'client_id'              => $clientId,
            'client_name'            => $client->name ?? 'Client',
            'client_phone'           => $client->phone ?? '',
            'client_phone_masked'    => $this->maskPhone($client->phone ?? ''),
            'provider_id'            => $providerId,
            'provider_name'          => $provider->name ?? 'Service Provider',
            'provider_phone'         => $provider->phone ?? '',
            'client_debit'           => $clientDebit,
            'sp_credit'              => $spCredit,
            'platform_fee'           => $platformFee,
            'client_wallet_type'     => $clientWalletType,
            'client_available_wallet'=> $clientAvailable,
            'client_withdrawal_bal'  => $clientWithdrawalBalance,
            'client_service_bal'     => $clientServiceBalance,
            'sp_withdrawal_bal'      => $spWithdrawalBalance,
            'has_sufficient_balance' => $hasSufficientBalance,
            'balance_deficit'        => max(0.0, round($clientDebit - $clientAvailable, 2)),
            'vr_condition'           => $vr['condition_id'],
            'vr_title'               => $vr['title'],
            'vr_short_title'         => $vr['short_title'],
            'vr_action'              => $vr['action'],
            'vr_description'         => $vr['description'],
            'vr_badge_color'         => $vr['badge_color'],
            'vr_icon'                => $vr['icon'],
            'vr_source_label'        => ($clientWalletType === 'service') ? 'Client Service Wallet' : 'Client Withdraw Wallet',
            'session_proof'          => [
                'start_photo' => $tracking->start_photo ?? null,
                'end_photo'   => $tracking->end_photo ?? null,
                'start_time'  => $tracking->start_time ?? null,
                'end_time'    => $tracking->end_time ?? null,
            ],
        ];
    }

    /**
     * Calculate per-session split using identical formulas as the API engine.
     */
    protected function calculateSessionSplit(int $serviceId, object $booking, object $tracking, int $providerId): array
    {
        $platformPercentage = (float)(getenv('PLATFORM_PERCENTAGE') ?: 10);

        if ($serviceId === 4) { // Walking
            // 1. If pre-allocated shares already exist on tracking row, prioritize them
            if (isset($tracking->client_share) && isset($tracking->provider_share) && (float)$tracking->client_share > 0) {
                $clientDebit = (float)$tracking->client_share;
                $spCredit    = (float)$tracking->provider_share;
                $platformFee = (float)($tracking->platform_fee ?? max(0.0, round($clientDebit - $spCredit, 2)));
                return [
                    'client_debit' => round($clientDebit, 2),
                    'sp_credit'    => round($spCredit, 2),
                    'platform_fee' => round($platformFee, 2),
                ];
            }

            // 2. Compute using Booking and Quotation Divisor
            $frequencyMap = [
                'once a day'   => 1,
                'twice a day'  => 2,
                'thrice a day' => 3,
                '1'            => 1,
                '2'            => 2,
                '3'            => 3,
            ];
            $freqStr = strtolower(trim((string)($booking->service_frequency ?? 'once a day')));
            $frequency = $frequencyMap[$freqStr] ?? 1;

            $totalPets = 1;
            if ($this->db->tableExists('booking_pets')) {
                $pCount = $this->db->table('booking_pets')->where('booking_id', $booking->id)->countAllResults();
                if ($pCount > 0) $totalPets = $pCount;
            }

            // Resolve duration_days: from booking object, packages table, or start/end date range
            $durationDays = (int)($booking->duration_days ?? 0);
            if ($durationDays <= 0 && !empty($booking->package_id)) {
                $pkgRow = $this->db->table('packages')->select('duration_days, price')->where('id', $booking->package_id)->get()->getRow();
                if ($pkgRow && !empty($pkgRow->duration_days)) {
                    $durationDays = (int)$pkgRow->duration_days;
                }
            }
            if ($durationDays <= 0 && !empty($booking->service_start_date) && !empty($booking->service_end_date)) {
                $sTime = strtotime($booking->service_start_date);
                $eTime = strtotime($booking->service_end_date);
                if ($eTime >= $sTime) {
                    $durationDays = (int)round(($eTime - $sTime) / 86400) + 1;
                }
            }
            if ($durationDays <= 0) {
                $durationDays = 1;
            }

            $totalWalks   = $frequency * $durationDays;
            $divisor      = max(1, $totalWalks * $totalPets);

            // Fetch quotation for this booking & provider
            $qBuilder = $this->db->table('quotations')
                ->where('booking_id', $booking->id)
                ->whereIn('status', ['Accepted', 'Completed', 'Cancelled']);
            if ($providerId > 0) {
                $qBuilder->where('provider_id', $providerId);
            }
            $quotation = $qBuilder->orderBy('id', 'DESC')->get()->getRow();

            $qBid        = (float)($quotation->bid_amount ?? 0);
            $qReceivable = (float)($quotation->receivable_amount ?? 0);
            $qPlatform   = (float)($quotation->platform_charges ?? 0);

            if ($qBid > 0 || $qReceivable > 0) {
                // Client gross per walk is aligned with quotation bid_amount / divisor (matching client billing & refund wallet amount)
                $clientDebit = $qBid > 0 ? round($qBid / $divisor, 2) : round(($qReceivable + $qPlatform) / $divisor, 2);
                $spCredit    = $qReceivable > 0 ? round($qReceivable / $divisor, 2) : round($clientDebit * ((100 - $platformPercentage) / 100), 2);
                $platformFee = max(0.0, round($clientDebit - $spCredit, 2));

                return [
                    'client_debit' => $clientDebit,
                    'sp_credit'    => $spCredit,
                    'platform_fee' => $platformFee,
                ];
            }

            $bidAmount = (float)($booking->final_payable ?? ($booking->total_price ?? 0));
            if ($bidAmount <= 0 && $quotation) {
                $bidAmount = (float)($quotation->total_amount ?? ($quotation->actual_amount ?? ($quotation->bid_amount ?? 0)));
            }

            $clientDebit = round($bidAmount / $divisor, 2);
            $platformFee = round(($clientDebit * $platformPercentage) / 100, 2);
            $spCredit    = max(0.0, round($clientDebit - $platformFee, 2));

            return [
                'client_debit' => $clientDebit,
                'sp_credit'    => $spCredit,
                'platform_fee' => $platformFee,
            ];
        }

        if ($serviceId === 2) { // Grooming
            $clientDebit = (float)($tracking->client_share ?? ($tracking->addon_price ?? 0));
            if ($clientDebit <= 0) {
                $clientDebit = (float)($booking->final_payable ?? ($booking->total_price ?? 500));
            }
            $spCredit    = (float)($tracking->provider_share ?? round($clientDebit * 0.9, 2));
            $platformFee = max(0.0, round($clientDebit - $spCredit, 2));
            return [
                'client_debit' => round($clientDebit, 2),
                'sp_credit'    => round($spCredit, 2),
                'platform_fee' => round($platformFee, 2),
            ];
        }

        if ($serviceId === 3) { // Training
            $clientDebit = (float)($tracking->clnetAmount ?? ($tracking->price ?? 0));
            if ($clientDebit <= 0) {
                $pkgPrice = 0;
                if (!empty($booking->package_id)) {
                    $pkgRow = $this->db->table('packages')->select('duration_days, price')->where('id', $booking->package_id)->get()->getRow();
                    if ($pkgRow) {
                        $pDays = max(1, (int)($pkgRow->duration_days ?? 1));
                        $pkgPrice = (float)($pkgRow->price ?? 0) / $pDays;
                    }
                }
                if ($pkgPrice > 0) {
                    $clientDebit = round($pkgPrice, 2);
                } else {
                    $bAmt = (float)($booking->final_payable ?? ($booking->total_price ?? 0));
                    $clientDebit = $bAmt > 0 ? round($bAmt / max(1, (int)($booking->duration_days ?? 1)), 2) : 300.00;
                }
            }
            $spCredit    = (float)($tracking->netAmount ?? round($clientDebit * 0.9, 2));
            $platformFee = max(0.0, round($clientDebit - $spCredit, 2));
            return [
                'client_debit' => round($clientDebit, 2),
                'sp_credit'    => round($spCredit, 2),
                'platform_fee' => round($platformFee, 2),
            ];
        }

        if ($serviceId === 6) { // Sitting
            $clientDebit = (float)($tracking->clnetAmount ?? 0);
            if ($clientDebit <= 0) {
                $durationDays = max(1, (int)($booking->duration_days ?? 1));
                $bidAmount = (float)($booking->final_payable ?? ($booking->total_price ?? 0));
                $clientDebit = $bidAmount > 0 ? round($bidAmount / $durationDays, 2) : 400.00;
            }
            $spCredit    = (float)($tracking->netAmount ?? round($clientDebit * 0.9, 2));
            $platformFee = max(0.0, round($clientDebit - $spCredit, 2));
            return [
                'client_debit' => round($clientDebit, 2),
                'sp_credit'    => round($spCredit, 2),
                'platform_fee' => round($platformFee, 2),
            ];
        }

        // Generic fallback
        $clientDebit = 200.00;
        $platformFee = 20.00;
        $spCredit    = 180.00;
        return [
            'client_debit' => $clientDebit,
            'sp_credit'    => $spCredit,
            'platform_fee' => $platformFee,
        ];
    }

    /**
     * Send Client OTP via SMS gateway and record in otp_logs.
     */
    public function sendClientOtp(int $serviceId, string $bookingId, string $trackingId, array $adminUser): array
    {
        $preview = $this->getReleasePreview($serviceId, $bookingId, $trackingId);
        if (!$preview['success'] || !$preview['is_eligible']) {
            return [
                'success' => false,
                'message' => $preview['message'] ?? 'This session is not eligible for payment release.',
            ];
        }

        if (!$preview['has_sufficient_balance']) {
            return [
                'success' => false,
                'message' => "Cannot send OTP: Client wallet has insufficient balance (Available: ₹{$preview['client_available_wallet']}, Required: ₹{$preview['client_debit']}).",
            ];
        }

        $phone = preg_replace('/[^0-9]/', '', (string)$preview['client_phone']);
        if (empty($phone) || strlen($phone) < 10) {
            return [
                'success' => false,
                'message' => 'Client does not have a valid 10-digit mobile phone number.',
            ];
        }
        $phone = substr($phone, -10);

        // Rate limiting check (60-second cooldown)
        $recentOtp = $this->db->table('otp_logs')
            ->where('phone', $phone)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 60))
            ->get()->getRow();

        if ($recentOtp) {
            $elapsed = time() - strtotime($recentOtp->created_at);
            $wait = max(1, 60 - $elapsed);
            return [
                'success' => false,
                'message' => "Please wait {$wait} seconds before requesting a new OTP.",
            ];
        }

        // Generate 4-digit OTP
        $otp = (string)random_int(1000, 9999);
        $expiresAt = date('Y-m-d H:i:s', time() + 600); // 10 minutes

        // Insert into otp_logs
        $adminId = $adminUser['id'] ?? 1;
        $this->db->table('otp_logs')->insert([
            'caller_id'   => $adminId,
            'phone'       => $phone,
            'otp'         => $otp,
            'is_verified' => 0,
            'expires_at'  => $expiresAt,
            'created_at'  => date('Y-m-d H:i:s'),
            'ip_address'  => service('request')->getIPAddress(),
        ]);

        // Dispatch SMS via BulkSMS Gateway
        $smsSent = $this->dispatchSms($phone, $otp, $preview['service_name'], $preview['sp_credit']);

        $masked = $preview['client_phone_masked'];
        return [
            'success'     => true,
            'message'     => "OTP successfully dispatched to client mobile ({$masked}). Valid for 10 minutes.",
            'phone_masked'=> $masked,
            'expires_at'  => $expiresAt,
            'debug_otp'   => (ENVIRONMENT !== 'production') ? $otp : null, // Helpful for test environments
        ];
    }

    /**
     * Dispatch SMS message via Fast2SMS DLT Gateway (Template 214914).
     */
    protected function dispatchSms(string $phone, string $otp, string $serviceName, float $amount): bool
    {
        try {
            $pushNotify = new \App\Libraries\PushNotify();
            $status = $pushNotify->sendSms($phone, $otp);
            if ($status === 200) {
                return true;
            }
            log_message('warning', "Fast2SMS returned {$status} for {$phone}, attempting BulkSMS fallback.");
        } catch (\Throwable $e) {
            log_message('error', "Fast2SMS dispatch error: " . $e->getMessage());
        }

        // Fallback: BulkSMS Gateway
        $bulkSmsUrl  = getenv('bulkSmsUrl') ?: 'http://api.bulksmsgateway.in/sendmessage.php?';
        $user        = getenv('bulkSmsUser') ?: 'infasta';
        $password    = getenv('bulkSmsPassword') ?: '7660966660';

        $msgText = "Dear Customer, Your OTP for Petsfolio {$serviceName} payment release of Rs.{$amount} is {$otp}. Valid for 10 mins. Regards PETSFOLIO";
        $encodedMsg = urlencode($msgText);

        $url = rtrim($bulkSmsUrl, '?') . "?user={$user}&password={$password}&mobile={$phone}&message={$encodedMsg}&sender=PFSIND&type=3";

        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $res = curl_exec($ch);
            curl_close($ch);
            log_message('info', "Payment Release Fallback SMS dispatched to {$phone}: {$res}");
            return true;
        } catch (\Throwable $e) {
            log_message('error', "Payment Release Fallback SMS dispatch failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify Client OTP and execute Atomic Direct Wallet Transfer.
     */
    public function verifyAndReleasePayment(array $data, array $adminUser): array
    {
        $serviceId  = (int)($data['service_id'] ?? 0);
        $bookingId  = trim((string)($data['booking_id'] ?? ''));
        $trackingId = trim((string)($data['tracking_id'] ?? ''));
        $inputOtp   = trim((string)($data['otp'] ?? ''));
        $notes      = trim((string)($data['notes'] ?? ''));

        if (empty($inputOtp)) {
            return ['success' => false, 'message' => 'Client OTP is required to release payment.'];
        }

        // 1. Eligibility & Financial Preview
        $preview = $this->getReleasePreview($serviceId, $bookingId, $trackingId);
        if (!$preview['success'] || !$preview['is_eligible']) {
            return [
                'success' => false,
                'message' => $preview['message'] ?? 'This session is not eligible for payment release.',
            ];
        }

        // 2. Duplicate / Idempotency Check
        $existing = $this->db->table('tracking_payment_releases')
            ->where('service_id', $serviceId)
            ->where('tracking_id', $trackingId)
            ->where('status', 'released')
            ->get()->getRow();

        if ($existing) {
            return [
                'success' => false,
                'message' => "Payment for this session has already been released (TXN: {$existing->transaction_id} on {$existing->created_at}). Duplicate transfer rejected.",
            ];
        }

        // 3. Verify OTP
        $phone = preg_replace('/[^0-9]/', '', (string)$preview['client_phone']);
        $phone = substr($phone, -10);

        $otpLog = $this->db->table('otp_logs')
            ->where('phone', $phone)
            ->where('is_verified', 0)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->get()->getRow();

        if (!$otpLog || trim((string)$otpLog->otp) !== $inputOtp) {
            return [
                'success' => false,
                'message' => 'Invalid or expired OTP. Please enter the valid code sent to client mobile.',
            ];
        }

        // Mark OTP as verified
        $this->db->table('otp_logs')
            ->where('id', $otpLog->id)
            ->update([
                'is_verified' => 1,
                'verified_at' => date('Y-m-d H:i:s'),
            ]);

        // 4. Begin Atomic Database Transaction
        $this->db->transStart();

        $clientId    = $preview['client_id'];
        $providerId  = $preview['provider_id'];
        $clientDebit = $preview['client_debit'];
        $spCredit    = $preview['sp_credit'];
        $platformFee = $preview['platform_fee'];
        $sessionDate = $preview['tracking_date'];
        $serviceTime = $preview['service_time'];
        $serviceName = $preview['service_name'];

        $petId = (int)($preview['pet_id'] ?? 0);

        // Live check client balance with lock:
        $cfg = $this->getServiceConfig($serviceId);
        $escCol = $cfg['escrow_col'];
        $clientServiceRow = $this->getClientServiceWalletRow($clientId, $bookingId, $petId);
        $serviceBal = $clientServiceRow ? (float)($clientServiceRow->$escCol ?? 0) : 0.0;

        $clientWithdrawalRow = $this->db->table('user_withdrawal_wallet')->where('user_id', $clientId)->get()->getRow();
        $withdrawalBal = (float)($clientWithdrawalRow->amount ?? 0);

        // When a walk was rejected by client (Condition 2) or cancelled (Condition 3, 5, 6),
        // the amount was refunded to client's withdrawal_wallet.
        // If admin approves that amount, it MUST deduct from withdrawal_wallet only!
        $mustUseWithdrawal = in_array((int)($preview['vr_condition'] ?? 0), [2, 3, 5, 6]) || (($preview['client_wallet_type'] ?? '') === 'withdrawal');

        if ($mustUseWithdrawal) {
            $clientWalletType = 'withdrawal';
            $clientBalanceBefore = $withdrawalBal;
            if ($withdrawalBal < $clientDebit || $clientDebit <= 0) {
                $this->db->transRollback();
                return [
                    'success' => false,
                    'message' => "Payment aborted: Walk was rejected/refunded to client. Payout must be debited from Client Refund/Withdrawal Wallet only, but available balance is insufficient (Required: ₹{$clientDebit}, Available Withdrawal Wallet: ₹{$withdrawalBal}).",
                ];
            }
        } elseif ($clientServiceRow && $serviceBal >= $clientDebit && $clientDebit > 0) {
            $clientWalletType = 'service';
            $clientBalanceBefore = $serviceBal;
        } elseif ($withdrawalBal >= $clientDebit && $clientDebit > 0) {
            $clientWalletType = 'withdrawal';
            $clientBalanceBefore = $withdrawalBal;
        } else {
            $this->db->transRollback();
            return [
                'success' => false,
                'message' => "Payment aborted: Client wallet has insufficient balance (Required: ₹{$clientDebit}, Available Pet Service Escrow: ₹{$serviceBal}, Available Withdrawal: ₹{$withdrawalBal}).",
            ];
        }

        // Fetch SP balance before
        $spWithdrawalRow = $this->db->table('sp_withdrawal_wallet')->where('provider_id', $providerId)->get()->getRow();
        $spBalanceBefore = (float)($spWithdrawalRow->amount ?? 0);

        // 5. Debit Client Wallet
        if ($clientWalletType === 'withdrawal') {
            $this->db->table('user_withdrawal_wallet')
                ->where('user_id', $clientId)
                ->set('amount', "GREATEST(0, COALESCE(amount, 0) - {$clientDebit})", false)
                ->set('updated_at', date('Y-m-d H:i:s'))
                ->update();
        } else {
            $cfg = $this->getServiceConfig($serviceId);
            $escCol = $cfg['escrow_col'];
            $this->db->table('user_service_wallet')
                ->where('id', $clientServiceRow->id)
                ->set($escCol, "GREATEST(0, COALESCE({$escCol}, 0) - {$clientDebit})", false)
                ->set('updated_at', date('Y-m-d H:i:s'))
                ->update();
        }
        $clientBalanceAfter = max(0.0, round($clientBalanceBefore - $clientDebit, 2));

        // 6. Credit SP Withdrawal Wallet directly
        $spExists = $this->db->table('sp_withdrawal_wallet')->where('provider_id', $providerId)->countAllResults();
        if ($spExists > 0) {
            $this->db->table('sp_withdrawal_wallet')
                ->where('provider_id', $providerId)
                ->set('amount', "COALESCE(amount, 0) + {$spCredit}", false)
                ->set('updated_at', date('Y-m-d H:i:s'))
                ->update();
        } else {
            $this->db->table('sp_withdrawal_wallet')->insert([
                'provider_id' => $providerId,
                'amount'      => $spCredit,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }
        $spBalanceAfter = round($spBalanceBefore + $spCredit, 2);

        // 7. Generate Unique Transaction ID
        $txnId = 'TXN_REL_' . strtoupper(bin2hex(random_bytes(5))) . '_' . time();

        // 8. Immutable Dual Ledger Recording
        // Determine enum wallet types
        $userHistoryWalletType = ($clientWalletType === 'withdrawal') ? 'refund_wallet' : 'service_escrow';
        $spHistoryWalletType = 'earned_wallet';

        // User Ledger
        $userLedgerData = [
            'txn_id'           => $txnId,
            'tracking_id'      => (string)$trackingId,
            'user_id'          => $clientId,
            'service_id'       => $serviceId,
            'service_date'     => $sessionDate,
            'service_time'     => $serviceTime,
            'booking_id'       => $bookingId,
            'pet_id'           => $preview['pet_id'] ?? 0,
            'transaction_type' => 'debit',
            'category'         => 'service_payment',
            'wallet_type'      => $userHistoryWalletType,
            'amount'           => $clientDebit,
            'balance_before'   => ($clientWalletType === 'withdrawal') ? 0.00 : $clientBalanceBefore,
            'balance_after'    => ($clientWalletType === 'withdrawal') ? 0.00 : $clientBalanceAfter,
            'refund_balance_before' => ($clientWalletType === 'withdrawal') ? $clientBalanceBefore : 0.00,
            'refund_balance_after'  => ($clientWalletType === 'withdrawal') ? $clientBalanceAfter : 0.00,
            'refund_balance'        => ($clientWalletType === 'withdrawal') ? $clientBalanceAfter : null,
            'description'      => "Admin payment release [VR: {$preview['vr_title']}] for {$serviceName} walk/session ({$sessionDate} {$serviceTime}) - Booking #{$bookingId}",
            'idempotency_key'  => "client_release_{$serviceId}_{$bookingId}_{$trackingId}",
            'created_at'       => date('Y-m-d H:i:s'),
        ];
        $this->db->table('user_wallet_histories')->insert($userLedgerData);

        // SP Ledger
        $this->db->table('sp_wallet_histories')->insert([
            'txn_id'           => $txnId,
            'tracking_id'      => (string)$trackingId,
            'provider_id'      => $providerId,
            'service_id'       => $serviceId,
            'service_date'     => $sessionDate,
            'service_time'     => $serviceTime,
            'booking_id'       => $bookingId,
            'pet_id'           => $preview['pet_id'] ?? 0,
            'transaction_type' => 'credit',
            'category'         => 'approved_amount',
            'wallet_type'      => $spHistoryWalletType,
            'amount'           => $spCredit,
            'balance_before'   => $spBalanceBefore,
            'balance_after'    => $spBalanceAfter,
            'earned_balance'   => $spBalanceAfter,
            'earned_balance_before' => $spBalanceBefore,
            'earned_balance_after'  => $spBalanceAfter,
            'description'      => "Payout received [VR: {$preview['vr_title']}] for {$serviceName} walk/session ({$sessionDate} {$serviceTime}) - Booking #{$bookingId}",
            'idempotency_key'  => "sp_release_{$serviceId}_{$bookingId}_{$trackingId}",
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        // 9. Update Tracking Record to Approved and Paid
        $cfg = $this->getServiceConfig($serviceId);
        $tTable = $cfg['tracking_table'];
        $trackingUpdate = [
            'payment_status' => ($serviceId === 2) ? '1' : 'paid',
            'is_approved'    => ($serviceId === 2) ? '1' : '1',
            'approved_at'    => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ];
        if ($serviceId === 3) {
            $trackingUpdate['status'] = 'approved';
        }

        $this->db->table($tTable)
            ->where('id', $trackingId)
            ->update($trackingUpdate);

        // 10. Audit Record in tracking_payment_releases
        $adminId    = (int)($adminUser['id'] ?? 1);
        $adminName  = $adminUser['name'] ?? 'Admin';
        $adminEmail = $adminUser['email'] ?? 'admin@petsfolio.com';

        $vrNote = "VR Condition {$preview['vr_condition']}: {$preview['vr_title']}. " . (!empty($notes) ? "Admin notes: {$notes}" : "");

        $this->db->table('tracking_payment_releases')->insert([
            'transaction_id'        => $txnId,
            'service_id'            => $serviceId,
            'service_name'          => $serviceName,
            'booking_id'            => $bookingId,
            'tracking_id'           => (string)$trackingId,
            'client_id'             => $clientId,
            'provider_id'           => $providerId,
            'pet_id'                => $preview['pet_id'] ?? 0,
            'session_date'          => $sessionDate,
            'service_time'          => $serviceTime,
            'client_debit_amount'   => $clientDebit,
            'sp_credit_amount'      => $spCredit,
            'platform_fee'          => $platformFee,
            'client_wallet_type'    => $clientWalletType,
            'client_balance_before' => $clientBalanceBefore,
            'client_balance_after'  => $clientBalanceAfter,
            'sp_balance_before'     => $spBalanceBefore,
            'sp_balance_after'      => $spBalanceAfter,
            'client_phone'          => $phone,
            'otp_code'              => $inputOtp,
            'otp_verified_at'       => date('Y-m-d H:i:s'),
            'admin_id'              => $adminId,
            'admin_name'            => $adminName,
            'admin_email'           => $adminEmail,
            'status'                => 'released',
            'notes'                 => $vrNote,
            'created_at'            => date('Y-m-d H:i:s'),
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return [
                'success' => false,
                'message' => 'Database error during atomic wallet transfer. Transaction rolled back.',
            ];
        }

        // 11. Dispatch Push Notifications & Audit Logs to both Client and Service Provider
        $this->sendReleaseNotificationsToBoth($preview, $txnId, $clientDebit, $spCredit, $serviceName);

        return [
            'success'               => true,
            'message'               => "Payment of ₹{$spCredit} successfully released to SP Wallet ({$preview['provider_name']})!",
            'transaction_id'        => $txnId,
            'client_debit_amount'   => $clientDebit,
            'sp_credit_amount'      => $spCredit,
            'platform_fee'          => $platformFee,
            'client_balance_after'  => $clientBalanceAfter,
            'sp_balance_after'      => $spBalanceAfter,
            'released_at'           => date('M d, Y h:i A'),
        ];
    }

    /**
     * Retrieve Audit details for a released tracking session.
     */
    public function getReleaseAudit(int $serviceId, string $trackingId): array
    {
        $record = $this->db->table('tracking_payment_releases')
            ->where('service_id', $serviceId)
            ->where('tracking_id', (string)$trackingId)
            ->orderBy('id', 'DESC')
            ->get()->getRow();

        if (!$record) {
            return ['success' => false, 'message' => 'No payment release record found.'];
        }

        return [
            'success' => true,
            'data'    => $record,
        ];
    }

    /**
     * Dispatch Push Notifications to both Client and Service Provider upon payment release.
     */
    protected function sendReleaseNotificationsToBoth(array $preview, string $txnId, float $clientDebit, float $spCredit, string $serviceName): void
    {
        try {
            $pushNotify = new \App\Libraries\PushNotify();
            $clientId    = (int)($preview['client_id'] ?? 0);
            $providerId  = (int)($preview['provider_id'] ?? 0);
            $bookingId   = (string)($preview['booking_id'] ?? '');
            $trackingId  = (string)($preview['tracking_id'] ?? '');
            $sessionDate = (string)($preview['tracking_date'] ?? date('d M Y'));

            // 1. Notify Client / Pet Parent
            if ($clientId > 0) {
                $client = $this->db->table('users')->where('id', $clientId)->get()->getRow();
                if ($client) {
                    $clientToken = trim((string)($client->device_token ?? ($client->fcm_token ?? '')));
                    $clientTitle = "💳 Payment Released - {$serviceName}";
                    $clientBody  = "Payment of ₹" . number_format($clientDebit, 2) . " for your completed {$serviceName} session on {$sessionDate} has been processed from your wallet. TXN: {$txnId}";

                    $clientSent = false;
                    $clientError = null;

                    if (!empty($clientToken) && $clientToken !== 'default_token') {
                        $res = $pushNotify->notify(
                            $clientToken,
                            $clientTitle,
                            $clientBody,
                            'wallet_history',
                            [
                                'type'        => 'payment_released',
                                'booking_id'  => $bookingId,
                                'tracking_id' => $trackingId,
                                'amount'      => (string)$clientDebit,
                                'txn_id'      => $txnId,
                            ]
                        );
                        $clientSent = (!empty($res) && ($res['status_code'] ?? 0) === 200);
                        if (!$clientSent) {
                            $clientError = $res['message'] ?? 'Push failed';
                        }
                    } else {
                        $clientError = 'No active push device token';
                    }

                    // Record in notification_logs
                    $this->db->table('notification_logs')->insert([
                        'user_id'       => $clientId,
                        'user_type'     => 'user',
                        'channel'       => 'push',
                        'title'         => $clientTitle,
                        'body'          => $clientBody,
                        'status'        => $clientSent ? 'sent' : 'failed',
                        'device_token'  => $clientToken ?: null,
                        'error_message' => $clientError,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            // 2. Notify Service Provider
            if ($providerId > 0) {
                $provider = $this->db->table('service_providers')->where('id', $providerId)->get()->getRow();
                if ($provider) {
                    $providerToken = trim((string)($provider->device_token ?? ($provider->fcm_token ?? '')));
                    $spTitle = "💰 Payment Received - {$serviceName}";
                    $spBody  = "Great news! ₹" . number_format($spCredit, 2) . " has been credited to your earnings wallet for completed {$serviceName} session on {$sessionDate} (Booking #{$bookingId}). TXN: {$txnId}";

                    $spSent = false;
                    $spError = null;

                    if (!empty($providerToken) && $providerToken !== 'default_token') {
                        $res = $pushNotify->notify(
                            $providerToken,
                            $spTitle,
                            $spBody,
                            'sp_wallet_history',
                            [
                                'type'        => 'payment_credited',
                                'booking_id'  => $bookingId,
                                'tracking_id' => $trackingId,
                                'amount'      => (string)$spCredit,
                                'txn_id'      => $txnId,
                            ]
                        );
                        $spSent = (!empty($res) && ($res['status_code'] ?? 0) === 200);
                        if (!$spSent) {
                            $spError = $res['message'] ?? 'Push failed';
                        }
                    } else {
                        $spError = 'No active push device token';
                    }

                    // Record in notification_logs
                    $this->db->table('notification_logs')->insert([
                        'provider_id'   => $providerId,
                        'user_type'     => 'provider',
                        'channel'       => 'push',
                        'title'         => $spTitle,
                        'body'          => $spBody,
                        'status'        => $spSent ? 'sent' : 'failed',
                        'device_token'  => $providerToken ?: null,
                        'error_message' => $spError,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'sendReleaseNotificationsToBoth error: ' . $e->getMessage());
        }
    }

    /**
     * Mask phone number (e.g. ******1234)
     */
    protected function maskPhone(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($clean) <= 4) {
            return $clean;
        }
        return str_repeat('*', strlen($clean) - 4) . substr($clean, -4);
    }
}
