<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\AIAnalyst\BusinessDictionary;

class TagBookingRootCauses extends BaseCommand
{
    protected $group       = 'Analytics';
    protected $name        = 'analytics:tag-root-causes';
    protected $description = 'Tags Cancelled, Halted, and Deleted bookings with standardized root_cause_code and evidence from quotations, dispatch, transactions, audit logs, and call analysis.';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        CLI::write('--- TAGGING BOOKING ROOT CAUSES START ---', 'yellow');

        $sql = "
            SELECT
                b.booking_id,
                b.service_type,
                b.status,
                COALESCE(b.is_deleted, 0) AS is_deleted,
                b.cancel_reason,
                b.total_amount,
                b.city,
                b.service_start_date,
                b.created_at,
                b.updated_at,
                COALESCE(q.quote_count, 0) AS quote_count,
                q.min_bid,
                tx.tx_status,
                tx.tx_failure_reason,
                dl.status AS dispatch_status,
                dl.current_batch AS dispatch_batch,
                al.action AS audit_action,
                al.description AS audit_desc,
                ca.summary AS call_summary,
                ca.off_platform_payment,
                ca.outside_service_request,
                ca.refund_requested
            FROM v_bookings_overview b
            LEFT JOIN (
                SELECT booking_id, COUNT(*) AS quote_count, MIN(bid_amount) AS min_bid
                FROM quotations
                GROUP BY booking_id
            ) q ON q.booking_id = b.booking_id
            LEFT JOIN (
                SELECT booking_id, MAX(status) AS tx_status, MAX(failure_reason) AS tx_failure_reason
                FROM transactions
                WHERE UPPER(status) IN ('FAILED', 'USER_DROPPED', 'CANCELLED')
                GROUP BY booking_id
            ) tx ON tx.booking_id = b.booking_id
            LEFT JOIN (
                SELECT CAST(booking_id AS CHAR) AS bid, MAX(status) AS status, MAX(current_batch) AS current_batch
                FROM booking_dispatch_logs
                GROUP BY booking_id
            ) dl ON dl.bid = b.booking_id
            LEFT JOIN (
                SELECT CAST(entity_id AS CHAR) AS eid, MAX(action) AS action, MAX(description) AS description
                FROM audit_logs
                WHERE entity_type LIKE '%book%' AND action IN ('cancel', 'delete')
                GROUP BY entity_id
            ) al ON al.eid = b.booking_id
            LEFT JOIN (
                SELECT CAST(cr.booking_id AS CHAR) AS bid,
                       MAX(ca2.summary) AS summary,
                       MAX(ca2.off_platform_payment) AS off_platform_payment,
                       MAX(ca2.outside_service_request) AS outside_service_request,
                       MAX(ca2.refund_requested) AS refund_requested
                FROM call_recordings cr
                JOIN call_analysis ca2 ON ca2.recording_id = cr.id
                WHERE cr.booking_id IS NOT NULL
                GROUP BY cr.booking_id
            ) ca ON ca.bid = b.booking_id
            WHERE LOWER(b.status) IN ('cancelled', 'halted', 'onhold', 'terminated', 'failed')
               OR b.is_deleted = 1
        ";

        $rows = $db->query($sql)->getResultArray();
        $tagged = 0;
        $now = date('Y-m-d H:i:s');

        $batchData = [];
        foreach ($rows as $r) {
            $diag = self::classifyRow($r);
            $batchData[] = [
                'booking_id'          => (string)$r['booking_id'],
                'service_type'        => (string)$r['service_type'],
                'booking_status'      => (string)($r['status'] ?? 'Unknown'),
                'is_deleted'          => (int)($r['is_deleted'] ?? 0),
                'root_cause_code'     => $diag['code'],
                'root_cause_category' => $diag['category'],
                'confidence_score'    => $diag['confidence'],
                'quote_count'         => (int)($r['quote_count'] ?? 0),
                'evidence_summary'    => mb_substr($diag['evidence'], 0, 495),
                'city'                => !empty($r['city']) ? mb_substr((string)$r['city'], 0, 115) : null,
                'total_amount'        => (float)($r['total_amount'] ?? 0),
                'tagged_at'           => $now,
            ];
            $tagged++;
        }

        if (!empty($batchData)) {
            foreach (array_chunk($batchData, 250) as $chunk) {
                $values = [];
                foreach ($chunk as $item) {
                    $values[] = "("
                        . $db->escape($item['booking_id']) . ","
                        . $db->escape($item['service_type']) . ","
                        . $db->escape($item['booking_status']) . ","
                        . $item['is_deleted'] . ","
                        . $db->escape($item['root_cause_code']) . ","
                        . $db->escape($item['root_cause_category']) . ","
                        . $item['confidence_score'] . ","
                        . $item['quote_count'] . ","
                        . $db->escape($item['evidence_summary']) . ","
                        . $db->escape($item['city']) . ","
                        . $item['total_amount'] . ","
                        . $db->escape($item['tagged_at'])
                        . ")";
                }
                $insertSql = "INSERT INTO booking_root_cause_tags
                    (booking_id, service_type, booking_status, is_deleted, root_cause_code, root_cause_category, confidence_score, quote_count, evidence_summary, city, total_amount, tagged_at)
                    VALUES " . implode(',', $values) . "
                    ON DUPLICATE KEY UPDATE
                        booking_status = VALUES(booking_status),
                        is_deleted = VALUES(is_deleted),
                        root_cause_code = VALUES(root_cause_code),
                        root_cause_category = VALUES(root_cause_category),
                        confidence_score = VALUES(confidence_score),
                        quote_count = VALUES(quote_count),
                        evidence_summary = VALUES(evidence_summary),
                        city = VALUES(city),
                        total_amount = VALUES(total_amount),
                        tagged_at = VALUES(tagged_at)";
                $db->query($insertSql);
            }
        }

        CLI::write("Tagged {$tagged} bookings successfully.", 'green');
    }

    public static function classifyRow(array $r): array
    {
        $status      = strtolower(trim((string)($r['status'] ?? '')));
        $isDeleted   = (int)($r['is_deleted'] ?? 0) === 1;
        $rawReason   = trim((string)($r['cancel_reason'] ?? ''));
        $callSummary = trim((string)($r['call_summary'] ?? ''));
        $auditDesc   = trim((string)($r['audit_desc'] ?? ''));
        $quotes      = (int)($r['quote_count'] ?? 0);
        $txStatus    = strtoupper(trim((string)($r['tx_status'] ?? '')));
        $txFail      = trim((string)($r['tx_failure_reason'] ?? ''));
        $combinedTxt = strtolower($rawReason . ' ' . $callSummary . ' ' . $auditDesc);

        if ((int)($r['off_platform_payment'] ?? 0) === 1 || (int)($r['outside_service_request'] ?? 0) === 1) {
            return [
                'code'       => 'OFF_PLATFORM_LEAKAGE',
                'category'   => 'policy_violation',
                'confidence' => 95,
                'evidence'   => 'Call analysis flagged off-platform payment or outside-service request.',
            ];
        }

        if ($rawReason !== '') {
            $code = BusinessDictionary::standardizeCancelReason($rawReason);
            $cat  = match ($code) {
                'PRICE_TOO_HIGH', 'NO_PROVIDER_AVAILABLE', 'SERVICE_NOT_REQUIRED' => ($code === 'NO_PROVIDER_AVAILABLE' ? 'supply' : 'demand_pricing'),
                'PAYMENT_FAILED' => 'payment',
                'SP_NO_SHOW', 'PROVIDER_NO_SHOW', 'PROVIDER_CANCELLED' => 'sp_no_show',
                'DUPLICATE_OR_TEST', 'ADMIN_CANCELLED' => 'operational',
                default => 'client_change',
            };
            return [
                'code'       => $code,
                'category'   => $cat,
                'confidence' => 92,
                'evidence'   => "Cancel reason: {$rawReason}",
            ];
        }

        if ($txStatus !== '') {
            return [
                'code'       => 'PAYMENT_FAILED_OR_DROPPED',
                'category'   => 'payment',
                'confidence' => 90,
                'evidence'   => "Transaction {$txStatus}" . ($txFail !== '' ? ": {$txFail}" : ''),
            ];
        }

        if ($callSummary !== '') {
            if (str_contains($combinedTxt, 'price') || str_contains($combinedTxt, 'cost') || str_contains($combinedTxt, 'expensive') || str_contains($combinedTxt, 'budget')) {
                return ['code' => 'PRICE_TOO_HIGH', 'category' => 'demand_pricing', 'confidence' => 85, 'evidence' => 'Call summary indicates price/budget concern.'];
            }
            if (str_contains($combinedTxt, 'no show') || str_contains($combinedTxt, 'not come') || str_contains($combinedTxt, 'did not arrive') || str_contains($combinedTxt, 'late')) {
                return ['code' => 'SP_NO_SHOW_OR_DELAY', 'category' => 'sp_no_show', 'confidence' => 88, 'evidence' => 'Call summary indicates SP non-attendance or delay.'];
            }
            if (str_contains($combinedTxt, 'no sp') || str_contains($combinedTxt, 'no walker') || str_contains($combinedTxt, 'no provider') || str_contains($combinedTxt, 'unavailable')) {
                return ['code' => 'ZERO_QUOTES_NO_SUPPLY', 'category' => 'supply', 'confidence' => 85, 'evidence' => 'Call summary indicates provider unavailability.'];
            }
        }

        if ($isDeleted) {
            if (str_contains($combinedTxt, 'test') || str_contains($combinedTxt, 'duplicate') || str_contains($combinedTxt, 'dummy')) {
                return ['code' => 'DUPLICATE_OR_TEST_BOOKING', 'category' => 'operational', 'confidence' => 90, 'evidence' => $auditDesc ?: 'Deleted as duplicate/test booking.'];
            }
            return [
                'code'       => $quotes === 0 ? 'DELETED_NO_QUOTES_OR_ABANDONED' : 'DELETED_AFTER_QUOTES',
                'category'   => $quotes === 0 ? 'supply' : 'operational',
                'confidence' => 75,
                'evidence'   => $auditDesc !== '' ? "Audit: {$auditDesc}" : "Booking deleted ({$quotes} quotes received).",
            ];
        }

        if ($status === 'halted' || $status === 'onhold') {
            if ($quotes === 0) {
                return [
                    'code'       => 'ZERO_QUOTES_NO_SUPPLY',
                    'category'   => 'supply',
                    'confidence' => 88,
                    'evidence'   => 'Halted with 0 provider quotations submitted before start date.',
                ];
            }
            return [
                'code'       => 'QUOTES_RECEIVED_CLIENT_DID_NOT_PAY',
                'category'   => 'demand_pricing',
                'confidence' => 85,
                'evidence'   => "Received {$quotes} quotation(s), but client did not complete payment/confirmation.",
            ];
        }

        return [
            'code'       => $quotes === 0 ? 'CANCELLED_NO_QUOTES' : 'CANCELLED_UNSPECIFIED',
            'category'   => $quotes === 0 ? 'supply' : 'unknown',
            'confidence' => 65,
            'evidence'   => "Status: {$status}, Quotes: {$quotes}",
        ];
    }
}
