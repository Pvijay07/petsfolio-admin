<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * AnalyticsWebhookController
 * 
 * Provides real-time event-driven webhook endpoints for:
 * 1. Salesbuster CRM Lead events (POST /webhook/analytics/crm-lead)
 * 2. Ad Platform Performance & Spend updates (POST /webhook/analytics/ad-performance)
 * 3. Webhook Health Check (GET /webhook/analytics/health)
 * 
 * Replaces periodic 10-minute polling with instantaneous 0-second real-time ingestion.
 */
class AnalyticsWebhookController extends ResourceController
{
    protected \PDO $pdo;
    protected string $secretToken;

    public function __construct()
    {
        $envHost = '127.0.0.1';
        $envDb   = 'petsfolio_live';
        $envUser = 'petsfolio_liveuser';
        $envPass = '=tAFt44cSi1';

        $this->pdo = new \PDO(
            "mysql:host={$envHost};dbname={$envDb};charset=utf8mb4",
            $envUser,
            $envPass,
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );

        $this->secretToken = env('ANALYTICS_WEBHOOK_SECRET') ?: 'petsfolio_crm_analytics_webhook_secret_2026';
    }

    /**
     * Webhook Authentication Guard
     */
    protected function authenticate(): bool
    {
        $headerSecret = $this->request->getHeaderLine('X-Webhook-Secret');
        if (empty($headerSecret)) {
            $authHeader = $this->request->getHeaderLine('Authorization');
            if (str_starts_with($authHeader, 'Bearer ')) {
                $headerSecret = substr($authHeader, 7);
            }
        }

        // Also allow ?secret= query param for test triggers
        if (empty($headerSecret)) {
            $headerSecret = $this->request->getGet('secret');
        }

        return !empty($headerSecret) && hash_equals($this->secretToken, $headerSecret);
    }

    /**
     * Log Webhook Execution
     */
    protected function logWebhook(string $eventType, string $payload, string $status, ?string $message = null): void
    {
        try {
            $ip = $this->request->getIPAddress();
            $stmt = $this->pdo->prepare("
                INSERT INTO analytics_webhook_logs (event_type, source_ip, payload, status, response_message, created_at)
                VALUES (:type, :ip, :payload, :status, :msg, NOW())
            ");
            $stmt->execute([
                ':type'    => $eventType,
                ':ip'      => $ip,
                ':payload' => substr($payload, 0, 50000),
                ':status'  => $status,
                ':msg'     => substr((string) $message, 0, 255),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Webhook Log Insert Error: ' . $e->getMessage());
        }
    }

    /**
     * Health check endpoint
     * GET /webhook/analytics/health
     */
    public function health(): ResponseInterface
    {
        return $this->response->setJSON([
            'status'    => true,
            'message'   => 'Analytics Webhook Service is active and operational',
            'server_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Real-time CRM Lead Ingestion Endpoint
     * POST /webhook/analytics/crm-lead
     */
    public function crmLead(): ResponseInterface
    {
        $rawPayload = (string) $this->request->getBody();

        if (!$this->authenticate()) {
            $this->logWebhook('crm_lead', $rawPayload, 'FAILED', 'Unauthorized - Invalid webhook secret');
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => false,
                'message' => 'Unauthorized: Invalid X-Webhook-Secret header',
            ]);
        }

        $data = json_decode($rawPayload, true);
        if (empty($data)) {
            $this->logWebhook('crm_lead', $rawPayload, 'FAILED', 'Empty or invalid JSON payload');
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => false,
                'message' => 'Invalid JSON body received',
            ]);
        }

        // Support both single lead object and wrapped format: {"event": "lead.created", "lead": {...}}
        $lead = $data['lead'] ?? $data;

        $leadId = (string) ($lead['crm_lead_id'] ?? $lead['_id'] ?? $lead['id'] ?? '');
        $rawPhone = (string) ($lead['phoneNormalized'] ?? $lead['phone'] ?? '');

        // Normalize 10-digit phone
        $digits = preg_replace('/\D/', '', $rawPhone);
        $phone  = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        if (empty($leadId) || strlen($phone) !== 10) {
            $this->logWebhook('crm_lead', $rawPayload, 'FAILED', "Invalid leadId ({$leadId}) or phone ({$phone})");
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => false,
                'message' => 'A valid lead ID and 10-digit phone number are required',
                'lead_id' => $leadId,
                'phone'   => $phone,
            ]);
        }

        $name   = !empty($lead['name']) ? trim((string)$lead['name']) : (!empty($lead['lead_name']) ? trim((string)$lead['lead_name']) : 'Lead ' . substr($phone, -4));
        $source = !empty($lead['source']) ? trim((string)$lead['source']) : 'Manual Entry';
        $status = !empty($lead['status']) ? trim((string)$lead['status']) : 'New';

        $createdAt = date('Y-m-d H:i:s');
        if (!empty($lead['created_at'])) {
            $createdAt = date('Y-m-d H:i:s', strtotime($lead['created_at']));
        } elseif (!empty($lead['createdAt'])) {
            $createdAt = date('Y-m-d H:i:s', strtotime($lead['createdAt']));
        }

        // Real-time lookup of Petsfolio registered user & bookings in MySQL
        $userStmt = $this->pdo->prepare("
            SELECT 
                u.id as user_id,
                u.created_at as registered_at,
                CASE WHEN u.device_token IS NOT NULL AND u.device_token != '' THEN 1 ELSE 0 END as has_app_installed,
                COUNT(b.booking_id) as total_jobs_posted,
                SUM(CASE WHEN b.status = 'Completed' THEN 1 ELSE 0 END) as total_jobs_completed,
                MIN(b.created_at) as first_job_at,
                SUM(CASE WHEN b.status = 'Completed' THEN COALESCE(b.total_amount, 0) ELSE 0 END) as total_revenue
            FROM users u
            LEFT JOIN v_bookings_overview b ON b.user_id = u.id AND (b.is_deleted = 0 OR b.is_deleted IS NULL)
            WHERE RIGHT(REGEXP_REPLACE(u.phone, '[^0-9]', ''), 10) = :phone
            GROUP BY u.id
            LIMIT 1
        ");
        $userStmt->execute([':phone' => $phone]);
        $matchedUser = $userStmt->fetch(\PDO::FETCH_ASSOC);

        $userId             = $matchedUser ? (int) $matchedUser['user_id'] : null;
        $isRegistered       = $matchedUser ? 1 : 0;
        $registeredAt       = $matchedUser && !empty($matchedUser['registered_at']) ? $matchedUser['registered_at'] : null;
        $hasAppInstalled    = $matchedUser ? (int) $matchedUser['has_app_installed'] : 0;
        $totalJobsPosted    = $matchedUser ? (int) $matchedUser['total_jobs_posted'] : 0;
        $hasJobPosted       = $totalJobsPosted > 0 ? 1 : 0;
        $firstJobAt         = $matchedUser && !empty($matchedUser['first_job_at']) ? $matchedUser['first_job_at'] : null;
        $totalJobsCompleted = $matchedUser ? (int) $matchedUser['total_jobs_completed'] : 0;
        $totalRevenue       = $matchedUser ? (float) $matchedUser['total_revenue'] : 0.00;

        // Resolve Campaign Matching
        $campaignId = null;
        if (!empty($lead['campaign_id'])) {
            if (is_numeric($lead['campaign_id'])) {
                $campaignId = (int) $lead['campaign_id'];
            } else {
                $cStmt = $this->pdo->prepare("SELECT id FROM ad_campaigns WHERE campaign_id_external = :ext OR campaign_name = :name LIMIT 1");
                $cStmt->execute([':ext' => $lead['campaign_id'], ':name' => $lead['campaign_id']]);
                $cRow = $cStmt->fetch(\PDO::FETCH_ASSOC);
                if ($cRow) $campaignId = (int) $cRow['id'];
            }
        } elseif (!empty($lead['tags']) && is_array($lead['tags'])) {
            foreach ($lead['tags'] as $t) {
                $cStmt = $this->pdo->prepare("SELECT id FROM ad_campaigns WHERE LOWER(campaign_id_external) = LOWER(:tag) OR LOWER(campaign_name) = LOWER(:tag) LIMIT 1");
                $cStmt->execute([':tag' => trim($t)]);
                $cRow = $cStmt->fetch(\PDO::FETCH_ASSOC);
                if ($cRow) {
                    $campaignId = (int) $cRow['id'];
                    break;
                }
            }
        }

        // Upsert into `analytics_crm_leads`
        $upsertSql = "
            INSERT INTO analytics_crm_leads (
                crm_lead_id, phone_clean, lead_name, source, campaign_id,
                crm_status, crm_created_at, user_id, is_registered, registered_at,
                has_app_installed, has_job_posted, first_job_at, total_jobs_posted,
                total_jobs_completed, total_revenue_generated, last_synced_at
            ) VALUES (
                :crm_lead_id, :phone_clean, :lead_name, :source, :campaign_id,
                :crm_status, :crm_created_at, :user_id, :is_registered, :registered_at,
                :has_app_installed, :has_job_posted, :first_job_at, :total_jobs_posted,
                :total_jobs_completed, :total_revenue_generated, NOW()
            ) ON DUPLICATE KEY UPDATE
                phone_clean = VALUES(phone_clean),
                lead_name = VALUES(lead_name),
                source = VALUES(source),
                campaign_id = COALESCE(VALUES(campaign_id), campaign_id),
                crm_status = VALUES(crm_status),
                user_id = VALUES(user_id),
                is_registered = VALUES(is_registered),
                registered_at = VALUES(registered_at),
                has_app_installed = VALUES(has_app_installed),
                has_job_posted = VALUES(has_job_posted),
                first_job_at = VALUES(first_job_at),
                total_jobs_posted = VALUES(total_jobs_posted),
                total_jobs_completed = VALUES(total_jobs_completed),
                total_revenue_generated = VALUES(total_revenue_generated),
                last_synced_at = NOW()
        ";

        $upsertStmt = $this->pdo->prepare($upsertSql);
        $upsertStmt->execute([
            ':crm_lead_id'             => $leadId,
            ':phone_clean'             => $phone,
            ':lead_name'               => substr($name, 0, 150),
            ':source'                  => substr($source, 0, 50),
            ':campaign_id'             => $campaignId,
            ':crm_status'              => substr($status, 0, 50),
            ':crm_created_at'          => $createdAt,
            ':user_id'                 => $userId,
            ':is_registered'           => $isRegistered,
            ':registered_at'           => $registeredAt,
            ':has_app_installed'       => $hasAppInstalled,
            ':has_job_posted'          => $hasJobPosted,
            ':first_job_at'            => $firstJobAt,
            ':total_jobs_posted'       => $totalJobsPosted,
            ':total_jobs_completed'    => $totalJobsCompleted,
            ':total_revenue_generated' => $totalRevenue,
        ]);

        $this->logWebhook('crm_lead', $rawPayload, 'PROCESSED', "Processed Lead {$leadId} (Phone: {$phone}, Reg: {$isRegistered}, App: {$hasAppInstalled}, Jobs: {$totalJobsPosted})");

        return $this->response->setJSON([
            'status'      => true,
            'message'     => 'Lead successfully synchronized and attributed in real-time',
            'lead_id'     => $leadId,
            'phone'       => $phone,
            'attribution' => [
                'user_id'           => $userId,
                'is_registered'     => (bool) $isRegistered,
                'has_app_installed' => (bool) $hasAppInstalled,
                'has_job_posted'    => (bool) $hasJobPosted,
                'total_jobs_posted' => $totalJobsPosted,
                'total_revenue'     => $totalRevenue,
                'campaign_id'       => $campaignId,
            ]
        ]);
    }

    /**
     * Real-time Ad Campaign Performance Ingestion Endpoint
     * POST /webhook/analytics/ad-performance
     */
    public function adPerformance(): ResponseInterface
    {
        $rawPayload = (string) $this->request->getBody();

        if (!$this->authenticate()) {
            $this->logWebhook('ad_performance', $rawPayload, 'FAILED', 'Unauthorized - Invalid webhook secret');
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => false,
                'message' => 'Unauthorized: Invalid X-Webhook-Secret header',
            ]);
        }

        $data = json_decode($rawPayload, true);
        if (empty($data)) {
            $this->logWebhook('ad_performance', $rawPayload, 'FAILED', 'Empty or invalid JSON payload');
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => false,
                'message' => 'Invalid JSON body received',
            ]);
        }

        // Support array of metrics or single metric
        $items = isset($data[0]) ? $data : ($data['metrics'] ?? [$data]);

        $processed = 0;
        foreach ($items as $item) {
            $campaignKey = $item['campaign_id'] ?? $item['campaign_id_external'] ?? $item['campaign_name'] ?? null;
            $date = $item['metric_date'] ?? $item['date'] ?? date('Y-m-d');

            if (empty($campaignKey)) continue;

            // Resolve Campaign ID
            $cStmt = $this->pdo->prepare("SELECT id FROM ad_campaigns WHERE id = :id_num OR campaign_id_external = :ext OR campaign_name = :name LIMIT 1");
            $cStmt->execute([
                ':id_num' => is_numeric($campaignKey) ? (int)$campaignKey : 0,
                ':ext'    => $campaignKey,
                ':name'   => $campaignKey
            ]);
            $cRow = $cStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$cRow) {
                // Auto-create campaign master entry if missing
                $platform = $item['platform'] ?? 'Meta Ads';
                $name     = $item['campaign_name'] ?? $campaignKey;
                $createStmt = $this->pdo->prepare("
                    INSERT INTO ad_campaigns (campaign_id_external, campaign_name, platform, objective, status, start_date, created_at, updated_at)
                    VALUES (:ext, :name, :plat, :obj, 'ACTIVE', :sdate, NOW(), NOW())
                ");
                $createStmt->execute([
                    ':ext'   => $campaignKey,
                    ':name'  => $name,
                    ':plat'  => $platform,
                    ':obj'   => $item['objective'] ?? 'Lead Generation',
                    ':sdate' => $date
                ]);
                $campaignId = (int) $this->pdo->lastInsertId();
            } else {
                $campaignId = (int) $cRow['id'];
            }

            // Ingest Daily Metric
            $metricStmt = $this->pdo->prepare("
                INSERT INTO ad_campaign_metrics_daily (
                    campaign_id, metric_date, spend, impressions, reach, clicks, link_clicks, created_at
                ) VALUES (
                    :cid, :mdate, :spend, :impr, :reach, :clicks, :lcliks, NOW()
                ) ON DUPLICATE KEY UPDATE
                    spend = VALUES(spend),
                    impressions = VALUES(impressions),
                    reach = VALUES(reach),
                    clicks = VALUES(clicks),
                    link_clicks = VALUES(link_clicks)
            ");

            $metricStmt->execute([
                ':cid'    => $campaignId,
                ':mdate'  => $date,
                ':spend'  => (float) ($item['spend'] ?? 0.0),
                ':impr'   => (int) ($item['impressions'] ?? 0),
                ':reach'  => (int) ($item['reach'] ?? 0),
                ':clicks' => (int) ($item['clicks'] ?? 0),
                ':lcliks' => (int) ($item['link_clicks'] ?? 0),
            ]);

            $processed++;
        }

        $this->logWebhook('ad_performance', $rawPayload, 'PROCESSED', "Ingested {$processed} ad performance records");

        return $this->response->setJSON([
            'status'    => true,
            'message'   => "Successfully ingested {$processed} ad campaign performance records in real-time",
            'processed' => $processed,
        ]);
    }
}
