<?php

namespace App\Controllers\admin;

use App\Controllers\BaseController;
use App\Services\AnalyticsService;
use CodeIgniter\HTTP\ResponseInterface;

class AnalyticsController extends BaseController
{
    protected AnalyticsService $analytics;

    public function __construct()
    {
        $this->analytics = new AnalyticsService();
    }

    /**
     * Dedicated Analytics Dashboard page.
     */
    public function index()
    {
        // Auto-refresh Meta metrics in background if last sync is older than 30 minutes
        try {
            $metaService = new \App\Services\MetaMarketingApiService();
            $metaCfg = $metaService->getConfig();
            if (!empty($metaCfg['is_configured'])) {
                $lastSync = !empty($metaCfg['last_synced_at']) ? strtotime($metaCfg['last_synced_at']) : 0;
                if ((time() - $lastSync) > 1800) { // older than 30 mins
                    $metaService->syncFromMeta('maximum');
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Auto Meta sync failed in AnalyticsController: ' . $e->getMessage());
        }

        $period   = $this->request->getGet('period') ?: 'month';
        $from     = $this->request->getGet('from');
        $to       = $this->request->getGet('to');
        $platform = $this->request->getGet('platform') ?: 'all';

        $periods    = $this->analytics->resolvePeriods($period, $from, $to);
        $kpis       = $this->analytics->getExecutiveKPIs($periods, $platform);
        $funnel     = $this->analytics->getConversionFunnel($periods);
        $jobStatus  = $this->analytics->getJobStatusAnalytics($periods);
        $campaigns  = $this->analytics->getCampaignDetails($periods, $platform);
        $trends     = $this->analytics->getDailyTrends($periods, $platform);
        $campaignPerf = $this->analytics->getCampaignPerformanceData();
        $insights   = $this->analytics->getUnifiedInsights($kpis, $jobStatus);
        $channels   = $this->analytics->getChannelAcquisitionData($periods);
        $geo        = $this->analytics->getGeographicDistribution($periods);
        $channels   = $this->analytics->getChannelAcquisitionData($periods);
        $geo        = $this->analytics->getGeographicDistribution($periods);

        $data = [
            'financials'          => $this->analytics->getFinancialsData($periods),
            'title'                => 'Business & Ad Campaign Analytics',
            'period'               => $period,
            'periods'              => $periods,
            'platform'             => $platform,
            'kpis'                 => $kpis,
            'funnel'               => $funnel,
            'job_status'           => $jobStatus,
            'campaigns'            => $campaigns,
            'trends'               => $trends,
            'insights'             => $insights,
            'campaign_performance' => $campaignPerf,
            'period_comparisons'   => $this->analytics->getPeriodComparisons($platform),
            'initial_comparison'   => $this->analytics->compareSpecificPeriods('monthly', '2026-11', '2026-10', $platform),
            'channel_acquisition'  => $this->analytics->getChannelAcquisitionData($periods),
            'realtime_pulse'       => $this->analytics->getRealtimePulseData(),
            'geographic_distribution' => $this->analytics->getGeographicDistribution($periods),
            'cohort_retention'     => $this->analytics->getCohortRetentionData(),
            'analytics_periods'    => $periods,
            'analytics_kpis'       => $kpis,
            'analytics_funnel'     => $funnel,
            'analytics_job_status' => $jobStatus,
            'analytics_campaigns'  => $campaigns,
            'analytics_trends'     => $trends,
            'analytics_insights'   => $insights,
        ];

        return view('admin/analytics_dashboard', $data);
    }

    /**
     * Asynchronous JSON endpoint for date filters and platform dropdown.
     */
    public function comparePeriods(): ResponseInterface
    {
        $mode    = $this->request->getGet('mode') ?: 'monthly';
        $primary = $this->request->getGet('primary') ?: '2026-11';
        $compare = $this->request->getGet('compare') ?: '2026-10';

        $data = $this->analytics->compareSpecificPeriods($mode, $primary, $compare);

        return $this->response->setJSON([
            'status' => true,
            'data'   => $data,
        ]);
    }

    public function getData(): ResponseInterface
    {
        $period   = $this->request->getGet('period') ?: 'month';
        $from     = $this->request->getGet('from');
        $to       = $this->request->getGet('to');
        $platform = $this->request->getGet('platform') ?: 'all';
        $status   = $this->request->getGet('status') ?: 'all';

        $periods    = $this->analytics->resolvePeriods($period, $from, $to);
        $kpis       = $this->analytics->getExecutiveKPIs($periods, $platform);
        $funnel     = $this->analytics->getConversionFunnel($periods);
        $jobStatus  = $this->analytics->getJobStatusAnalytics($periods);
        $campaigns  = $this->analytics->getCampaignDetails($periods, $platform, $status);
        $trends     = $this->analytics->getDailyTrends($periods, $platform);
        $insights   = $this->analytics->getUnifiedInsights($kpis, $jobStatus);
        $channels   = $this->analytics->getChannelAcquisitionData($periods);
        $geo        = $this->analytics->getGeographicDistribution($periods);

        return $this->response->setJSON([
            'status'     => true,
            'period'     => $period,
            'periods'    => $periods,
            'kpis'       => $kpis,
            'funnel'     => $funnel,
            'job_status' => $jobStatus,
            'campaigns'  => $campaigns,
            'trends'     => $trends,
            'insights'   => $insights,
            'channel_acquisition' => $channels,
            'geographic_distribution' => $geo,
            'period_comparisons' => $this->analytics->getPeriodComparisons($platform),
            'financials' => $this->analytics->getFinancialsData($periods),
        ]);
    }

    /**
     * CSV Export of Campaign Performance details.
     */
    public function exportCampaigns()
    {
        $period   = $this->request->getGet('period') ?: 'month';
        $from     = $this->request->getGet('from');
        $to       = $this->request->getGet('to');
        $platform = $this->request->getGet('platform') ?: 'all';

        $periods   = $this->analytics->resolvePeriods($period, $from, $to);
        $campaigns = $this->analytics->getCampaignDetails($periods, $platform);

        $filename = 'Petsfolio_Campaign_Performance_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        fputcsv($output, [
            'Campaign Name',
            'External ID',
            'Platform',
            'Objective',
            'Status',
            'Ad Spend (INR)',
            'Impressions',
            'Clicks',
            'CTR (%)',
            'CPC (INR)',
            'CRM Leads',
            'App Installs',
            'Jobs Posted',
            'Revenue (INR)',
            'CAC (INR)',
            'ROAS (x)'
        ]);

        foreach ($campaigns as $c) {
            fputcsv($output, [
                $c['name'],
                $c['external_id'],
                $c['platform'],
                $c['objective'],
                $c['status'],
                $c['spend'],
                $c['impressions'],
                $c['clicks'],
                $c['ctr'] . '%',
                $c['cpc'],
                $c['crm_leads'],
                $c['app_installs'],
                $c['jobs_posted'],
                $c['revenue'],
                $c['cac'],
                $c['roas'] . 'x'
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Manual Trigger to Sync CRM Leads from Salesbuster MongoDB.
     */
    public function syncNow(): ResponseInterface
    {
        try {
            $command = new \App\Commands\SyncAnalytics(service('logger'), service('commands'));
            // Run sync
            ob_start();
            $command->run([]);
            $output = ob_get_clean();

            return $this->response->setJSON([
                'status'  => true,
                'message' => 'CRM Leads successfully synchronized from Salesbuster MongoDB.',
                'log'     => $output,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Sync failed: ' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }

    /**
     * Get Ad Campaign Performance Data (JSON for AJAX filtering)
     */
    public function getCampaignPerformance(): ResponseInterface
    {
        $filters = [
            'from_date' => $this->request->getGet('from_date'),
            'to_date'   => $this->request->getGet('to_date'),
            'source'    => $this->request->getGet('source'),
            'campaign'  => $this->request->getGet('campaign'),
            'keyword'   => $this->request->getGet('keyword'),
        ];

        $data = $this->analytics->getCampaignPerformanceData($filters);
        return $this->response->setJSON([
            'status' => true,
            'data'   => $data,
        ]);
    }

    /**
     * Add new Campaign Record
     */
    public function addCampaign(): ResponseInterface
    {
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        if (empty($input['campaign_name']) || empty($input['source'])) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => false,
                'message' => 'Campaign name and Advertising Source are required.'
            ]);
        }

        $id = $this->analytics->addCampaignRecord($input);
        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Campaign data record added successfully!',
            'id'      => $id
        ]);
    }

    /**
     * Delete a Campaign Record
     */
    public function deleteCampaign(): ResponseInterface
    {
        $id = (int) ($this->request->getPost('id') ?: $this->request->getGet('id'));
        if (!$id) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => false,
                'message' => 'Metric ID is required.'
            ]);
        }

        $this->analytics->deleteCampaignRecord($id);
        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Campaign record deleted successfully!'
        ]);
    }

    /**
     * Reset Demo Samples
     */
    public function resetSamples(): ResponseInterface
    {
        $this->analytics->resetSampleCampaigns();
        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Sample demo campaign data reset successfully!'
        ]);
    }

    /**
     * Clear all Campaign Records
     */
    public function clearCampaigns(): ResponseInterface
    {
        $this->analytics->clearAllCampaignRecords();
        return $this->response->setJSON([
            'status'  => true,
            'message' => 'All campaign data records cleared.'
        ]);
    }

    /**
     * Get Meta Marketing API status and configuration
     */
    public function metaStatus(): ResponseInterface
    {
        $metaService = new \App\Services\MetaMarketingApiService();
        $config = $metaService->getConfig();
        $test   = $config['is_configured'] ? $metaService->testConnection() : ['status' => false, 'message' => 'Meta credentials not configured.'];

        return $this->response->setJSON([
            'status'        => true,
            'is_configured' => $config['is_configured'],
            'ad_account_id' => $config['ad_account_id'],
            'account_name'  => $config['account_name'],
            'currency'      => $config['currency'],
            'last_synced_at'=> $config['last_synced_at'],
            'connection'    => $test,
        ]);
    }

    /**
     * Save Meta Marketing API credentials
     */
    public function metaSaveSettings(): ResponseInterface
    {
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $accId = trim($input['ad_account_id'] ?? '');
        $token = trim($input['access_token'] ?? '');
        $appId = trim($input['app_id'] ?? '');
        $secret= trim($input['app_secret'] ?? '');

        if (empty($accId) || empty($token)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => false,
                'message' => 'Both Meta Ad Account ID and Access Token are required.'
            ]);
        }

        $metaService = new \App\Services\MetaMarketingApiService();
        $test = $metaService->testConnection($token, $accId);

        if (!$test['status']) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => false,
                'message' => 'Connection test failed: ' . $test['message']
            ]);
        }

        $metaService->saveConfig($accId, $token, $appId, $secret, $test['account_name'] ?? null, $test['currency'] ?? 'INR');

        return $this->response->setJSON([
            'status'     => true,
            'message'    => 'Meta Ads credentials verified and saved successfully!',
            'connection' => $test
        ]);
    }

    /**
     * Trigger Live Sync from Meta Marketing API
     */
    public function metaSync(): ResponseInterface
    {
        $preset = $this->request->getGet('preset') ?: 'last_30d';
        $since  = $this->request->getGet('since');
        $until  = $this->request->getGet('until');

        $metaService = new \App\Services\MetaMarketingApiService();
        $res = $metaService->syncFromMeta($preset, $since, $until);

        if (!$res['status']) {
            return $this->response->setStatusCode(400)->setJSON($res);
        }

        return $this->response->setJSON($res);
    }
}
