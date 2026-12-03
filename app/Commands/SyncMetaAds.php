<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\MetaMarketingApiService;

class SyncMetaAds extends BaseCommand
{
    protected $group       = 'Analytics';
    protected $name        = 'meta:sync';
    protected $description = 'Synchronize Meta Ads Campaigns and Daily Performance Insights from Meta Graph API.';
    protected $usage       = 'meta:sync [preset] [options]';
    protected $arguments   = [
        'preset' => 'Date preset for insights (e.g. maximum, today, yesterday, last_7d, last_30d, last_90d). Defaults to maximum.',
    ];
    protected $options     = [
        '--preset' => 'Alternative way to specify date preset.',
    ];

    public function run(array $params)
    {
        $datePreset = $params[0] ?? $params['preset'] ?? CLI::getOption('preset') ?? 'maximum';
        CLI::write("[" . date('Y-m-d H:i:s') . "] === PETSFOLIO META ADS SYNC ENGINE ===", 'yellow');
        CLI::write("Date Preset: {$datePreset}", 'white');
        CLI::write("Connecting to Meta Marketing Graph API...", 'white');

        try {
            $service = new MetaMarketingApiService();
            $config = $service->getConfig();

            if (!$config['is_configured']) {
                CLI::error("Meta Credentials missing! Please configure META_ACCESS_TOKEN and META_AD_ACCOUNT_ID via admin dashboard or .env");
                return;
            }

            CLI::write("Ad Account ID: " . $config['ad_account_id'], 'cyan');

            $test = $service->testConnection();
            if (!$test['status']) {
                CLI::error("Connection Failed: " . $test['message']);
                return;
            }

            CLI::write("✓ Connected to Meta: " . ($test['account_name'] ?? 'Ad Account') . " (" . $test['currency'] . ")", 'green');
            CLI::write("Fetching Campaigns and Daily Insights from Meta ({$datePreset})...", 'white');

            $res = $service->syncFromMeta($datePreset);
            if ($res['status']) {
                CLI::write("✓ " . $res['message'], 'green');
                CLI::write("  Campaigns Synced: " . $res['campaigns_count'], 'white');
                CLI::write("  Metrics Synced:   " . $res['metrics_synced'], 'white');
                CLI::write("  Total Spend:      ₹" . number_format($res['total_spend'], 2), 'white');
                CLI::write("  Total Leads:      " . $res['total_leads'], 'white');
                CLI::write("  Total Converted:  " . $res['converted'], 'white');
            } else {
                CLI::error("Sync Error: " . $res['message']);
            }
        } catch (\Throwable $e) {
            CLI::error("Exception occurred: " . $e->getMessage());
        }
    }
}
