<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * SyncAnalytics Command
 * 
 * Synchronizes Salesbuster CRM leads from MongoDB (`sb_tenant_petsfolio_dde346.leads`)
 * with Petsfolio MySQL (`users`, `v_bookings_overview`), computing:
 * - Registration match
 * - App download status (device_token)
 * - Job posting & completion attribution
 * - Revenue attribution
 * - Ad Campaign linking
 * 
 * Usage:
 *   php spark analytics:sync        (incremental sync)
 *   php spark analytics:sync --full (full backfill of all leads)
 */
class SyncAnalytics extends BaseCommand
{
    protected $group       = 'Analytics';
    protected $name        = 'analytics:sync';
    protected $description = 'Synchronizes Salesbuster CRM leads (MongoDB) into MySQL analytics_crm_leads.';
    protected $usage       = 'analytics:sync [options]';
    protected $options     = [
        '--full' => 'Run a full backfill of all historical leads instead of incremental.',
    ];

    public function run(array $params)
    {
        CLI::write('=== PETSFOLIO CRM & AD ANALYTICS SYNC START ===', 'yellow');

        $isFull = array_key_exists('full', $params) || in_array('--full', $params, true);
        $mongoUri = env('mongo.uri') ?: env('MONGODB_URI') ?: 'mongodb://crmuser:PetsfolioCRM%402026@127.0.0.1:27017/?authSource=admin';
        $dbName   = 'sb_tenant_petsfolio_dde346';

        // 1. Connect to MongoDB
        CLI::write('1. Connecting to MongoDB (' . $dbName . ')...', 'cyan');
        try {
            $manager = new \MongoDB\Driver\Manager($mongoUri);
        } catch (\Throwable $e) {
            CLI::error('MongoDB Connection Failed: ' . $e->getMessage());
            return;
        }

        // 2. Connect to MySQL via PDO / Database
        CLI::write('2. Preloading Petsfolio Users & Booking Metrics from MySQL...', 'cyan');
        $db = Database::connect();
        $pdo = $db->resultMode === false ? $db->connID : new \PDO(
            'mysql:host=' . ($db->hostname ?: 'localhost') . ';dbname=' . $db->database . ';charset=utf8mb4',
            $db->username,
            $db->password,
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );

        // Fetch user records indexed by clean 10-digit phone
        $userSql = "
            SELECT 
                u.id as user_id, 
                RIGHT(REGEXP_REPLACE(u.phone, '[^0-9]', ''), 10) as phone_clean,
                u.created_at as registered_at,
                CASE WHEN u.device_token IS NOT NULL AND u.device_token != '' THEN 1 ELSE 0 END as has_app_installed,
                COUNT(b.booking_id) as total_jobs_posted,
                SUM(CASE WHEN b.status = 'Completed' THEN 1 ELSE 0 END) as total_jobs_completed,
                MIN(b.created_at) as first_job_at,
                SUM(CASE WHEN b.status = 'Completed' THEN COALESCE(b.total_amount, 0) ELSE 0 END) as total_revenue
            FROM users u
            LEFT JOIN v_bookings_overview b ON b.user_id = u.id AND (b.is_deleted = 0 OR b.is_deleted IS NULL)
            WHERE u.phone IS NOT NULL AND u.phone != ''
            GROUP BY u.id
        ";

        $stmt = $pdo->query($userSql);
        $usersMap = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $p = $row['phone_clean'];
            if (strlen($p) === 10) {
                $usersMap[$p] = $row;
            }
        }
        CLI::write('   ✓ Loaded ' . number_format(count($usersMap)) . ' unique registered client profiles with booking stats.', 'green');

        // Fetch ad campaigns for matching
        $campaignsStmt = $pdo->query("SELECT id, campaign_id_external, campaign_name, platform FROM ad_campaigns");
        $campaigns = $campaignsStmt->fetchAll(\PDO::FETCH_ASSOC);
        $campaignMap = [];
        foreach ($campaigns as $camp) {
            $campaignMap[strtolower($camp['campaign_id_external'])] = $camp['id'];
            $campaignMap[strtolower($camp['campaign_name'])] = $camp['id'];
        }

        // Determine filter for MongoDB query
        $filter = [];
        if (!$isFull) {
            // Find max synced timestamp from MySQL
            $maxStmt = $pdo->query("SELECT MAX(crm_created_at) as max_date FROM analytics_crm_leads");
            $maxRow = $maxStmt->fetch(\PDO::FETCH_ASSOC);
            if (!empty($maxRow['max_date'])) {
                // Sync from 24 hours prior to handle updates
                $syncFrom = strtotime($maxRow['max_date'] . ' -24 hours');
                $filter = ['createdAt' => ['$gte' => new \MongoDB\BSON\UTCDateTime($syncFrom * 1000)]];
                CLI::write('   ℹ Incremental mode: Fetching leads modified since ' . date('Y-m-d H:i:s', $syncFrom), 'yellow');
            } else {
                CLI::write('   ℹ Table empty: Defaulting to full historical backfill.', 'yellow');
            }
        } else {
            CLI::write('   ℹ Full backfill mode requested.', 'yellow');
        }

        // 3. Query MongoDB leads
        CLI::write('3. Querying Salesbuster CRM collection `leads`...', 'cyan');
        $query = new \MongoDB\Driver\Query($filter, ['sort' => ['createdAt' => 1]]);
        try {
            $cursor = $manager->executeQuery($dbName . '.leads', $query);
        } catch (\Throwable $e) {
            CLI::error('Failed to query MongoDB collection: ' . $e->getMessage());
            return;
        }

        // 4. Batch Upsert into MySQL
        CLI::write('4. Processing and attributing CRM leads into MySQL...', 'cyan');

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

        $upsertStmt = $pdo->prepare($upsertSql);

        $totalProcessed = 0;
        $totalRegistered = 0;
        $totalAppInstalled = 0;
        $totalWithJobs = 0;

        $pdo->beginTransaction();

        foreach ($cursor as $doc) {
            $leadId = (string) $doc->_id;

            // Normalize phone
            $phone = $doc->phoneNormalized ?? '';
            if (empty($phone) && !empty($doc->phone)) {
                $digits = preg_replace('/\D/', '', (string) $doc->phone);
                $phone  = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
            }

            if (empty($phone) || strlen($phone) !== 10) {
                continue;
            }

            $name   = !empty($doc->name) ? trim((string) $doc->name) : 'Lead ' . substr($phone, -4);
            $source = !empty($doc->source) ? trim((string) $doc->source) : 'Manual Entry';
            $status = !empty($doc->status) ? trim((string) $doc->status) : 'New';

            // Parse createdAt
            $createdAt = date('Y-m-d H:i:s');
            if (!empty($doc->createdAt) && $doc->createdAt instanceof \MongoDB\BSON\UTCDateTime) {
                $createdAt = $doc->createdAt->toDateTime()->format('Y-m-d H:i:s');
            }

            // Campaign matching via tags or source
            $campaignId = null;
            if (!empty($doc->tags) && is_array($doc->tags)) {
                foreach ($doc->tags as $t) {
                    $cleanTag = strtolower(trim($t));
                    if (isset($campaignMap[$cleanTag])) {
                        $campaignId = $campaignMap[$cleanTag];
                        break;
                    }
                }
            }
            if ($campaignId === null && $source === 'Meta Ads' && isset($campaignMap['meta_ads_general'])) {
                $campaignId = $campaignMap['meta_ads_general'];
            }

            // Cross-match with Petsfolio MySQL user profile
            $matchedUser = $usersMap[$phone] ?? null;

            $userId             = $matchedUser ? (int) $matchedUser['user_id'] : null;
            $isRegistered       = $matchedUser ? 1 : 0;
            $registeredAt       = $matchedUser && !empty($matchedUser['registered_at']) ? $matchedUser['registered_at'] : null;
            $hasAppInstalled    = $matchedUser ? (int) $matchedUser['has_app_installed'] : 0;
            $totalJobsPosted    = $matchedUser ? (int) $matchedUser['total_jobs_posted'] : 0;
            $hasJobPosted       = $totalJobsPosted > 0 ? 1 : 0;
            $firstJobAt         = $matchedUser && !empty($matchedUser['first_job_at']) ? $matchedUser['first_job_at'] : null;
            $totalJobsCompleted = $matchedUser ? (int) $matchedUser['total_jobs_completed'] : 0;
            $totalRevenue       = $matchedUser ? (float) $matchedUser['total_revenue'] : 0.00;

            if ($isRegistered)      $totalRegistered++;
            if ($hasAppInstalled)   $totalAppInstalled++;
            if ($hasJobPosted)      $totalWithJobs++;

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

            $totalProcessed++;

            if ($totalProcessed % 500 === 0) {
                $pdo->commit();
                $pdo->beginTransaction();
                CLI::write("   → Synchronized {$totalProcessed} leads...", 'white');
            }
        }

        $pdo->commit();

        CLI::newLine();
        CLI::write('=== SYNC COMPLETED SUCCESSFULLY ===', 'green');
        CLI::write("Total Leads Processed:     " . number_format($totalProcessed), 'white');
        CLI::write("Registered Users Matched:   " . number_format($totalRegistered) . " (" . ($totalProcessed > 0 ? round(($totalRegistered / $totalProcessed) * 100, 1) : 0) . "%)", 'green');
        CLI::write("App Installs Matched:       " . number_format($totalAppInstalled) . " (" . ($totalProcessed > 0 ? round(($totalAppInstalled / $totalProcessed) * 100, 1) : 0) . "%)", 'green');
        CLI::write("Clients who Posted Jobs:    " . number_format($totalWithJobs) . " (" . ($totalProcessed > 0 ? round(($totalWithJobs / $totalProcessed) * 100, 1) : 0) . "%)", 'green');
    }
}
