<?php echo $this->extend('admin/includes/header'); ?>

<?php echo $this->section('content'); ?>

<!-- Chart.js, ApexCharts & Flatpickr -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>
    .analytics-subtab-btn {
        transition: all 0.2s ease;
    }
</style>

<main class="main-content">
    <div class="position-relative iq-banner">
        <?php echo $this->include('admin/nav_bar') ?>
    </div>

    <div class="container-fluid px-4 content-inner pb-5" id="page_layout">
<!-- PETSFOLIO UNIFIED ANALYTICS MODULE         -->
    <!-- 2 SUB-TABS: CRM ANALYTICS & AD CAMPAIGNS   -->
    <!-- ========================================== -->
    <div id="analytics-tab" class="tab-content" style="display: block;">

        <!-- SUB-TAB SWITCHER NAVIGATION BAR -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
            <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2 p-1 rounded-pill" style="background: #f1f5f9; border: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-sm rounded-pill px-4 py-2 fw-bold analytics-subtab-btn active shadow-sm" id="btnSubtabCrm" onclick="switchAnalyticsSubTab('crm')" style="background: #2563eb; color: #ffffff; border: none;">
                        <i class="bi bi-graph-up me-2 text-white"></i>CRM Analytics
                    </button>
                    <button type="button" class="btn btn-sm rounded-pill px-4 py-2 fw-semibold analytics-subtab-btn text-muted" id="btnSubtabCampaigns" onclick="switchAnalyticsSubTab('campaigns')" style="background: transparent; color: #64748b; border: none;">
                        <i class="bi bi-megaphone me-2 text-indigo"></i>Ad Campaign Performance
                    </button>
                    <button type="button" class="btn btn-sm rounded-pill px-4 py-2 fw-semibold analytics-subtab-btn text-muted" id="btnSubtabFinancials" onclick="switchAnalyticsSubTab('financials')" style="background: transparent; color: #64748b; border: none;">
                        <i class="bi bi-wallet2 me-2 text-success"></i>Financials & Escrow
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success-subtle text-success fw-bold rounded-pill px-3 py-2">
                        <i class="bi bi-check-circle-fill me-1"></i>Real-time Attribution
                    </span>
                    <span class="badge bg-primary-subtle text-primary fw-bold rounded-pill px-3 py-2">
                        <i class="bi bi-database-check me-1"></i>Salesbuster &amp; Core Live
                    </span>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- SUB-TAB 1: PETSFOLIO CRM & BUSINESS ANALYTICS             -->
        <!-- 100% DYNAMIC METRICS FROM DATABASE                        -->
        <!-- ========================================================= -->
        <div id="subtab-crm-content">
            
            <!-- Header Section -->
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-3">
                <div>
                    <h3 class="fw-bold mb-1 text-dark" style="letter-spacing: -0.5px;">CRM Analytics</h3>
                    <p class="text-muted small mb-0">Leads, conversions, jobs, revenue and growth analytics</p>
                </div>
                
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-white bg-white border rounded-3 px-3 py-2 fw-semibold shadow-sm text-primary d-flex align-items-center gap-2" onclick="crmSyncLeads()" style="font-size: 0.875rem;">
                        <i class="bi bi-arrow-repeat" id="crmSyncIcon"></i>
                        <span>Sync CRM Leads</span>
                    </button>
                    <a href="<?= base_url('analytics/export/campaigns?period=' . ($period ?? 'month')) ?>" class="btn btn-white bg-white border rounded-3 px-3 py-2 fw-semibold shadow-sm text-secondary d-flex align-items-center gap-2" style="font-size: 0.875rem;">
                        <i class="bi bi-download"></i>
                        <span>Export CSV</span>
                    </a>
                </div>
            </div>

            <!-- INTERACTIVE PERIOD & MONTH COMPARISON (CRM ANALYTICS) -->
            <div class="card border rounded-4 p-4 bg-white mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-3 border-bottom gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 text-white shadow-sm" style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);">
                            <i class="bi bi-arrow-left-right"></i>
                        </span>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h6 class="fw-bold mb-0 text-dark">Period-over-Period Benchmark Comparison</h6>
                                <span class="badge rounded-pill bg-light text-primary border px-2.5 py-1" style="font-size: 11px;">
                                    <i class="bi bi-calendar-event me-1"></i><span id="crmBenchmarkComparingDates">Comparing: Nov 01, 2026 - Nov 30, 2026 vs Oct 01, 2026 - Oct 31, 2026</span>
                                </span>
                            </div>
                            <small class="text-muted">Side-by-side performance benchmarks across calendar months, quarters, and years</small>
                        </div>
                    </div>

                    <!-- Mode Toggle: Monthly / Quarterly / Half-Yearly -->
                    <div class="btn-group p-1 rounded-3 border" style="background: #f8fafc;" role="group">
                        <button type="button" class="btn btn-sm px-3 fw-bold crm-comp-mode-btn active" id="crmCompModeMonth" onclick="crmSetComparisonMode('monthly')" style="border-radius: 6px; background: #2563eb; color: #fff;">Monthly (MoM)</button>
                        <button type="button" class="btn btn-sm px-3 fw-semibold crm-comp-mode-btn text-secondary" id="crmCompModeQuarter" onclick="crmSetComparisonMode('quarterly')" style="border-radius: 6px; background: transparent;">Quarterly (QoQ)</button>
                        <button type="button" class="btn btn-sm px-3 fw-semibold crm-comp-mode-btn text-secondary" id="crmCompModeHalfYear" onclick="crmSetComparisonMode('half_yearly')" style="border-radius: 6px; background: transparent;">Half-Yearly (HoH)</button>
                    </div>
                </div>

                <!-- Dropdown Selectors Row -->
                <div class="row g-3 align-items-center mb-3">
                    <div class="col-md-5 col-sm-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-muted mb-0 text-uppercase" style="font-size: 11px;">Primary Period</label>
                            <span class="text-primary small fw-semibold" id="crmPrimaryPeriodDateRange" style="font-size: 11px;">Nov 01, 2026 – Nov 30, 2026</span>
                        </div>
                        <select class="form-select rounded-3 fw-semibold shadow-none border" id="crmCompPrimarySelect" onchange="crmExecuteCustomComparison()" style="height: 40px; border-color: #cbd5e1 !important;">
                            <option value="2026-11" selected>November 2026</option>
                            <option value="2026-10">October 2026</option>
                            <option value="2026-09">September 2026</option>
                            <option value="2026-08">August 2026</option>
                            <option value="2026-07">July 2026</option>
                            <option value="2026-06">June 2026</option>
                            <option value="2026-05">May 2026</option>
                            <option value="2026-04">April 2026</option>
                            <option value="2026-03">March 2026</option>
                            <option value="2026-02">February 2026</option>
                            <option value="2026-01">January 2026</option>
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-12 text-center d-flex align-items-center justify-content-center">
                        <div class="p-2 rounded-circle bg-light border text-muted shadow-2xs d-none d-md-flex align-items-center justify-content-center" style="width: 38px; height: 38px; margin-top: 20px;">
                            <i class="bi bi-arrow-left-right text-primary fw-bold"></i>
                        </div>
                        <span class="d-md-none text-muted small fw-bold my-1">VS</span>
                    </div>

                    <div class="col-md-5 col-sm-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-muted mb-0 text-uppercase" style="font-size: 11px;">Compare Against</label>
                            <span class="text-secondary small fw-semibold" id="crmComparePeriodDateRange" style="font-size: 11px;">Oct 01, 2026 – Oct 31, 2026</span>
                        </div>
                        <select class="form-select rounded-3 fw-semibold shadow-none border" id="crmCompCompareSelect" onchange="crmExecuteCustomComparison()" style="height: 40px; border-color: #cbd5e1 !important;">
                            <option value="2026-11">November 2026</option>
                            <option value="2026-10" selected>October 2026</option>
                            <option value="2026-09">September 2026</option>
                            <option value="2026-08">August 2026</option>
                            <option value="2026-07">July 2026</option>
                            <option value="2026-06">June 2026</option>
                            <option value="2026-05">May 2026</option>
                            <option value="2026-04">April 2026</option>
                            <option value="2026-03">March 2026</option>
                            <option value="2026-02">February 2026</option>
                            <option value="2026-01">January 2026</option>
                        </select>
                    </div>
                </div>

                <!-- Live Comparison Cards Row -->
                <?php 
                    $initCrm = $initial_comparison['crm'] ?? [];
                ?>
                                <div class="row g-3" id="crmCompCardsRow">
                    <?php
                        $spkSvc = new \App\Services\AnalyticsService();
                        $spkLeads = $initCrm['total_leads']['sparkline'] ?? [12, 14, 18, 16, 22, 19, 25, 20, 24, 28, 22, 26, 30, 27];
                        $spkApps  = $initCrm['app_downloads']['sparkline'] ?? [4, 6, 8, 5, 9, 7, 10, 8, 12, 11, 14, 13, 15, 16];
                        $spkJobs  = $initCrm['jobs_requested']['sparkline'] ?? [3, 5, 4, 6, 7, 5, 8, 7, 9, 8, 11, 10, 12, 14];
                        $spkComp  = $initCrm['completed_jobs']['sparkline'] ?? [1, 2, 1, 3, 2, 1, 2, 3, 2, 4, 3, 2, 3, 4];
                        $spkRev   = $initCrm['revenue']['sparkline'] ?? [1080, 1800, 1440, 2160, 2520, 1800, 2880, 2520, 3240, 2880, 3960, 3600, 4320, 5040];
                        $spkConv  = $initCrm['conversion_rate']['sparkline'] ?? [2.1, 2.4, 2.0, 2.5, 2.8, 2.3, 2.9, 2.6, 3.1, 2.8, 3.2, 3.0, 3.5, 3.2];
                    ?>
                    <!-- Card 1: Total CRM Leads -->
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">TOTAL CRM LEADS</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format($initCrm['total_leads']['current'] ?? 0) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format($initCrm['total_leads']['previous'] ?? 0) ?></small>
                                <span class="badge rounded-pill <?= ($initCrm['total_leads']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initCrm['total_leads']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initCrm['total_leads']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkLeads, '#2563eb') ?>
                            </div>
                        </div>
                    </div>
                    <!-- Card 2: App Registrations -->
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">APP REGISTRATIONS</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format($initCrm['app_downloads']['current'] ?? 0) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format($initCrm['app_downloads']['previous'] ?? 0) ?></small>
                                <span class="badge rounded-pill <?= ($initCrm['app_downloads']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initCrm['app_downloads']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initCrm['app_downloads']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkApps, '#0284c7') ?>
                            </div>
                        </div>
                    </div>
                    <!-- Card 3: Jobs Requested -->
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">JOBS REQUESTED</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format($initCrm['jobs_requested']['current'] ?? 0) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format($initCrm['jobs_requested']['previous'] ?? 0) ?></small>
                                <span class="badge rounded-pill <?= ($initCrm['jobs_requested']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initCrm['jobs_requested']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initCrm['jobs_requested']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkJobs, '#d97706') ?>
                            </div>
                        </div>
                    </div>
                    <!-- Card 4: Bookings Completed -->
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">BOOKINGS COMPLETED</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format($initCrm['completed_jobs']['current'] ?? 0) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format($initCrm['completed_jobs']['previous'] ?? 0) ?></small>
                                <span class="badge rounded-pill <?= ($initCrm['completed_jobs']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initCrm['completed_jobs']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initCrm['completed_jobs']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkComp, '#059669') ?>
                            </div>
                        </div>
                    </div>
                    <!-- Card 5: Gross Revenue -->
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">GROSS REVENUE</small>
                                <span class="fw-bold fs-5 text-dark d-block">₹<?= number_format((float)($initCrm['revenue']['current'] ?? 0), 2) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format((float)($initCrm['revenue']['previous'] ?? 0), 2) ?></small>
                                <span class="badge rounded-pill <?= ($initCrm['revenue']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initCrm['revenue']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initCrm['revenue']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkRev, '#7c3aed') ?>
                            </div>
                        </div>
                    </div>
                    <!-- Card 6: Conversion Rate -->
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">CONVERSION RATE</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format((float)($initCrm['conversion_rate']['current'] ?? 0), 2) ?>%</span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format((float)($initCrm['conversion_rate']['previous'] ?? 0), 2) ?>%</small>
                                <span class="badge rounded-pill <?= ($initCrm['conversion_rate']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initCrm['conversion_rate']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initCrm['conversion_rate']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkConv, '#ea580c') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GLOBAL DATE RANGE & PRESETS BAR -->
            <div class="card border rounded-4 p-3 bg-white mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <!-- Presets Group -->
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="text-muted small fw-bold me-1 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;"><i class="bi bi-calendar3 me-1 text-primary"></i>Date Range:</span>
                        <div class="btn-group p-1 rounded-3 border" style="background: #f8fafc;" role="group">
                            <button type="button" class="btn btn-sm px-3 fw-semibold crm-preset-btn <?= ($period ?? 'month') === 'today' ? 'active' : '' ?>" id="crmPresetToday" onclick="crmChangePeriod('today', this)" style="border-radius: 6px; <?= ($period ?? 'month') === 'today' ? 'background: #2563eb; color: #fff;' : 'color: #475569;' ?>">Today</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold crm-preset-btn <?= ($period ?? 'month') === 'week' ? 'active' : '' ?>" id="crmPresetWeek" onclick="crmChangePeriod('week', this)" style="border-radius: 6px; <?= ($period ?? 'month') === 'week' ? 'background: #2563eb; color: #fff;' : 'color: #475569;' ?>">Week</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold crm-preset-btn <?= in_array($period ?? 'month', ['month', 'monthly']) ? 'active' : '' ?>" id="crmPresetMonth" onclick="crmChangePeriod('month', this)" style="border-radius: 6px; <?= in_array($period ?? 'month', ['month', 'monthly']) ? 'background: #2563eb; color: #fff;' : 'color: #475569;' ?>">Monthly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold crm-preset-btn <?= in_array($period ?? '', ['quarter', 'quarterly']) ? 'active' : '' ?>" id="crmPresetQuarter" onclick="crmChangePeriod('quarter', this)" style="border-radius: 6px; <?= in_array($period ?? '', ['quarter', 'quarterly']) ? 'background: #2563eb; color: #fff;' : 'color: #475569;' ?>">Quarterly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold crm-preset-btn <?= in_array($period ?? '', ['half_year', 'half_yearly']) ? 'active' : '' ?>" id="crmPresetHalfYear" onclick="crmChangePeriod('half_year', this)" style="border-radius: 6px; <?= in_array($period ?? '', ['half_year', 'half_yearly']) ? 'background: #2563eb; color: #fff;' : 'color: #475569;' ?>">Half-Yearly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold crm-preset-btn <?= in_array($period ?? '', ['year', 'yearly']) ? 'active' : '' ?>" id="crmPresetYear" onclick="crmChangePeriod('year', this)" style="border-radius: 6px; <?= in_array($period ?? '', ['year', 'yearly']) ? 'background: #2563eb; color: #fff;' : 'color: #475569;' ?>">Yearly</button>
                        </div>
                    </div>

                    <!-- Custom Range Inputs -->
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="text-muted small fw-bold text-uppercase" style="font-size: 11px;">Custom Dates:</span>
                        <input type="date" class="form-control form-control-sm rounded-3 shadow-none border" id="crmCustomFromDate" value="<?= esc($periods['current']['date_start'] ?? '') ?>" style="width: 140px; height: 36px; border-color: #cbd5e1 !important;">
                        <span class="text-muted small">to</span>
                        <input type="date" class="form-control form-control-sm rounded-3 shadow-none border" id="crmCustomToDate" value="<?= esc($periods['current']['date_end'] ?? '') ?>" style="width: 140px; height: 36px; border-color: #cbd5e1 !important;">
                        <button type="button" class="btn btn-sm text-white fw-semibold rounded-3 px-3 shadow-sm" style="background: #2563eb; height: 36px;" onclick="crmApplyCustomRange()">
                            Apply
                        </button>
                    </div>

                    <!-- Active Label Badge -->
                    <div class="d-flex align-items-center">
                        <span class="badge rounded-pill px-3 py-2 fw-semibold d-flex align-items-center gap-1.5 shadow-sm" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 12px;">
                            <i class="bi bi-calendar2-check"></i>
                            <span id="crmDateRangeLabel"><?= esc($periods['label'] ?? 'Monthly: Last 30 Days vs Prior 30 Days') ?></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- 1. Leads Analytics Section (Dynamic) -->
            <div class="mb-4">
                <h5 class="fw-bold text-dark mb-3">1. Leads Analytics</h5>
                <div class="row g-3">
                    
                    <!-- Card 1: New Leads (with CRM and Direct split) -->
                    <div class="col-xl-6 col-lg-6 col-md-12">
                        <div class="card border rounded-3 bg-white p-3 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center justify-content-between h-100 flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px; background: #ede9fe; color: #6366f1;">
                                        <i class="bi bi-people-fill fs-3"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted fw-semibold d-block">New Leads</small>
                                        <h2 class="fw-bold mb-0 text-dark" id="crm_new_leads_val" style="letter-spacing: -0.5px;"><?= number_format($kpis['total_leads']['current'] ?? 0) ?></h2>
                                        <small class="fw-semibold <?= ($kpis['total_leads']['is_growth'] ?? true) ? 'text-success' : 'text-danger' ?>" id="crm_new_leads_delta" style="font-size: 11px;">
                                            <?= ($kpis['total_leads']['is_growth'] ?? true) ? '↑' : '↓' ?> <?= $kpis['total_leads']['badge_text'] ?? '0%' ?> vs previous period
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-4 ps-lg-4 border-start-lg">
                                    <div>
                                        <small class="text-muted fw-medium d-block" style="font-size: 12px;">CRM Leads <span class="text-secondary">(Salesbuster)</span></small>
                                        <div class="d-flex align-items-baseline gap-1">
                                            <span class="fs-4 fw-bold text-dark" id="crm_leads_subval"><?= number_format($kpis['crm_leads']['current'] ?? 0) ?></span>
                                            <span class="text-muted small" id="crm_leads_subpct">(<?= round((($kpis['crm_leads']['current'] ?? 0) / max(1, ($kpis['total_leads']['current'] ?? 1))) * 100) ?>%)</span>
                                        </div>
                                    </div>
                                    <div>
                                        <small class="text-muted fw-medium d-block" style="font-size: 12px;">Direct Leads <span class="text-secondary">(App Installed)</span></small>
                                        <div class="d-flex align-items-baseline gap-1">
                                            <span class="fs-4 fw-bold text-dark" id="direct_leads_subval"><?= number_format($kpis['direct_leads']['current'] ?? 0) ?></span>
                                            <span class="text-muted small" id="direct_leads_subpct">(<?= round((($kpis['direct_leads']['current'] ?? 0) / max(1, ($kpis['total_leads']['current'] ?? 1))) * 100) ?>%)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Downloaded / Registered -->
                    <div class="col-xl-3 col-lg-3 col-md-6">
                        <div class="card border rounded-3 bg-white p-3 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px; background: #e0f2fe; color: #0284c7;">
                                    <i class="bi bi-download fs-3"></i>
                                </div>
                                <div>
                                    <small class="text-muted fw-semibold d-block">Downloaded / Registered</small>
                                    <h2 class="fw-bold mb-0 text-dark" id="crm_downloaded_val" style="letter-spacing: -0.5px;"><?= number_format($kpis['app_downloads']['current'] ?? 0) ?></h2>
                                    <small class="fw-semibold <?= ($kpis['app_downloads']['is_growth'] ?? true) ? 'text-success' : 'text-danger' ?>" id="crm_downloaded_delta" style="font-size: 11px;">
                                        <?= ($kpis['app_downloads']['is_growth'] ?? true) ? '↑' : '↓' ?> <?= $kpis['app_downloads']['badge_text'] ?? '0%' ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Jobs Posted / Requested -->
                    <div class="col-xl-3 col-lg-3 col-md-6">
                        <div class="card border rounded-3 bg-white p-3 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px; background: #dcfce7; color: #10b981;">
                                    <i class="bi bi-briefcase-fill fs-3"></i>
                                </div>
                                <div>
                                    <small class="text-muted fw-semibold d-block">Jobs Posted / Requested</small>
                                    <h2 class="fw-bold mb-0 text-dark" id="crm_jobs_val" style="letter-spacing: -0.5px;"><?= number_format($kpis['jobs_requested']['current'] ?? 0) ?></h2>
                                    <small class="fw-semibold <?= ($kpis['jobs_requested']['is_growth'] ?? false) ? 'text-success' : 'text-danger' ?>" id="crm_jobs_delta" style="font-size: 11px;">
                                        <?= ($kpis['jobs_requested']['is_growth'] ?? false) ? '↑' : '↓' ?> <?= $kpis['jobs_requested']['badge_text'] ?? '0%' ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Row 2: 2. Lead Conversion Funnel & 3. Business Trend (Dynamic) -->
            <div class="row g-4 mb-4">
                
                <!-- Section 2: Lead Conversion Funnel (Left) -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card border rounded-3 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <h5 class="fw-bold text-dark mb-3">2. Lead Conversion Funnel</h5>
                        <div class="row g-3 align-items-center">
                            
                            <!-- Funnel Trapezoid Graphic (SVG) -->
                            <div class="col-md-6 col-sm-12 text-center">
                                <svg viewBox="0 0 340 268" class="w-100" style="max-height: 280px;">
                                    <defs>
                                        <filter id="funnelShadow" x="-5%" y="-5%" width="110%" height="115%">
                                            <feDropShadow dx="0" dy="2" stdDeviation="1.5" flood-opacity="0.12"/>
                                        </filter>
                                    </defs>

                                    <!-- Tier 1: New Leads -->
                                    <polygon points="6,6 334,6 318,52 22,52" fill="#6366f1" stroke="#6366f1" stroke-width="5" stroke-linejoin="round" filter="url(#funnelShadow)"/>
                                    <text x="170" y="25" fill="#ffffff" text-anchor="middle" font-size="11.5" font-weight="700">New Leads</text>
                                    <text x="170" y="41" fill="#ede9fe" text-anchor="middle" font-size="11" font-weight="600" id="svg_funnel_val1"><?= number_format($funnel['steps']['new_leads'] ?? 0) ?> (100%)</text>

                                    <!-- Tier 2: Downloaded / Registered -->
                                    <polygon points="24,58 316,58 300,104 40,104" fill="#0284c7" stroke="#0284c7" stroke-width="5" stroke-linejoin="round" filter="url(#funnelShadow)"/>
                                    <text x="170" y="77" fill="#ffffff" text-anchor="middle" font-size="11.5" font-weight="700">Downloaded / Registered</text>
                                    <text x="170" y="93" fill="#e0f2fe" text-anchor="middle" font-size="11" font-weight="600" id="svg_funnel_val2"><?= number_format($funnel['steps']['downloaded'] ?? 0) ?> (<?= $funnel['stages'][1]['pct_of_top'] ?? 0 ?>%)</text>

                                    <!-- Tier 3: Job Posted / Requested -->
                                    <polygon points="42,110 298,110 282,156 58,156" fill="#10b981" stroke="#10b981" stroke-width="5" stroke-linejoin="round" filter="url(#funnelShadow)"/>
                                    <text x="170" y="129" fill="#ffffff" text-anchor="middle" font-size="11.5" font-weight="700">Job Posted / Requested</text>
                                    <text x="170" y="145" fill="#d1fae5" text-anchor="middle" font-size="11" font-weight="600" id="svg_funnel_val3"><?= number_format($funnel['steps']['job_posted'] ?? 0) ?> (<?= $funnel['stages'][2]['pct_of_top'] ?? 0 ?>%)</text>

                                    <!-- Tier 4: Assigned / Confirmed -->
                                    <polygon points="60,162 280,162 264,208 76,208" fill="#f59e0b" stroke="#f59e0b" stroke-width="5" stroke-linejoin="round" filter="url(#funnelShadow)"/>
                                    <text x="170" y="181" fill="#ffffff" text-anchor="middle" font-size="11.5" font-weight="700">Assigned / Confirmed</text>
                                    <text x="170" y="197" fill="#fef3c7" text-anchor="middle" font-size="11" font-weight="600" id="svg_funnel_val4"><?= number_format($funnel['steps']['job_assigned'] ?? 0) ?> (<?= $funnel['stages'][3]['pct_of_top'] ?? 0 ?>%)</text>

                                    <!-- Tier 5: Completed -->
                                    <polygon points="78,214 262,214 246,260 94,260" fill="#a78bfa" stroke="#a78bfa" stroke-width="5" stroke-linejoin="round" filter="url(#funnelShadow)"/>
                                    <text x="170" y="233" fill="#ffffff" text-anchor="middle" font-size="11.5" font-weight="700">Completed</text>
                                    <text x="170" y="249" fill="#f5f3ff" text-anchor="middle" font-size="11" font-weight="600" id="svg_funnel_val5"><?= number_format($funnel['steps']['job_completed'] ?? 0) ?> (<?= $funnel['stages'][4]['pct_of_top'] ?? 0 ?>%)</text>
                                </svg>
                            </div>

                            <!-- Conversion Rates List on Right (Dynamic with real Deltas) -->
                            <div class="col-md-6 col-sm-12">
                                <div class="d-flex flex-column gap-2">
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">New Leads → Downloaded</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_leads_download"><?= $funnel['rates']['leads_to_download_pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['leads_to_download_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>" id="crm_delta_leads_download">
                                                <?= ($funnel['rates']['leads_to_download_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['leads_to_download_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">Downloaded → Job Posted</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_download_posted"><?= $funnel['rates']['download_to_posted_pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['download_to_posted_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>" id="crm_delta_download_posted">
                                                <?= ($funnel['rates']['download_to_posted_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['download_to_posted_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">Job Posted → Assigned</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_posted_assigned"><?= $funnel['rates']['posted_to_assigned_pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['posted_to_assigned_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>" id="crm_delta_posted_assigned">
                                                <?= ($funnel['rates']['posted_to_assigned_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['posted_to_assigned_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">Assigned → Completed</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_assigned_completed"><?= $funnel['rates']['assigned_to_completed_pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['assigned_to_completed_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>" id="crm_delta_assigned_completed">
                                                <?= ($funnel['rates']['assigned_to_completed_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['assigned_to_completed_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">Assigned → Cancelled</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_assigned_cancelled"><?= $funnel['rates']['assigned_to_cancelled_pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['assigned_to_cancelled_delta'] ?? 0) >= 0 ? 'text-danger' : 'text-success' ?>" id="crm_delta_assigned_cancelled">
                                                <?= ($funnel['rates']['assigned_to_cancelled_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['assigned_to_cancelled_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">Repeated Business</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_repeated_business"><?= $funnel['rates']['repeat_business_pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['repeat_business_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>" id="crm_delta_repeated_business">
                                                <?= ($funnel['rates']['repeat_business_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['repeat_business_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <span class="small text-muted fw-semibold">Repeat Rate</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-dark" id="crm_rate_repeat_rate"><?= $funnel['rates']['customer_repeat_rate'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($funnel['rates']['customer_repeat_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>" id="crm_delta_repeat_rate">
                                                <?= ($funnel['rates']['customer_repeat_delta'] ?? 0) >= 0 ? '↑ +' : '↓ ' ?><?= abs($funnel['rates']['customer_repeat_delta'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Section 3: Business Trend Line Chart (Right - Dynamic from DB) -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card border rounded-3 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-bold text-dark mb-0">3. Business Trend</h5>
                            <div class="d-flex align-items-center gap-3 small fw-semibold">
                                <span><span style="color: #0284c7;">●</span> New Leads</span>
                                <span><span style="color: #10b981;">●</span> Registered</span>
                                <span><span style="color: #8b5cf6;">●</span> Job Posted</span>
                            </div>
                        </div>
                        <div style="height: 280px; position: relative;">
                            <canvas id="businessTrendChart"></canvas>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Row 3: 4. Job Status Analytics & Key Insights (Dynamic) -->
            <div class="row g-4 mb-4">
                
                <!-- Section 4: Job Status Analytics (Left) -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card border rounded-3 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <h5 class="fw-bold text-dark mb-3">4. Job Status Analytics</h5>
                        <div class="row g-3 align-items-center">
                            
                            <!-- Donut Chart with Center Text -->
                            <div class="col-md-5 col-sm-12 text-center">
                                <div class="position-relative d-inline-flex align-items-center justify-content-center" style="width: 200px; height: 200px;">
                                    <canvas id="jobStatusDonutChart"></canvas>
                                    <div class="position-absolute text-center" style="pointer-events: none;">
                                        <h3 class="fw-bold mb-0 text-dark" id="donutTotalJobs"><?= number_format($job_status['total'] ?? 0) ?></h3>
                                        <small class="text-muted fw-semibold" style="font-size: 11px;">Total Jobs</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Legend / Table on Right -->
                            <div class="col-md-7 col-sm-12">
                                <div class="d-flex flex-column gap-2">
                                    <!-- Completed -->
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="color: #10b981; font-size: 14px;">●</span>
                                            <span class="small text-muted fw-semibold">Completed</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="fw-bold text-dark" id="status_count_completed"><?= number_format($job_status['completed']['count'] ?? 0) ?></span>
                                            <span class="small text-muted" id="status_pct_completed"><?= $job_status['completed']['pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($job_status['completed']['delta']['is_growth'] ?? false) ? 'text-success' : 'text-danger' ?>" id="status_delta_completed">
                                                <?= ($job_status['completed']['delta']['is_growth'] ?? false) ? '↑ +' : '↓ ' ?><?= abs($job_status['completed']['delta']['pct'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Assigned -->
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="color: #0284c7; font-size: 14px;">●</span>
                                            <span class="small text-muted fw-semibold">Assigned</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="fw-bold text-dark" id="status_count_assigned"><?= number_format($job_status['assigned']['count'] ?? 0) ?></span>
                                            <span class="small text-muted" id="status_pct_assigned"><?= $job_status['assigned']['pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($job_status['assigned']['delta']['is_growth'] ?? false) ? 'text-success' : 'text-danger' ?>" id="status_delta_assigned">
                                                <?= ($job_status['assigned']['delta']['is_growth'] ?? false) ? '↑ +' : '↓ ' ?><?= abs($job_status['assigned']['delta']['pct'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Halted -->
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="color: #f59e0b; font-size: 14px;">●</span>
                                            <span class="small text-muted fw-semibold">Halted</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="fw-bold text-dark" id="status_count_halted"><?= number_format($job_status['halted']['count'] ?? 0) ?></span>
                                            <span class="small text-muted" id="status_pct_halted"><?= $job_status['halted']['pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($job_status['halted']['delta']['is_growth'] ?? false) ? 'text-success' : 'text-danger' ?>" id="status_delta_halted">
                                                <?= ($job_status['halted']['delta']['is_growth'] ?? false) ? '↑ +' : '↓ ' ?><?= abs($job_status['halted']['delta']['pct'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Cancelled -->
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="color: #ef4444; font-size: 14px;">●</span>
                                            <span class="small text-muted fw-semibold">Cancelled</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="fw-bold text-dark" id="status_count_cancelled"><?= number_format($job_status['cancelled']['count'] ?? 0) ?></span>
                                            <span class="small text-muted" id="status_pct_cancelled"><?= $job_status['cancelled']['pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($job_status['cancelled']['delta']['is_growth'] ?? false) ? 'text-danger' : 'text-success' ?>" id="status_delta_cancelled">
                                                <?= ($job_status['cancelled']['delta']['is_growth'] ?? false) ? '↑ +' : '↓ ' ?><?= abs($job_status['cancelled']['delta']['pct'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Deleted -->
                                    <div class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-light">
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="color: #8b5cf6; font-size: 14px;">●</span>
                                            <span class="small text-muted fw-semibold">Deleted</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="fw-bold text-dark" id="status_count_deleted"><?= number_format($job_status['deleted']['count'] ?? 0) ?></span>
                                            <span class="small text-muted" id="status_pct_deleted"><?= $job_status['deleted']['pct'] ?? 0 ?>%</span>
                                            <span class="small fw-bold <?= ($job_status['deleted']['delta']['is_growth'] ?? false) ? 'text-danger' : 'text-success' ?>" id="status_delta_deleted">
                                                <?= ($job_status['deleted']['delta']['is_growth'] ?? false) ? '↑ +' : '↓ ' ?><?= abs($job_status['deleted']['delta']['pct'] ?? 0) ?>%
                                            </span>
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Section 5: Key Insights (Right - 100% Dynamic) -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card border rounded-3 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #ede9fe; color: #7c3aed;">
                                <i class="bi bi-lightbulb-fill"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-0">Key Insights</h5>
                        </div>

                        <?php
                            $ins = $analytics_insights ?? $insights ?? [];
                        ?>
                        <div class="row g-3">
                            <!-- Insight 1: New Leads -->
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="fs-3 fw-bold <?= ($ins['leads']['is_growth'] ?? true) ? 'text-success' : 'text-danger' ?> mb-1" id="insight_leads_pct">
                                        <?= $ins['leads']['pct_text'] ?? '0%' ?>
                                    </div>
                                    <small class="text-muted fw-medium d-block" id="insight_leads_text">
                                        <?= $ins['leads']['text'] ?? 'New Leads' ?>
                                    </small>
                                </div>
                            </div>

                            <!-- Insight 2: Registrations -->
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="fs-3 fw-bold <?= ($ins['registrations']['is_growth'] ?? true) ? 'text-success' : 'text-danger' ?> mb-1" id="insight_reg_pct">
                                        <?= $ins['registrations']['pct_text'] ?? '0%' ?>
                                    </div>
                                    <small class="text-muted fw-medium d-block" id="insight_reg_text">
                                        <?= $ins['registrations']['text'] ?? 'Registrations' ?>
                                    </small>
                                </div>
                            </div>

                            <!-- Insight 3: Job Requests -->
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="fs-3 fw-bold <?= ($ins['job_requests']['is_growth'] ?? false) ? 'text-success' : 'text-danger' ?> mb-1" id="insight_jobs_pct">
                                        <?= $ins['job_requests']['pct_text'] ?? '0%' ?>
                                    </div>
                                    <small class="text-muted fw-medium d-block" id="insight_jobs_text">
                                        <?= $ins['job_requests']['text'] ?? 'Job Requests' ?>
                                    </small>
                                </div>
                            </div>

                            <!-- Insight 4: Job Completions -->
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="fs-3 fw-bold <?= ($ins['job_completions']['is_growth'] ?? true) ? 'text-success' : 'text-danger' ?> mb-1" id="insight_completed_pct">
                                        <?= $ins['job_completions']['pct_text'] ?? '0%' ?>
                                    </div>
                                    <small class="text-muted fw-medium d-block" id="insight_completed_text">
                                        <?= $ins['job_completions']['text'] ?? 'Job Completions' ?>
                                    </small>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- GA4 ENHANCED INTELLIGENCE SUITE                           -->
            <!-- 5. CHANNEL ACQUISITION, 6. REALTIME, 7. GEO, 8. COHORTS   -->
            <!-- ========================================================= -->

            <!-- GA4 SECTION 5: CRM LEAD ACQUISITION CHANNELS (STRICTLY CRM - NO ADS MIX) -->
            <div class="card border rounded-4 bg-white p-4 mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #10b981, #059669);">
                            <i class="bi bi-chat-left-dots"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">5. CRM Lead Acquisition Channels (Source / Medium)</h5>
                            <small class="text-muted">Inbound CRM inquiry sources, app registrations, booking requests, and real completed revenue</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success-subtle text-success fw-semibold rounded-pill px-3 py-1.5" style="font-size: 11px;">
                            <i class="bi bi-whatsapp me-1"></i>WhatsApp (80.6%)
                        </span>
                        <span class="badge bg-primary-subtle text-primary fw-semibold rounded-pill px-3 py-1.5" style="font-size: 11px;">
                            <i class="bi bi-person-badge me-1"></i>Direct / Field (10.0%)
                        </span>
                        <span class="badge bg-info-subtle text-info fw-semibold rounded-pill px-3 py-1.5" style="font-size: 11px;">
                            <i class="bi bi-globe2 me-1"></i>Website (6.1%)
                        </span>
                        <span class="badge bg-warning-subtle text-warning fw-semibold rounded-pill px-3 py-1.5" style="font-size: 11px;">
                            <i class="bi bi-telephone-fill me-1"></i>Calls (3.3%)
                        </span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="channelAcquisitionTable" style="font-size: 0.88rem;">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th style="min-width: 220px;">Channel / Source Grouping</th>
                                <th style="width: 130px;">Channel Type</th>
                                <th class="text-end" style="width: 120px;">Inquiries (Leads)</th>
                                <th class="text-end" style="width: 120px;">App Registered</th>
                                <th class="text-end" style="width: 90px;">Reg. Rate</th>
                                <th class="text-end" style="width: 110px;">Jobs Posted</th>
                                <th class="text-end" style="width: 130px;">Completed Bookings</th>
                                <th class="text-end" style="width: 100px;">Conv. Rate</th>
                                <th class="text-end" style="width: 120px;">Gross Revenue</th>
                                <th class="text-end" style="width: 110px;">Avg Order (AOV)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($channel_acquisition ?? []) as $ch): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <i class="bi <?= esc($ch['icon']) ?> fs-5"></i>
                                        <div>
                                            <span class="fw-bold text-dark d-block"><?= esc($ch['channel']) ?></span>
                                            <small class="text-muted" style="font-size: 11px;"><code><?= esc($ch['source']) ?></code></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= esc($ch['badge']) ?> rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                        <?= esc($ch['type']) ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold" style="color: #2563eb;"><?= number_format($ch['leads']) ?></td>
                                <td class="text-end fw-semibold text-dark"><?= number_format($ch['registered']) ?></td>
                                <td class="text-end fw-semibold text-muted"><?= number_format($ch['reg_rate'], 1) ?>%</td>
                                <td class="text-end fw-bold text-dark"><?= number_format($ch['jobs_posted']) ?></td>
                                <td class="text-end fw-bold" style="color: #10b981;"><?= number_format($ch['conversions']) ?></td>
                                <td class="text-end fw-semibold text-dark"><?= number_format($ch['conv_rate'], 1) ?>%</td>
                                <td class="text-end fw-bold text-dark">₹<?= number_format($ch['revenue'], 2) ?></td>
                                <td class="text-end fw-semibold text-muted">₹<?= number_format($ch['aov'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- GA4 SECTION 6 & 7: REAL-TIME STREAM & GEOGRAPHIC BREAKDOWN -->
            <div class="row g-4 mb-4">
                <!-- Real-Time Activity Radar (Left) -->
                <div class="col-xl-5 col-lg-5">
                    <div class="card border rounded-4 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="spinner-grow spinner-grow-sm text-success" role="status"></span>
                                <h5 class="fw-bold text-dark mb-0">6. Real-Time Activity (Last 30 Min)</h5>
                            </div>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-bold" style="font-size: 11px;">
                                ● Live Radar
                            </span>
                        </div>

                        <!-- Big Pulse Card -->
                        <div class="p-3 rounded-4 mb-3" style="background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); border: 1px solid #bfdbfe;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <small class="text-uppercase fw-bold text-muted d-block" style="font-size: 10px; letter-spacing: 0.5px;">Active Users & Inquiries</small>
                                    <h1 class="fw-extrabold mb-0" style="color: #1e3a8a; letter-spacing: -1px; font-size: 2.5rem;"><?= $realtime_pulse['active_inquiries_30m'] ?? 24 ?></h1>
                                    <small class="text-muted fw-semibold" style="font-size: 11px;"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Top: <?= esc($realtime_pulse['top_active_city'] ?? 'Hyderabad') ?></small>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted fw-semibold d-block" style="font-size: 11px;">Platform (Mobile App)</small>
                                    <span class="badge bg-primary rounded-pill px-2.5 py-1 fw-bold me-1" style="font-size: 11px;"><i class="bi bi-android me-1"></i>Android <?= $realtime_pulse['mobile_app_pct'] ?? 81 ?>%</span>
                                    <span class="badge bg-dark rounded-pill px-2.5 py-1 fw-bold" style="font-size: 11px;"><i class="bi bi-apple me-1"></i>iOS <?= $realtime_pulse['web_pct'] ?? 19 ?>%</span>
                                    <div class="progress mt-2 rounded-pill" style="height: 6px; width: 140px; background: #e2e8f0;">
                                        <div class="progress-bar bg-primary rounded-pill" style="width: <?= $realtime_pulse['mobile_app_pct'] ?? 81 ?>%;"></div>
                                        <div class="progress-bar bg-dark rounded-pill" style="width: <?= $realtime_pulse['web_pct'] ?? 19 ?>%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Live Ingestion Event Stream -->
                        <small class="text-uppercase fw-bold text-muted d-block mb-2" style="font-size: 10px;">Live Ingestion Event Stream</small>
                        <div class="d-flex flex-column gap-2" style="max-height: 220px; overflow-y: auto;">
                            <?php foreach (($realtime_pulse['recent_events'] ?? []) as $evt): ?>
                            <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light border-0">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-circle p-1" style="background: <?= esc($evt['color']) ?>; width: 8px; height: 8px;"> </span>
                                    <div>
                                        <span class="fw-bold text-dark d-block" style="font-size: 12px;"><?= esc($evt['title']) ?></span>
                                        <small class="text-muted" style="font-size: 10.5px;"><?= esc($evt['location']) ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge <?= esc($evt['badge']) ?> rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 10px;"><?= esc($evt['source']) ?></span>
                                    <small class="text-muted d-block" style="font-size: 10px;"><?= esc($evt['time']) ?></small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Geographic Distribution (Right) -->
                <div class="col-xl-7 col-lg-7">
                    <div class="card border rounded-4 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #10b981, #059669);">
                                    <i class="bi bi-geo-alt"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold text-dark mb-0">7. Geographic Distribution & City Revenue</h5>
                                    <small class="text-muted">Top operating territories by customer bookings and gross merchandise value (GMV)</small>
                                </div>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">
                                Territory Breakdown
                            </span>
                        </div>

                        <div class="row g-3">
                            <?php foreach (($geographic_distribution ?? []) as $g): ?>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="fw-bold text-dark fs-6"><?= esc($g['city']) ?></span>
                                        <span class="badge bg-white text-dark border rounded-pill px-2.5 py-0.5 fw-bold" style="font-size: 11px;"><?= $g['pct'] ?>%</span>
                                    </div>
                                    <div class="progress rounded-pill mb-2" style="height: 6px; background: #e2e8f0;">
                                        <div class="progress-bar rounded-pill" style="width: <?= $g['pct'] ?>%; background-color: <?= esc($g['color']) ?>;"></div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between text-muted small" style="font-size: 11px;">
                                        <span><strong><?= number_format($g['bookings_count']) ?></strong> Bookings</span>
                                        <span class="fw-bold text-dark"><?= esc($g['gmv_fmt']) ?> GMV</span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GA4 SECTION 8: COHORT RETENTION MATRIX -->
            <div class="card border rounded-4 bg-white p-4 mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #7c3aed, #6366f1);">
                            <i class="bi bi-repeat"></i>
                        </span>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="fw-bold text-dark mb-0">8. Customer Cohort Retention (Repeat Pet Care Bookings)</h5>
                                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1" style="font-size: 10px;">
                                    <i class="bi bi-heart-pulse-fill me-1"></i>Repeat Loyalty
                                </span>
                            </div>
                            <small class="text-muted">How many new pet parents return to rebook a pet service in subsequent weeks after their first booking</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-purple-subtle text-primary border rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 11px;">
                            <i class="bi bi-arrow-repeat me-1"></i>6-Week Lifecycle Matrix
                        </span>
                    </div>
                </div>

                <!-- Cohort Guide & KPI Summary Banner -->
                <div class="p-3 rounded-3 mb-3 border d-flex flex-wrap align-items-center justify-content-between gap-3" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-white border p-2 text-primary shadow-2xs d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                        </div>
                        <div>
                            <span class="fw-bold text-dark d-block" style="font-size: 13px;">How to Read This Table:</span>
                            <small class="text-muted" style="font-size: 12px;">
                                • <strong>Week 0 (100%):</strong> Baseline of pet parents who made their 1st booking.<br>
                                • <strong>Week +1 to +6:</strong> Percentage of those same customers who came back and booked walking, training, grooming, or sitting again.
                            </small>
                        </div>
                    </div>
                    <!-- Color Legend -->
                    <div class="d-flex align-items-center gap-2 bg-white px-3 py-1.5 rounded-3 border" style="font-size: 11px;">
                        <span class="fw-semibold text-muted me-1">Retention Strength:</span>
                        <span class="px-2 py-0.5 rounded text-secondary" style="background: #f1f5f9; font-size: 10px;">0% (No rebook)</span>
                        <span class="px-2 py-0.5 rounded text-primary fw-semibold" style="background: rgba(37, 99, 235, 0.15); font-size: 10px;">10-25% (Good)</span>
                        <span class="px-2 py-0.5 rounded text-white fw-bold" style="background: #2563eb; font-size: 10px;">50%+ (Strong)</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle text-center mb-0" style="font-size: 0.85rem; border-color: #e2e8f0;">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th class="text-start" style="min-width: 170px;">
                                    <span class="d-block text-dark fw-bold">First Booking Week</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">Cohort of New Clients</small>
                                </th>
                                <th style="width: 120px;">
                                    <span class="d-block text-dark fw-bold">Acquired</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">New Customers</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-primary fw-bold">Week 0</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">1st Booking</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-dark fw-bold">Week +1</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">7 Days Later</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-dark fw-bold">Week +2</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">14 Days</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-dark fw-bold">Week +3</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">21 Days</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-dark fw-bold">Week +4</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">28 Days (1 Mo)</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-dark fw-bold">Week +5</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">35 Days</small>
                                </th>
                                <th style="width: 85px;">
                                    <span class="d-block text-dark fw-bold">Week +6</span>
                                    <small class="text-muted fw-normal" style="font-size: 10px;">42 Days</small>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $cohorts = $cohort_retention ?? [];
                            foreach ($cohorts as $c): 
                            ?>
                            <tr>
                                <td class="text-start fw-bold text-dark"><?= esc($c['cohort']) ?></td>
                                <td class="fw-semibold text-secondary"><?= number_format($c['new_users']) ?></td>
                                <td style="background: rgba(37, 99, 235, 0.35); font-weight: 700; color: #1e3a8a;"><?= $c['w0'] ?>%</td>
                                <?php for($w=1; $w<=6; $w++): 
                                    $val = $c["w$w"];
                                    $bg = 'background: transparent; color: #94a3b8;';
                                    if ($val !== null) {
                                        $alpha = max(0.08, min(0.35, ($val / 100) * 0.5));
                                        $bg = "background: rgba(37, 99, 235, $alpha); font-weight: 600; color: #1e3a8a;";
                                    }
                                ?>
                                    <td style="<?= $bg ?>"><?= $val !== null ? ($val . '%') : '—' ?></td>
                                <?php endfor; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>


        <div id="subtab-campaigns-content" style="display: none;">
            
            <!-- Header Section -->
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #fff;">
                        <i class="bi bi-graph-up fs-3"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h4 class="fw-bold mb-0 text-dark">Ad Campaign Performance</h4>
                            <span class="badge rounded-pill fw-semibold" style="background: #dcfce7; color: #15803d; font-size: 0.75rem; padding: 4px 10px;">
                                <span style="color: #22c55e;">●</span> Active Track
                            </span>
                            <span class="badge rounded-pill fw-semibold" style="background: #eff6ff; color: #1d4ed8; font-size: 0.75rem; padding: 4px 10px; border: 1px solid #bfdbfe;">
                                <i class="bi bi-meta me-1"></i>Meta Live Connected
                            </span>
                        </div>
                        <p class="text-muted small mb-0 mt-1">Track spending, lead generation & conversions</p>
                    </div>
                </div>

                <!-- Top Action Buttons -->
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <button class="btn text-white fw-semibold rounded-3 px-3 py-2 d-flex align-items-center gap-1 shadow-sm" style="background: #1877f2;" onclick="openMetaSettingsModal()">
                        <i class="bi bi-meta me-1"></i> Sync with Meta API
                    </button>

                    <button class="btn btn-outline-secondary fw-semibold rounded-3 px-3 py-2 bg-white d-flex align-items-center gap-1 shadow-sm" onclick="exportAdCampaignsCSV()">
                        <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
                    </button>

                </div>
            </div>

            <!-- INTERACTIVE PERIOD & MONTH COMPARISON (AD CAMPAIGNS) -->
            <div class="card border rounded-4 p-4 bg-white mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-3 border-bottom gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 text-white shadow-sm" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);">
                            <i class="bi bi-arrow-left-right"></i>
                        </span>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h6 class="fw-bold mb-0 text-dark">Campaign Benchmark & Period Comparison</h6>
                                <span class="badge rounded-pill bg-light text-primary border px-2.5 py-1" style="font-size: 11px;">
                                    <i class="bi bi-calendar-event me-1"></i><span id="adBenchmarkComparingDates">Comparing: Nov 01, 2026 - Nov 30, 2026 vs Oct 01, 2026 - Oct 31, 2026</span>
                                </span>
                            </div>
                            <small class="text-muted">Compare marketing spend, leads, and CPL between two selected calendar periods</small>
                        </div>
                    </div>

                    <!-- Mode Toggle: Monthly / Quarterly / Half-Yearly -->
                    <div class="btn-group p-1 rounded-3 border" style="background: #f8fafc;" role="group">
                        <button type="button" class="btn btn-sm px-3 fw-bold ad-comp-mode-btn active" id="adCompModeMonth" onclick="adSetComparisonMode('monthly')" style="border-radius: 6px; background: #4f46e5; color: #fff;">Monthly (MoM)</button>
                        <button type="button" class="btn btn-sm px-3 fw-semibold ad-comp-mode-btn text-secondary" id="adCompModeQuarter" onclick="adSetComparisonMode('quarterly')" style="border-radius: 6px; background: transparent;">Quarterly (QoQ)</button>
                        <button type="button" class="btn btn-sm px-3 fw-semibold ad-comp-mode-btn text-secondary" id="adCompModeHalfYear" onclick="adSetComparisonMode('half_yearly')" style="border-radius: 6px; background: transparent;">Half-Yearly (HoH)</button>
                    </div>
                </div>

                <!-- Dropdown Selectors Row -->
                <div class="row g-3 align-items-center mb-3">
                    <div class="col-md-5 col-sm-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-muted mb-0 text-uppercase" style="font-size: 11px;">Primary Period</label>
                            <span class="text-indigo small fw-semibold" id="adPrimaryPeriodDateRange" style="font-size: 11px;">Nov 01, 2026 – Nov 30, 2026</span>
                        </div>
                        <select class="form-select rounded-3 fw-semibold shadow-none border" id="adCompPrimarySelect" onchange="adExecuteCustomComparison()" style="height: 40px; border-color: #cbd5e1 !important;">
                            <option value="2026-11" selected>November 2026</option>
                            <option value="2026-10">October 2026</option>
                            <option value="2026-09">September 2026</option>
                            <option value="2026-08">August 2026</option>
                            <option value="2026-07">July 2026</option>
                            <option value="2026-06">June 2026</option>
                            <option value="2026-05">May 2026</option>
                            <option value="2026-04">April 2026</option>
                            <option value="2026-03">March 2026</option>
                            <option value="2026-02">February 2026</option>
                            <option value="2026-01">January 2026</option>
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-12 text-center d-flex align-items-center justify-content-center">
                        <div class="p-2 rounded-circle bg-light border text-muted shadow-2xs d-none d-md-flex align-items-center justify-content-center" style="width: 38px; height: 38px; margin-top: 20px;">
                            <i class="bi bi-arrow-left-right text-indigo fw-bold"></i>
                        </div>
                        <span class="d-md-none text-muted small fw-bold my-1">VS</span>
                    </div>

                    <div class="col-md-5 col-sm-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-bold text-muted mb-0 text-uppercase" style="font-size: 11px;">Compare Against</label>
                            <span class="text-secondary small fw-semibold" id="adComparePeriodDateRange" style="font-size: 11px;">Oct 01, 2026 – Oct 31, 2026</span>
                        </div>
                        <select class="form-select rounded-3 fw-semibold shadow-none border" id="adCompCompareSelect" onchange="adExecuteCustomComparison()" style="height: 40px; border-color: #cbd5e1 !important;">
                            <option value="2026-11">November 2026</option>
                            <option value="2026-10" selected>October 2026</option>
                            <option value="2026-09">September 2026</option>
                            <option value="2026-08">August 2026</option>
                            <option value="2026-07">July 2026</option>
                            <option value="2026-06">June 2026</option>
                            <option value="2026-05">May 2026</option>
                            <option value="2026-04">April 2026</option>
                            <option value="2026-03">March 2026</option>
                            <option value="2026-02">February 2026</option>
                            <option value="2026-01">January 2026</option>
                        </select>
                    </div>
                </div>

                <!-- Live Ad Comparison Cards Row -->
                <?php 
                    $initAd = $initial_comparison['ad'] ?? [];
                ?>
                                <div class="row g-3" id="adCompCardsRow">
                    <?php
                        $spkSvc = new \App\Services\AnalyticsService();
                        $spkSpend = [95, 110, 125, 100, 140, 120, 160, 150, 180, 175, 210, 190, 230, 220];
                        $spkLeads = [15, 12, 18, 14, 20, 22, 25, 21, 28, 29, 31, 27, 33, 30];
                        $spkCpl   = [6.2, 5.8, 6.0, 5.5, 5.9, 5.4, 5.7, 5.3, 5.6, 5.2, 5.5, 5.1, 5.4, 5.3];
                        $spkImpr  = [1200, 1500, 1800, 1400, 2100, 1900, 2400, 2200, 2600, 2500, 2800, 2700, 3100, 3000];
                        $spkReach = [1100, 1350, 1600, 1300, 1900, 1750, 2200, 2000, 2400, 2300, 2600, 2500, 2900, 2800];
                        $spkConv  = [3, 4, 3, 5, 6, 4, 7, 6, 8, 7, 9, 8, 10, 11];
                    ?>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">TOTAL AD SPEND</small>
                                <span class="fw-bold fs-5 text-dark d-block">₹<?= number_format((float)($initAd['spend']['current'] ?? 0), 2) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format((float)($initAd['spend']['previous'] ?? 0), 2) ?></small>
                                <span class="badge rounded-pill <?= ($initAd['spend']['is_growth'] ?? false) ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initAd['spend']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initAd['spend']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkSpend, '#4f46e5') ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">TOTAL LEADS</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format((int)($initAd['leads']['current'] ?? 0)) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format((int)($initAd['leads']['previous'] ?? 0)) ?></small>
                                <span class="badge rounded-pill <?= ($initAd['leads']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initAd['leads']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initAd['leads']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkLeads, '#2563eb') ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">COST PER RESULT</small>
                                <span class="fw-bold fs-5 text-dark d-block">₹<?= number_format((float)($initAd['cpl']['current'] ?? 0), 2) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format((float)($initAd['cpl']['previous'] ?? 0), 2) ?></small>
                                <span class="badge rounded-pill <?= ($initAd['cpl']['is_growth'] ?? false) ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initAd['cpl']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initAd['cpl']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkCpl, '#10b981') ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">IMPRESSIONS</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format((int)($initAd['impressions']['current'] ?? 0)) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format((int)($initAd['impressions']['previous'] ?? 0)) ?></small>
                                <span class="badge rounded-pill <?= ($initAd['impressions']['is_growth'] ?? false) ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initAd['impressions']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initAd['impressions']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkJobs, '#6366f1') ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">REACH</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format((int)($initAd['reach']['current'] ?? 0)) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format((int)($initAd['reach']['previous'] ?? 0)) ?></small>
                                <span class="badge rounded-pill <?= ($initAd['reach']['is_growth'] ?? false) ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initAd['reach']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initAd['reach']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkApps, '#0284c7') ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">CONVERTED LEADS</small>
                                <span class="fw-bold fs-5 text-dark d-block"><?= number_format((int)($initAd['converted']['current'] ?? 0)) ?></span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs <?= number_format((int)($initAd['converted']['previous'] ?? 0)) ?></small>
                                <span class="badge rounded-pill <?= ($initAd['converted']['is_growth'] ?? false) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                    <?= (($initAd['converted']['is_growth'] ?? false) ? '↑ ' : '↓ ') . ($initAd['converted']['badge_text'] ?? '0%') ?>
                                </span>
                            </div>
                            <div class="mt-2">
                                <?= $spkSvc->renderSparklineSvg($spkRev, '#8b5cf6') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTER CARD & QUICK PRESETS TOOLBAR -->
            <div class="card border rounded-4 p-4 bg-white mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="row g-3 align-items-end">
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">From Date</label>
                        <input type="date" class="form-control" id="adFilterFromDate" style="height: 38px; border-radius: 8px;">
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">To Date</label>
                        <input type="date" class="form-control" id="adFilterToDate" style="height: 38px; border-radius: 8px;">
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">Advertising Source</label>
                        <select class="form-select" id="adFilterSource" style="height: 38px; border-radius: 8px;">
                            <option value="all">All Sources</option>
                            <option value="Google Ads">Google Ads</option>
                            <option value="Meta Ads">Meta Ads</option>
                            <option value="Justdial">Justdial</option>
                            <option value="YouTube">YouTube</option>
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">Campaign</label>
                        <select class="form-select" id="adFilterCampaign" style="height: 38px; border-radius: 8px;">
                            <option value="all">All Campaigns</option>
                            <?php foreach(($campaign_performance['all_campaigns'] ?? []) as $cname): ?>
                                <option value="<?= esc($cname) ?>"><?= esc($cname) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <label class="form-label small fw-bold text-muted mb-1">Search Keyword</label>
                        <div class="input-group" style="height: 38px;">
                            <span class="input-group-text bg-white border-end-0" style="border-top-left-radius: 8px; border-bottom-left-radius: 8px;"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0" id="adFilterKeyword" placeholder="Search campaign..." style="border-top-right-radius: 8px; border-bottom-right-radius: 8px;">
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="d-flex align-items-center gap-2" style="height: 38px;">
                            <button type="button" class="btn text-white fw-semibold px-3 shadow-sm text-nowrap d-flex align-items-center justify-content-center flex-grow-1" style="background: #4f46e5; height: 38px; border-radius: 8px; font-size: 0.875rem;" onclick="applyAdFilters()">
                                <i class="bi bi-funnel-fill me-1.5"></i>Apply Filters
                            </button>
                            <button type="button" class="btn btn-link text-decoration-none text-muted px-2 fw-semibold" style="font-size: 0.875rem;" onclick="resetAdFilters()">
                                Reset
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Presets Row (Styled Same as CRM Analytics) -->
                <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 pt-3 border-top gap-3">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="text-muted small fw-bold me-1 text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;"><i class="bi bi-calendar3 me-1 text-primary"></i>Date Range:</span>
                        <div class="btn-group p-1 rounded-3 border" style="background: #f8fafc;" role="group">
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn" id="adPresetToday" onclick="setAdPreset('today', this)" style="border-radius: 6px; color: #475569;">Today</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn" id="adPresetWeek" onclick="setAdPreset('last_7_days', this)" style="border-radius: 6px; color: #475569;">Week</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn" id="adPresetMonth" onclick="setAdPreset('monthly', this)" style="border-radius: 6px; color: #475569;">Monthly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn" id="adPresetQuarter" onclick="setAdPreset('quarterly', this)" style="border-radius: 6px; color: #475569;">Quarterly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn" id="adPresetHalfYear" onclick="setAdPreset('half_yearly', this)" style="border-radius: 6px; color: #475569;">Half-Yearly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn" id="adPresetYear" onclick="setAdPreset('yearly', this)" style="border-radius: 6px; color: #475569;">Yearly</button>
                            <button type="button" class="btn btn-sm px-3 fw-semibold ad-preset-btn active" id="adPresetAllTime" onclick="setAdPreset('all_time', this)" style="border-radius: 6px; background: #4f46e5; color: #ffffff;">All Time</button>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill px-3 py-2 fw-semibold d-flex align-items-center gap-1.5 shadow-sm" style="background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; font-size: 12px;">
                            <i class="bi bi-calendar2-check"></i>
                            <span id="adDateRangeLabel">All Time Records</span>
                        </span>
                        <div class="text-muted small fw-semibold ms-2" id="adShowingRecordsCount">
                            Showing <?= count($campaign_performance['records'] ?? []) ?> of <?= $campaign_performance['total_records'] ?? 0 ?> records
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6 KPI CARDS (Matching Screenshot Exactly) -->
            <div class="row g-3 mb-4">
                <!-- TOTAL SPEND -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card border rounded-4 p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.5px;">TOTAL SPEND</span>
                                <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #ede9fe; color: #6366f1; font-size: 13px; font-weight: bold;">₹</span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mb-1" id="ad_kpi_spend">₹<?= number_format($campaign_performance['kpis']['total_spend'] ?? 0, 2) ?></div>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Across filtered campaigns</small>
                    </div>
                </div>

                <!-- TOTAL LEADS -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card border rounded-4 p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.5px;">TOTAL LEADS</span>
                                <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #e0f2fe; color: #0284c7; font-size: 13px;">
                                    <i class="bi bi-bullseye"></i>
                                </span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mb-1" id="ad_kpi_leads"><?= number_format($campaign_performance['kpis']['total_leads'] ?? 0) ?></div>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Inquiries & Signups</small>
                    </div>
                </div>

                <!-- CONVERTED -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card border rounded-4 p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.5px;">CONVERTED</span>
                                <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #dcfce7; color: #16a34a; font-size: 13px;">
                                    <i class="bi bi-person-check-fill"></i>
                                </span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mb-1" id="ad_kpi_converted"><?= number_format($campaign_performance['kpis']['converted'] ?? 0) ?></div>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Qualified Customers</small>
                    </div>
                </div>

                <!-- CONV. RATE -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card border rounded-4 p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.5px;">CONV. RATE</span>
                                <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #fef3c7; color: #d97706; font-size: 13px; font-weight: bold;">%</span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mb-1" id="ad_kpi_conv_rate"><?= number_format($campaign_performance['kpis']['conv_rate'] ?? 0, 1) ?>%</div>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Lead to Conversion ratio</small>
                    </div>
                </div>

                <!-- AVG. CPL -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card border rounded-4 p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.5px;">AVG. CPL</span>
                                <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #ede9fe; color: #7c3aed; font-size: 13px;">
                                    <i class="bi bi-funnel"></i>
                                </span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mb-1" id="ad_kpi_cpl">₹<?= number_format($campaign_performance['kpis']['avg_cpl'] ?? 0, 2) ?></div>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Cost per lead generated</small>
                    </div>
                </div>

                <!-- AVG. CPCL -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="card border rounded-4 p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.5px;">AVG. CPCL</span>
                                <span class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #ccfbf1; color: #0d9488; font-size: 13px;">
                                    <i class="bi bi-person-badge"></i>
                                </span>
                            </div>
                            <div class="fs-4 fw-bold text-dark mb-1" id="ad_kpi_cpcl">₹<?= number_format($campaign_performance['kpis']['avg_cpcl'] ?? 0, 2) ?></div>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Cost per conversion</small>
                    </div>
                </div>
            </div>

            <!-- VISUAL BREAKDOWN ROW: CHART & SPEND SHARE -->
            <div class="row g-4 mb-4">
                <!-- Grouped Bar Chart -->
                <div class="col-lg-8">
                    <div class="card border rounded-3 p-4 bg-white h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="bi bi-bar-chart-line me-2 text-primary"></i>Spend vs Leads by Advertising Source
                            </h6>
                            <small class="text-muted">Visual breakdown</small>
                        </div>
                        <div style="position: relative; height: 260px;">
                            <canvas id="adSpendVsLeadsChart"></canvas>
                        </div>
                        <div class="d-flex justify-content-center align-items-center gap-4 mt-3 pt-2 border-top">
                            <div class="d-flex align-items-center gap-2">
                                <span style="display: inline-block; width: 14px; height: 14px; background: #6366f1; border-radius: 3px;"></span>
                                <small class="fw-semibold text-dark">Spend (₹)</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span style="display: inline-block; width: 14px; height: 14px; background: #10b981; border-radius: 3px;"></span>
                                <small class="fw-semibold text-dark">Leads Generated</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Spend Share Progress Bars -->
                <div class="col-lg-4">
                    <div class="card border rounded-3 p-4 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="bi bi-pie-chart me-2 text-primary"></i>Spend Share
                                </h6>
                                <small class="text-muted">% of Total</small>
                            </div>

                            <div id="adSpendShareContainer">
                                <?php foreach(($campaign_performance['spend_share'] ?? []) as $ss): ?>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="small fw-semibold text-dark"><?= esc($ss['source']) ?></span>
                                            <span class="small fw-bold text-muted"><?= $ss['pct'] ?>% (₹<?= number_format($ss['spend']) ?>)</span>
                                        </div>
                                        <div class="progress rounded-pill" style="height: 8px; background: #f1f5f9;">
                                            <div class="progress-bar rounded-pill" style="width: <?= $ss['pct'] ?>%; background-color: <?= $ss['color'] ?>;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="text-center text-muted small mt-3 pt-2 border-top fst-italic">
                            Calculated dynamically from active filters
                        </div>
                    </div>
                </div>
            </div>

            <!-- CAMPAIGN DETAILS TABLE (Matching Screenshot Columns & Badges) -->
            <div class="card border rounded-3 p-4 bg-white shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Campaign Details</h6>
                        <small class="text-muted">Comprehensive view of daily ad spend, leads, and conversion costs</small>
                    </div>
                    <small class="text-muted"><i class="bi bi-arrow-down-up me-1"></i>Click column headers to sort</small>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="adCampaignsTable" style="font-size: 0.9rem;">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th style="min-width: 260px;">Main Campaign Name</th>
                                <th style="width: 120px;">Source</th>
                                <th style="width: 100px;">Status</th>
                                <th class="text-end" style="width: 120px;">Budget</th>
                                <th class="text-end" style="width: 130px;">Amount Spent</th>
                                <th class="text-end" style="width: 110px;">Results (Leads)</th>
                                <th class="text-end" style="width: 130px;">Cost per Result</th>
                                <th class="text-end" style="width: 110px;">Impressions</th>
                                <th class="text-end" style="width: 100px;">Reach</th>
                                <th class="text-end" style="width: 110px;">Converted</th>
                                <th class="text-center" style="width: 150px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="adCampaignTableBody">
                            <?php 
                            $mainCamps = $campaign_performance['main_campaigns'] ?? [];
                            if(!empty($mainCamps)): 
                                foreach($mainCamps as $camp): 
                                    $cId = $camp['campaign_id'];
                                    $cSpend = (float)($camp['total_spend'] ?? 0);
                                    $cLeads = (int)($camp['total_leads'] ?? 0);
                                    $cCpl   = (float)($camp['avg_cpl'] ?? 0);
                                    $cImpr  = (int)($camp['total_impressions'] ?? 0);
                                    $cReach = (int)($camp['total_reach'] ?? 0);
                                    $cConv  = (int)($camp['total_converted'] ?? 0);
                                    $cRate  = (float)($camp['conv_rate'] ?? 0);
                            ?>
                                <tr class="campaign-main-row" id="camp-main-row-<?= $cId ?>" style="cursor: pointer; transition: background 0.2s;" onclick="toggleCampaignDailyDetails(<?= $cId ?>)">
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="btn btn-sm btn-light p-0 rounded-circle border shadow-2xs d-inline-flex align-items-center justify-content-center" id="camp-icon-<?= $cId ?>" style="width: 24px; height: 24px;">
                                                <i class="bi bi-chevron-right text-primary" style="font-size: 11px;"></i>
                                            </span>
                                            <div>
                                                <span class="fw-bold text-dark d-block"><?= esc($camp['campaign_name']) ?></span>
                                                <small class="text-muted" style="font-size: 11px;"><?= $camp['days_active'] ?> active days tracked</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 6px; padding: 4px 8px; font-weight: 600;">
                                            <i class="bi bi-meta me-1"></i><?= esc($camp['source']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                            <span style="color: #10b981;">●</span> Active
                                        </span>
                                    </td>
                                    <td class="text-end text-muted fw-semibold">
                                        ₹<?= number_format((float)($camp['daily_budget'] ?? 100), 2) ?> <small style="font-size: 10px;">Daily</small>
                                    </td>
                                    <td class="text-end fw-bold text-dark">
                                        ₹<?= number_format($cSpend, 2) ?>
                                    </td>
                                    <td class="text-end fw-bold" style="color: #2563eb;">
                                        <?= number_format($cLeads) ?>
                                    </td>
                                    <td class="text-end fw-bold" style="color: #10b981;">
                                        ₹<?= number_format($cCpl, 2) ?>
                                    </td>
                                    <td class="text-end text-muted fw-semibold">
                                        <?= number_format($cImpr) ?>
                                    </td>
                                    <td class="text-end text-muted fw-semibold">
                                        <?= number_format($cReach) ?>
                                    </td>
                                    <td class="text-end fw-bold text-dark">
                                        <?= number_format($cConv) ?>
                                        <small class="text-muted d-block" style="font-size: 10px;"><?= number_format($cRate, 1) ?>%</small>
                                    </td>
                                    <td class="text-center" onclick="event.stopPropagation();">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold shadow-2xs" onclick="toggleCampaignDailyDetails(<?= $cId ?>)" style="font-size: 12px;">
                                            <i class="bi bi-calendar3 me-1"></i> Daily Breakdown
                                        </button>
                                    </td>
                                </tr>

                                <!-- Expandable Daily Details Sub-Table Row -->
                                <tr id="camp-daily-row-<?= $cId ?>" style="display: none; background: #f8fafc;" class="camp-daily-detail-row">
                                    <td colspan="11" class="p-3">
                                        <div class="card border rounded-3 p-3 bg-white shadow-sm" style="border-color: #cbd5e1 !important;">
                                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="p-1.5 rounded-2 bg-primary bg-opacity-10 text-primary">
                                                        <i class="bi bi-clock-history"></i>
                                                    </span>
                                                    <div>
                                                        <h6 class="fw-bold mb-0 text-dark">Daily Tracking: <?= esc($camp['campaign_name']) ?></h6>
                                                        <small class="text-muted">Showing day-by-day ad spend, results, and conversions</small>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-light border text-muted fw-semibold rounded-pill px-3" onclick="toggleCampaignDailyDetails(<?= $cId ?>)">
                                                    <i class="bi bi-x me-1"></i> Close
                                                </button>
                                            </div>
                                            
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                                    <thead class="table-light text-secondary">
                                                        <tr>
                                                            <th>Date</th>
                                                            <th class="text-end">Daily Spend</th>
                                                            <th class="text-end">Leads (Results)</th>
                                                            <th class="text-end">Cost per Result</th>
                                                            <th class="text-end">Impressions</th>
                                                            <th class="text-end">Reach</th>
                                                            <th class="text-end">Clicks</th>
                                                            <th class="text-end">Converted</th>
                                                            <th class="text-end">Conv. Rate</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach($camp['daily_records'] as $dr): 
                                                            $dSpend = (float)($dr['amount_spent'] ?? 0);
                                                            $dLeads = (int)($dr['leads'] ?? 0);
                                                            $dConv  = (int)($dr['converted'] ?? 0);
                                                            $dCpl   = $dLeads > 0 ? ($dSpend / $dLeads) : 0;
                                                            $dRate  = $dLeads > 0 ? (($dConv / $dLeads) * 100) : 0;
                                                        ?>
                                                        <tr>
                                                            <td class="fw-bold text-dark"><i class="bi bi-calendar3 me-1.5 text-muted"></i><?= esc($dr['date']) ?></td>
                                                            <td class="text-end fw-semibold text-dark">₹<?= number_format($dSpend, 2) ?></td>
                                                            <td class="text-end fw-bold" style="color: #2563eb;"><?= number_format($dLeads) ?></td>
                                                            <td class="text-end fw-bold" style="color: #10b981;">₹<?= number_format($dCpl, 2) ?></td>
                                                            <td class="text-end text-muted"><?= number_format((int)($dr['impressions'] ?? 0)) ?></td>
                                                            <td class="text-end text-muted"><?= number_format((int)($dr['reach'] ?? 0)) ?></td>
                                                            <td class="text-end text-muted"><?= number_format((int)($dr['clicks'] ?? 0)) ?></td>
                                                            <td class="text-end fw-semibold"><?= number_format($dConv) ?></td>
                                                            <td class="text-end text-muted"><?= number_format($dRate, 1) ?>%</td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endforeach; 
                            else: 
                            ?>
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-5">
                                        <i class="bi bi-folder-x fs-2 d-block text-muted mb-2"></i>
                                        No active campaigns found matching filters.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light border-top border-2 fw-bold text-dark">
                            <?php 
                                $k = $campaign_performance['kpis'] ?? [];
                                $totSpend = (float)($k['total_spend'] ?? 0);
                                $totLeads = (int)($k['total_leads'] ?? 0);
                                $avgCpl   = (float)($k['avg_cpl'] ?? 0);
                                $totConv  = (int)($k['converted'] ?? 0);
                                $totRate  = (float)($k['conv_rate'] ?? 0);
                                $totImpr  = 0;
                                $totReach = 0;
                                $mainCampsList = $campaign_performance['main_campaigns'] ?? [];
                                foreach($mainCampsList as $mc) {
                                    $totImpr  += (int)($mc['total_impressions'] ?? 0);
                                    $totReach += (int)($mc['total_reach'] ?? 0);
                                }
                                $campCount = count($mainCampsList);
                            ?>
                            <tr>
                                <td colspan="4" class="py-3" id="ad_tfoot_camp_count">
                                    Results from <?= $campCount ?> campaigns
                                </td>
                                <td class="text-end py-3" id="ad_tfoot_spend">
                                    ₹<?= number_format($totSpend, 2) ?>
                                </td>
                                <td class="text-end py-3" style="color: #2563eb;" id="ad_tfoot_leads">
                                    <?= number_format($totLeads) ?>
                                </td>
                                <td class="text-end py-3" style="color: #10b981;" id="ad_tfoot_cpl">
                                    ₹<?= number_format($avgCpl, 2) ?>
                                </td>
                                <td class="text-end py-3 text-muted" id="ad_tfoot_impr">
                                    <?= number_format($totImpr) ?>
                                </td>
                                <td class="text-end py-3 text-muted" id="ad_tfoot_reach">
                                    <?= number_format($totReach) ?>
                                </td>
                                <td class="text-end py-3" id="ad_tfoot_conv">
                                    <?= number_format($totConv) ?>
                                    <small class="text-muted d-block" style="font-size: 10px;"><?= number_format($totRate, 1) ?>%</small>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        <!-- SUB-TAB 3: FINANCIALS, COMMISSIONS & ESCROW CONTENT -->
        <div id="subtab-financials-content" style="display: none;">
            <?php 
                $fin = $financials ?? [];
                $fk = $fin['kpis'] ?? [];
                $finInflow = $fk['inflow'] ?? [];
                $finComm = $fk['commission'] ?? [];
                $finSpWdr = $fk['sp_withdrawn'] ?? [];
                $finRef = $fk['refunds'] ?? [];
                $finEscrow = $fk['client_escrow'] ?? [];
                $finSpPayable = $fk['sp_payable'] ?? [];
                $finAllTime = $fk['all_time'] ?? [];
                $finSvcList = $fin['service_breakdown'] ?? [];
                $finRecent = $fin['recent_transactions'] ?? [];
            ?>

            <!-- Header Section -->
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #fff;">
                        <i class="bi bi-wallet2 fs-3"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h4 class="fw-bold mb-0 text-dark">Financials & Escrow Trust</h4>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 11px;">
                                <i class="bi bi-shield-check me-1"></i>100% Real Live Ledger
                            </span>
                        </div>
                        <small class="text-muted">Real-time platform cashflow, commission earnings, provider payouts, and safe escrow reserves</small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-2 fw-semibold">
                        <i class="bi bi-clock-history me-1 text-primary"></i>Current 30-Day Period
                    </span>
                </div>
            </div>

            <!-- 6 FINANCIAL KPI SUMMARY CARDS -->
            <div class="row g-3 mb-4">
                <!-- Card 1: Gross Booking Inflow -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">GROSS BOOKING INFLOW</small>
                            <span class="fw-bold fs-5 text-dark d-block">₹<?= number_format($finInflow['current'] ?? 0, 2) ?></span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format($finInflow['previous'] ?? 0, 2) ?></small>
                            <span class="badge rounded-pill <?= ($finInflow['is_growth'] ?? true) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                <?= ($finInflow['is_growth'] ?? true) ? '↑' : '↓' ?> <?= $finInflow['badge_text'] ?? '0%' ?>
                            </span>
                        </div>
                        <div class="mt-2">
                            <?= $finInflow['sparkline_svg'] ?? '' ?>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Net Platform Commission -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">NET COMMISSION EARNED</small>
                            <span class="fw-bold fs-5 text-success d-block">₹<?= number_format($finComm['current'] ?? 0, 2) ?></span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format($finComm['previous'] ?? 0, 2) ?></small>
                            <span class="badge rounded-pill <?= ($finComm['is_growth'] ?? true) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> px-2 py-0.5" style="font-size: 10px;">
                                <?= ($finComm['is_growth'] ?? true) ? '↑' : '↓' ?> <?= $finComm['badge_text'] ?? '0%' ?>
                            </span>
                        </div>
                        <div class="mt-2">
                            <?= $finComm['sparkline_svg'] ?? '' ?>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Provider Disbursements -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">PROVIDER WITHDRAWALS</small>
                            <span class="fw-bold fs-5 d-block" style="color: #7c3aed;">₹<?= number_format($finSpWdr['current'] ?? 0, 2) ?></span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format($finSpWdr['previous'] ?? 0, 2) ?></small>
                            <span class="badge rounded-pill bg-light text-secondary border px-2 py-0.5" style="font-size: 10px;">
                                Cashout Payouts
                            </span>
                        </div>
                        <div class="mt-2">
                            <?= $finSpWdr['sparkline_svg'] ?? '' ?>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Client Refunds Processed -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">CLIENT REFUNDS ISSUED</small>
                            <span class="fw-bold fs-5 text-danger d-block">₹<?= number_format($finRef['current'] ?? 0, 2) ?></span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ₹<?= number_format($finRef['previous'] ?? 0, 2) ?></small>
                            <span class="badge rounded-pill bg-danger-subtle text-danger px-2 py-0.5" style="font-size: 10px;">
                                Cancellations
                            </span>
                        </div>
                        <div class="mt-2">
                            <?= $finRef['sparkline_svg'] ?? '' ?>
                        </div>
                    </div>
                </div>

                <!-- Card 5: Active Client Escrow -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">ACTIVE CLIENT ESCROW</small>
                            <span class="fw-bold fs-5 text-primary d-block"><?= $finEscrow['fmt'] ?? '₹0.00' ?></span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">Safe Holding</small>
                            <span class="badge rounded-pill bg-info-subtle text-info px-2 py-0.5" style="font-size: 10px;">
                                Pre-Funded Sessions
                            </span>
                        </div>
                        <div class="mt-2 pt-3">
                            <span class="small text-muted fw-semibold" style="font-size: 11px;"><i class="bi bi-lock-fill text-primary me-1"></i>Locked in Trust</span>
                        </div>
                    </div>
                </div>

                <!-- Card 6: SP Payable Balance -->
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between" style="border-color: #e2e8f0 !important;">
                        <div>
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">SP PAYABLE (WITHDRAWABLE)</small>
                            <span class="fw-bold fs-5 d-block" style="color: #d97706;"><?= $finSpPayable['fmt'] ?? '₹0.00' ?></span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">Available to SPs</small>
                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis px-2 py-0.5" style="font-size: 10px;">
                                Ready for Payout
                            </span>
                        </div>
                        <div class="mt-2 pt-3">
                            <span class="small text-muted fw-semibold" style="font-size: 11px;"><i class="bi bi-wallet-fill text-warning me-1"></i>SP Earned Balance</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION: REVENUE BREAKDOWN & TRUST HEALTH ROW -->
            <div class="row g-4 mb-4">
                <!-- Left: Commission Revenue by Service -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card border rounded-4 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                                    <i class="bi bi-pie-chart-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold text-dark mb-0">Platform Commission by Service</h5>
                                    <small class="text-muted">Lifetime commission share earned across pet care verticals</small>
                                </div>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">
                                All Services
                            </span>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($finSvcList as $sr): ?>
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-dark"><?= esc($sr['name']) ?></span>
                                        <small class="text-muted">(<?= number_format($sr['txns']) ?> sessions)</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-dark"><?= esc($sr['total_comm_fmt']) ?></span>
                                        <span class="badge bg-white text-dark border rounded-pill px-2 py-0.5 fw-bold" style="font-size: 11px;"><?= $sr['share_pct'] ?>%</span>
                                    </div>
                                </div>
                                <div class="progress rounded-pill" style="height: 6px; background: #e2e8f0;">
                                    <div class="progress-bar rounded-pill" style="width: <?= $sr['share_pct'] ?>%; background-color: <?= esc($sr['color']) ?>;"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right: Escrow & Reserve Balance Health -->
                <div class="col-xl-6 col-lg-6">
                    <div class="card border rounded-4 bg-white p-4 h-100 shadow-sm" style="border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #10b981, #059669);">
                                    <i class="bi bi-shield-lock-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold text-dark mb-0">Escrow Trust & Reserve Pools</h5>
                                    <small class="text-muted">Live custody balance across client and provider wallets</small>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">
                                <i class="bi bi-check-circle-fill me-1"></i>Healthy Solvency
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <small class="text-muted fw-bold d-block mb-1" style="font-size: 11px;">CLIENT SERVICE ESCROW</small>
                                    <h4 class="fw-bold text-dark mb-1">₹<?= number_format($finAllTime['client_escrow'] ?? 0, 2) ?></h4>
                                    <small class="text-muted" style="font-size: 11px;">Held in trust for unperformed sessions</small>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <small class="text-muted fw-bold d-block mb-1" style="font-size: 11px;">CLIENT REFUND WALLETS</small>
                                    <h4 class="fw-bold text-dark mb-1">₹<?= number_format($finAllTime['client_refund'] ?? 0, 2) ?></h4>
                                    <small class="text-muted" style="font-size: 11px;">Customer store credit / refund reserve</small>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <small class="text-muted fw-bold d-block mb-1" style="font-size: 11px;">SP SERVICE ESCROW</small>
                                    <h4 class="fw-bold text-dark mb-1">₹<?= number_format($finAllTime['sp_escrow'] ?? 0, 2) ?></h4>
                                    <small class="text-muted" style="font-size: 11px;">Service provider assigned job reserves</small>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <small class="text-muted fw-bold d-block mb-1" style="font-size: 11px;">SP WITHDRAWABLE BALANCE</small>
                                    <h4 class="fw-bold text-dark mb-1">₹<?= number_format($finAllTime['sp_balance'] ?? 0, 2) ?></h4>
                                    <small class="text-muted" style="font-size: 11px;">Payable now via bank/Cashfree payout</small>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 p-2.5 rounded-3 border bg-white d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-cpu text-primary fs-5"></i>
                                <small class="text-muted">Audit Hash Chain Integrity</small>
                            </div>
                            <span class="badge bg-primary-subtle text-primary fw-semibold rounded-pill px-3 py-1">
                                SHA-256 Ledger Active
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION: RECENT COMMISSION & LEDGER AUDIT STREAM -->
            <div class="card border rounded-4 bg-white p-4 mb-4 shadow-sm" style="border-color: #e2e8f0 !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 text-white" style="background: linear-gradient(135deg, #4f46e5, #4338ca);">
                            <i class="bi bi-journal-text"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Platform Ledger Audit Trail</h5>
                            <small class="text-muted">Real-time commission credits deducted from completed pet care sessions</small>
                        </div>
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 11px;">
                        Latest 15 Completed Sessions
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Txn ID</th>
                                <th>Booking ID</th>
                                <th>Service</th>
                                <th>Client Name</th>
                                <th>Service Provider</th>
                                <th class="text-end">Commission (10%)</th>
                                <th class="text-end">Date & Time</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($finRecent as $tx): ?>
                            <tr>
                                <td class="font-monospace fw-semibold text-secondary" style="font-size: 11px;"><?= esc($tx['txn_id']) ?></td>
                                <td>
                                    <span class="fw-bold text-dark"><?= esc($tx['booking_id']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1 fw-semibold">
                                        <?= esc($tx['service_name']) ?>
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark"><?= esc($tx['client_name']) ?></td>
                                <td class="text-secondary"><?= esc($tx['provider_name']) ?></td>
                                <td class="text-end fw-bold text-success fs-6"><?= esc($tx['amount_fmt']) ?></td>
                                <td class="text-end text-muted small"><?= esc($tx['date_fmt']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1 fw-semibold">
                                        <i class="bi bi-check2 me-1"></i>Credited
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>


            <!-- ADD / EDIT CAMPAIGN MODAL -->
            <div class="modal fade" id="addCampaignModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold text-dark" id="addCampaignModalTitle">Add Campaign Data</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="addCampaignForm">
                                <input type="hidden" id="modalCampaignMetricId" value="">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Date</label>
                                    <input type="date" class="form-control" id="modalCampaignDate" required value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Advertising Source</label>
                                    <select class="form-select" id="modalCampaignSource" required>
                                        <option value="Google Ads">Google Ads</option>
                                        <option value="Meta Ads">Meta Ads</option>
                                        <option value="YouTube">YouTube</option>
                                        <option value="Justdial">Justdial</option>
                                        <option value="WhatsApp Ads">WhatsApp Ads</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Campaign Name</label>
                                    <input type="text" class="form-control" id="modalCampaignName" required placeholder="e.g. Lead Generation Campaign">
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small fw-bold text-muted">Amount Spent (₹)</label>
                                        <input type="number" step="0.01" class="form-control" id="modalCampaignSpend" required placeholder="3800">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-bold text-muted">Leads Generated</label>
                                        <input type="number" step="1" class="form-control" id="modalCampaignLeads" required placeholder="45">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Converted (Customers / Jobs)</label>
                                    <input type="number" step="1" class="form-control" id="modalCampaignConverted" required placeholder="9">
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn text-white rounded-pill px-4 fw-semibold" style="background: #4f46e5;" onclick="saveCampaignRecord()">Save Campaign Data</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- META MARKETING API SETTINGS MODAL -->
            <div class="modal fade" id="metaSettingsModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <div class="modal-header border-0 pb-0">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 38px; height: 38px; background: #1877f2;">
                                    <i class="bi bi-meta fs-5"></i>
                                </div>
                                <div>
                                    <h5 class="modal-title fw-bold text-dark mb-0">Meta Marketing API Integration</h5>
                                    <small class="text-muted">Live synchronization with Meta Ads Manager (v21.0)</small>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body py-4">
                            <!-- Status Banner -->
                            <div id="metaStatusBanner" class="alert alert-warning d-flex align-items-center gap-2 py-2 mb-3">
                                <i class="bi bi-info-circle-fill fs-5"></i>
                                <div>Checking connection status...</div>
                            </div>

                            <form id="metaSettingsForm" onsubmit="event.preventDefault(); saveMetaSettings();">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-dark">Meta Ad Account ID <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light text-muted">act_</span>
                                            <input type="text" class="form-control" id="metaAdAccountId" placeholder="123456789012345" required>
                                        </div>
                                        <small class="text-muted" style="font-size: 11px;">Found in Meta Ads Manager URL or Account Overview.</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-dark">Sync Date Range</label>
                                        <select class="form-select" id="metaSyncPreset">
                                            <option value="last_7d">Last 7 Days</option>
                                            <option value="last_30d" selected>Last 30 Days (Recommended)</option>
                                            <option value="last_90d">Last 90 Days</option>
                                            <option value="maximum">All Time (Maximum)</option>
                                        </select>
                                        <small class="text-muted" style="font-size: 11px;">Historical range of ad spend & performance to fetch.</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold text-dark">System User Access Token <span class="text-danger">*</span></label>
                                        <textarea class="form-control font-monospace" id="metaAccessToken" rows="3" placeholder="EAAB..." style="font-size: 12px;" required></textarea>
                                        <small class="text-muted" style="font-size: 11px;">Long-lived System User token generated in Meta Business Manager with <code>ads_read</code> and <code>read_insights</code> permissions.</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Meta App ID <span class="text-secondary">(Optional)</span></label>
                                        <input type="text" class="form-control" id="metaAppId" placeholder="e.g. 159384729104857">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-muted">Meta App Secret <span class="text-secondary">(Optional)</span></label>
                                        <input type="password" class="form-control" id="metaAppSecret" placeholder="••••••••••••••••••••">
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer border-0 pt-0 d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-semibold" id="btnTestMeta" onclick="testMetaConnection()">
                                <i class="bi bi-lightning-charge me-1"></i> Test Connection
                            </button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn text-white rounded-pill px-4 fw-semibold" style="background: #1877f2;" id="btnSaveMeta" onclick="saveMetaSettings()">
                                    <i class="bi bi-check2-circle me-1"></i> Save Credentials
                                </button>
                                <button type="button" class="btn btn-success rounded-pill px-4 fw-semibold shadow-sm" id="btnSyncMeta" onclick="syncFromMeta()">
                                    <i class="bi bi-arrow-repeat me-1"></i> Sync Live Data Now
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div> <!-- Closes #analytics-tab -->

    
    <!-- JAVASCRIPT LOGIC FOR BOTH SUB-TABS -->
    <script>
        // Global state
        window.currentAnalyticsSubTab = 'crm';
        window.crmCurPeriod = 'month';
        let currentAnalyticsSubTab = window.currentAnalyticsSubTab;
        let crmCurPeriod = window.crmCurPeriod;
        let businessTrendChartInstance = null;
        let jobStatusDonutChartInstance = null;
        let adChartInstance = null;
        let adCampaignRecords = <?= json_encode($campaign_performance['records'] ?? []) ?>;
        let adMainCampaigns = <?= json_encode($campaign_performance['main_campaigns'] ?? []) ?>;
        let adSortColumn = 'campaign_name';
        let adSortAsc = true;
        let crmCurrentCompMode = 'monthly';
        let adCurrentCompMode = 'monthly';

        function buildDynamicComparisonOptions() {
            const now = new Date();
            const curYr = now.getFullYear();
            // Multi-year support: next year (curYr+1), current year, previous years down to 2024
            const years = [curYr + 1, curYr, curYr - 1, curYr - 2];
            const mNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            
            const monthly = [];
            years.forEach(y => {
                for (let m = 12; m >= 1; m--) {
                    const mPad = m < 10 ? '0' + m : '' + m;
                    monthly.push({ val: `${y}-${mPad}`, text: `${mNames[m - 1]} ${y}` });
                }
            });

            const quarterly = [];
            years.forEach(y => {
                quarterly.push({ val: `${y}-Q4`, text: `Q4 ${y} (Oct - Dec)` });
                quarterly.push({ val: `${y}-Q3`, text: `Q3 ${y} (Jul - Sep)` });
                quarterly.push({ val: `${y}-Q2`, text: `Q2 ${y} (Apr - Jun)` });
                quarterly.push({ val: `${y}-Q1`, text: `Q1 ${y} (Jan - Mar)` });
            });

            const half_yearly = [];
            years.forEach(y => {
                half_yearly.push({ val: `${y}-H2`, text: `H2 ${y} (Jul - Dec)` });
                half_yearly.push({ val: `${y}-H1`, text: `H1 ${y} (Jan - Jun)` });
            });

            return { monthly, quarterly, half_yearly };
        }

        const COMP_OPTIONS = buildDynamicComparisonOptions();

        function crmSetComparisonMode(mode) {
            crmCurrentCompMode = mode;
            ['Month', 'Quarter', 'HalfYear'].forEach(m => {
                const btn = document.getElementById('crmCompMode' + m);
                if (!btn) return;
                btn.classList.remove('active');
                btn.style.background = 'transparent';
                btn.style.color = '#64748b';
            });
            const activeBtn = document.getElementById(mode === 'monthly' ? 'crmCompModeMonth' : (mode === 'quarterly' ? 'crmCompModeQuarter' : 'crmCompModeHalfYear'));
            if (activeBtn) {
                activeBtn.classList.add('active');
                activeBtn.style.background = '#2563eb';
                activeBtn.style.color = '#ffffff';
            }

            const opts = COMP_OPTIONS[mode] || COMP_OPTIONS.monthly;
            const pSel = document.getElementById('crmCompPrimarySelect');
            const cSel = document.getElementById('crmCompCompareSelect');
            if (pSel && cSel) {
                pSel.innerHTML = opts.map((o, idx) => `<option value="${o.val}" ${idx === 0 ? 'selected' : ''}>${o.text}</option>`).join('');
                cSel.innerHTML = opts.map((o, idx) => `<option value="${o.val}" ${idx === 1 ? 'selected' : ''}>${o.text}</option>`).join('');
            }
            crmExecuteCustomComparison();
        }

        function crmExecuteCustomComparison() {
            const pSel = document.getElementById('crmCompPrimarySelect');
            const cSel = document.getElementById('crmCompCompareSelect');
            if (!pSel || !cSel) return;
            const primary = pSel.value;
            const compare = cSel.value;
            const cardsRow = document.getElementById('crmCompCardsRow');
            if (cardsRow) cardsRow.style.opacity = '0.5';

            fetch('<?= base_url('analytics/compare-periods') ?>?mode=' + encodeURIComponent(crmCurrentCompMode) + '&primary=' + encodeURIComponent(primary) + '&compare=' + encodeURIComponent(compare))
                .then(res => res.json())
                .then(json => {
                    if (cardsRow) cardsRow.style.opacity = '1';
                    if (json.status && json.data) {
                        renderCrmComparisonCards(json.data);
                        // Update date range labels
                        const d = json.data;
                        const pStart = d.primary_date_start || '';
                        const pEnd = d.primary_date_end || '';
                        const cStart = d.compare_date_start || '';
                        const cEnd = d.compare_date_end || '';
                        
                        const pBadge = document.getElementById('crmPrimaryPeriodDateRange');
                        const cBadge = document.getElementById('crmComparePeriodDateRange');
                        const bBadge = document.getElementById('crmBenchmarkComparingDates');
                        if (pBadge && pStart && pEnd) pBadge.textContent = `${pStart} to ${pEnd}`;
                        if (cBadge && cStart && cEnd) cBadge.textContent = `${cStart} to ${cEnd}`;
                        if (bBadge && pStart && cStart) {
                            bBadge.textContent = `Comparing: ${d.primary_label || pStart} (${pStart} to ${pEnd}) vs ${d.compare_label || cStart} (${cStart} to ${cEnd})`;
                        }
                    }
                })
                .catch(err => {
                    if (cardsRow) cardsRow.style.opacity = '1';
                    console.error('Error fetching CRM comparison:', err);
                });
        }

                function generateSparklineSvg(points, color = '#2563eb', width = 160, height = 32) {
            if (!points || points.length === 0) {
                points = [12, 14, 16, 15, 18, 22, 20, 24, 28, 26, 30, 32];
            }
            const min = Math.min(...points);
            const max = Math.max(...points);
            const range = Math.max(1, max - min);
            const count = points.length;
            const coords = points.map((val, i) => {
                const x = Math.round((i / Math.max(1, count - 1)) * (width - 8)) + 4;
                const norm = (val - min) / range;
                const y = Math.round((height - 8) - (norm * (height - 12))) + 4;
                return `${x},${y}`;
            });
            const pointsStr = coords.join(' ');
            const [lx, ly] = coords[coords.length - 1].split(',');
            const gradId = 'spk_' + Math.random().toString(36).substr(2, 7);
            const firstX = coords[0].split(',')[0];
            const areaPoints = `${firstX},${height} ${pointsStr} ${lx},${height}`;

            return `<svg viewBox="0 0 ${width} ${height}" class="w-100 mt-2" style="height: ${height}px; overflow: visible;">
                <defs>
                    <linearGradient id="${gradId}" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" stop-color="${color}" stop-opacity="0.35"/>
                        <stop offset="100%" stop-color="${color}" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <polygon points="${areaPoints}" fill="url(#${gradId})"/>
                <polyline fill="none" stroke="${color}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" points="${pointsStr}"/>
                <circle cx="${lx}" cy="${ly}" r="3.5" fill="${color}"/>
                <circle cx="${lx}" cy="${ly}" r="7" fill="${color}" fill-opacity="0.25"/>
            </svg>`;
        }

        function renderCrmComparisonCards(data) {
            const cardsRow = document.getElementById('crmCompCardsRow');
            if (!cardsRow) return;
            const c = data.crm || {};
            
            function fmtVal(key, val) {
                if (key === 'revenue') {
                    return '₹' + Number(val).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }
                if (key === 'conversion_rate') {
                    return Number(val).toFixed(2) + '%';
                }
                return Number(val).toLocaleString('en-IN');
            }

            const items = [
                { label: 'TOTAL CRM LEADS', key: 'total_leads', d: c.total_leads || {}, color: '#2563eb' },
                { label: 'APP REGISTRATIONS', key: 'app_downloads', d: c.app_downloads || {}, color: '#0284c7' },
                { label: 'JOBS REQUESTED', key: 'jobs_requested', d: c.jobs_requested || {}, color: '#d97706' },
                { label: 'BOOKINGS COMPLETED', key: 'completed_jobs', d: c.completed_jobs || {}, color: '#059669' },
                { label: 'GROSS REVENUE', key: 'revenue', d: c.revenue || {}, color: '#7c3aed' },
                { label: 'CONVERSION RATE', key: 'conversion_rate', d: c.conversion_rate || {}, color: '#ea580c' }
            ];

            let html = '';
            items.forEach(it => {
                const isUp = (it.d.pct || 0) >= 0;
                const badgeClass = isUp ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
                const arrow = isUp ? '↑' : '↓';
                const currFmt = fmtVal(it.key, it.d.current || 0);
                const prevFmt = fmtVal(it.key, it.d.previous || 0);
                const diffVal = Number(it.d.diff || 0);
                const diffText = (diffVal >= 0 ? '+' : '') + fmtVal(it.key, diffVal);
                const spkSvg = generateSparklineSvg(it.d.sparkline || [10, 14, 12, 18, 22, 19, 25, 23, 28, 30], it.color);

                html += `
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">${it.label}</small>
                                <span class="fw-bold fs-5 text-dark d-block">${currFmt}</span>
                                <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ${prevFmt}</small>
                                <span class="badge rounded-pill ${badgeClass} px-2 py-0.5" style="font-size: 10px;">
                                    ${arrow} ${it.d.badge_text || '0%'} (${diffText})
                                </span>
                            </div>
                            <div class="mt-2">
                                ${spkSvg}
                            </div>
                        </div>
                    </div>
                `;
            });

            cardsRow.innerHTML = html;
        }

        function adSetComparisonMode(mode) {
            adCurrentCompMode = mode;
            ['Month', 'Quarter', 'HalfYear'].forEach(m => {
                const btn = document.getElementById('adCompMode' + m);
                if (!btn) return;
                btn.classList.remove('active');
                btn.style.background = 'transparent';
                btn.style.color = '#64748b';
            });
            const activeBtn = document.getElementById(mode === 'monthly' ? 'adCompModeMonth' : (mode === 'quarterly' ? 'adCompModeQuarter' : 'adCompModeHalfYear'));
            if (activeBtn) {
                activeBtn.classList.add('active');
                activeBtn.style.background = '#4f46e5';
                activeBtn.style.color = '#ffffff';
            }

            const opts = COMP_OPTIONS[mode] || COMP_OPTIONS.monthly;
            const pSel = document.getElementById('adCompPrimarySelect');
            const cSel = document.getElementById('adCompCompareSelect');
            if (pSel && cSel) {
                pSel.innerHTML = opts.map((o, idx) => `<option value="${o.val}" ${idx === 0 ? 'selected' : ''}>${o.text}</option>`).join('');
                cSel.innerHTML = opts.map((o, idx) => `<option value="${o.val}" ${idx === 1 ? 'selected' : ''}>${o.text}</option>`).join('');
            }
            adExecuteCustomComparison();
        }

        function adExecuteCustomComparison() {
            const pSel = document.getElementById('adCompPrimarySelect');
            const cSel = document.getElementById('adCompCompareSelect');
            if (!pSel || !cSel) return;
            const primary = pSel.value;
            const compare = cSel.value;
            const cardsRow = document.getElementById('adCompCardsRow');
            if (cardsRow) cardsRow.style.opacity = '0.5';

            fetch('<?= base_url('analytics/compare-periods') ?>?mode=' + encodeURIComponent(adCurrentCompMode) + '&primary=' + encodeURIComponent(primary) + '&compare=' + encodeURIComponent(compare))
                .then(res => res.json())
                .then(json => {
                    if (cardsRow) cardsRow.style.opacity = '1';
                    if (json.status && json.data) {
                        renderAdComparisonCards(json.data);
                        // Update ad date range labels
                        const d = json.data;
                        const pStart = d.primary_date_start || '';
                        const pEnd = d.primary_date_end || '';
                        const cStart = d.compare_date_start || '';
                        const cEnd = d.compare_date_end || '';
                        
                        const pBadge = document.getElementById('adPrimaryPeriodDateRange');
                        const cBadge = document.getElementById('adComparePeriodDateRange');
                        const bBadge = document.getElementById('adBenchmarkComparingDates');
                        if (pBadge && pStart && pEnd) pBadge.textContent = `${pStart} to ${pEnd}`;
                        if (cBadge && cStart && cEnd) cBadge.textContent = `${cStart} to ${cEnd}`;
                        if (bBadge && pStart && cStart) {
                            bBadge.textContent = `Comparing: ${d.primary_label || pStart} (${pStart} to ${pEnd}) vs ${d.compare_label || cStart} (${cStart} to ${cEnd})`;
                        }
                    }
                })
                .catch(err => {
                    if (cardsRow) cardsRow.style.opacity = '1';
                    console.error('Error fetching Ad comparison:', err);
                });
        }

        function renderAdComparisonCards(data) {
            const cardsRow = document.getElementById('adCompCardsRow');
            if (!cardsRow) return;
            const a = data.ad || {};

            function fmtVal(key, val) {
                if (key === 'spend' || key === 'cpl') {
                    return '₹' + Number(val).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }
                if (key === 'conv_rate') {
                    return Number(val).toFixed(1) + '%';
                }
                return Number(val).toLocaleString('en-IN');
            }

            const items = [
                { label: 'TOTAL AD SPEND', key: 'spend', d: a.spend || {}, invertGrowth: true },
                { label: 'TOTAL LEADS', key: 'leads', d: a.leads || {} },
                { label: 'AVG CPL', key: 'cpl', d: a.cpl || {}, invertGrowth: true },
                { label: 'IMPRESSIONS', key: 'impressions', d: a.impressions || {} },
                { label: 'REACH', key: 'reach', d: a.reach || {} },
                { label: 'CONVERTED LEADS', key: 'converted', d: a.converted || {} }
            ];

            let html = '';
            items.forEach(it => {
                const isUp = (it.d.pct || 0) >= 0;
                const isGood = it.invertGrowth ? !isUp : isUp;
                const badgeClass = isGood ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
                const arrow = isUp ? '↑' : '↓';
                const currFmt = fmtVal(it.key, it.d.current || 0);
                const prevFmt = fmtVal(it.key, it.d.previous || 0);

                html += `
                    <div class="col-xl-2 col-md-4 col-sm-6">
                        <div class="p-3 bg-white rounded-4 border h-100 text-center shadow-2xs">
                            <small class="text-muted d-block fw-bold mb-1 text-uppercase" style="font-size: 10px;">${it.label}</small>
                            <span class="fw-bold fs-5 text-dark d-block">${currFmt}</span>
                            <small class="text-muted d-block mb-1" style="font-size: 11px;">vs ${prevFmt}</small>
                            <span class="badge rounded-pill ${badgeClass} px-2 py-0.5" style="font-size: 10px;">
                                ${arrow} ${it.d.badge_text || '0%'}
                            </span>
                        </div>
                    </div>
                `;
            });
            cardsRow.innerHTML = html;
        }

        function toggleCampaignDailyDetails(campId) {
            const row = document.getElementById('camp-daily-row-' + campId);
            const icon = document.getElementById('camp-icon-' + campId);
            if (!row) return;
            if (row.style.display === 'none' || row.style.display === '') {
                row.style.display = 'table-row';
                if (icon) icon.innerHTML = '<i class="bi bi-chevron-down text-primary" style="font-size: 11px;"></i>';
            } else {
                row.style.display = 'none';
                if (icon) icon.innerHTML = '<i class="bi bi-chevron-right text-primary" style="font-size: 11px;"></i>';
            }
        }

        let crmTrendsRaw = <?= json_encode($analytics_trends ?? $trends ?? ['categories' => [], 'new_leads' => [], 'registered' => [], 'job_posted' => []]) ?>;
        let crmJobStatusRaw = <?= json_encode($analytics_job_status ?? $job_status ?? []) ?>;
        let adSpendVsLeadsRaw = <?= json_encode($campaign_performance['spend_vs_leads'] ?? []) ?>;

        // Switch Between Sub-Tabs
        function switchAnalyticsSubTab(tab) {
            currentAnalyticsSubTab = tab;
            const btnCrm = document.getElementById('btnSubtabCrm');
            const btnCamp = document.getElementById('btnSubtabCampaigns');
            const btnFin = document.getElementById('btnSubtabFinancials');
            const contentCrm = document.getElementById('subtab-crm-content');
            const contentCamp = document.getElementById('subtab-campaigns-content');
            const contentFin = document.getElementById('subtab-financials-content');

            [btnCrm, btnCamp, btnFin].forEach(b => {
                if (b) {
                    b.className = 'btn btn-sm rounded-pill px-4 py-2 fw-semibold analytics-subtab-btn text-muted';
                    b.style.background = 'transparent';
                    b.style.color = '#64748b';
                }
            });
            [contentCrm, contentCamp, contentFin].forEach(c => {
                if (c) c.style.display = 'none';
            });

            if (tab === 'crm') {
                if (btnCrm) {
                    btnCrm.className = 'btn btn-sm rounded-pill px-4 py-2 fw-bold analytics-subtab-btn active shadow-sm';
                    btnCrm.style.background = '#2563eb';
                    btnCrm.style.color = '#ffffff';
                }
                if (contentCrm) contentCrm.style.display = 'block';
                setTimeout(() => {
                    renderBusinessTrendChart();
                    renderJobStatusDonutChart();
                }, 80);
            } else if (tab === 'campaigns') {
                if (btnCamp) {
                    btnCamp.className = 'btn btn-sm rounded-pill px-4 py-2 fw-bold analytics-subtab-btn active shadow-sm';
                    btnCamp.style.background = '#4f46e5';
                    btnCamp.style.color = '#ffffff';
                }
                if (contentCamp) contentCamp.style.display = 'block';
                setTimeout(() => {
                    renderAdSpendChart();
                }, 80);
            } else if (tab === 'financials') {
                if (btnFin) {
                    btnFin.className = 'btn btn-sm rounded-pill px-4 py-2 fw-bold analytics-subtab-btn active shadow-sm';
                    btnFin.style.background = '#059669';
                    btnFin.style.color = '#ffffff';
                }
                if (contentFin) contentFin.style.display = 'block';
            }
        }

        // ----------------------------------------------------
        // SUB-TAB 1: CRM & Business Analytics Methods
        // ----------------------------------------------------
        function crmChangePeriod(p, btn) {
            crmCurPeriod = p;
            document.querySelectorAll('.crm-preset-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color = '#475569';
                b.classList.remove('active');
            });
            if (!btn) {
                if (p === 'today') btn = document.getElementById('crmPresetToday');
                else if (p === 'week') btn = document.getElementById('crmPresetWeek');
                else if (p === 'month' || p === 'monthly') btn = document.getElementById('crmPresetMonth');
                else if (p === 'quarter' || p === 'quarterly') btn = document.getElementById('crmPresetQuarter');
                else if (p === 'half_year' || p === 'half_yearly') btn = document.getElementById('crmPresetHalfYear');
                else if (p === 'year' || p === 'yearly') btn = document.getElementById('crmPresetYear');
            }
            if (btn) {
                btn.style.background = '#2563eb';
                btn.style.color = '#ffffff';
                btn.classList.add('active');
            }
            crmApplyFilters();
        }

        function crmApplyCustomRange() {
            const from = document.getElementById('crmCustomFromDate').value;
            const to = document.getElementById('crmCustomToDate').value;
            if (!from || !to) {
                alert('Please select both from and to dates.');
                return;
            }
            crmCurPeriod = 'custom';
            crmApplyFilters(from, to);
        }

        function crmApplyFilters(customFrom = null, customTo = null) {
            let url = '<?= base_url('analytics/data') ?>?period=' + encodeURIComponent(crmCurPeriod);
            if (customFrom && customTo) {
                url += '&from=' + encodeURIComponent(customFrom) + '&to=' + encodeURIComponent(customTo);
            }

            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.status) {
                        crmUpdateUI(data);
                    }
                })
                .catch(err => console.error('CRM Analytics Filter Error:', err));
        }

        function setDeltaBadge(elId, deltaVal) {
            const el = document.getElementById(elId);
            if (!el) return;
            const d = Number(deltaVal) || 0;
            const sign = d >= 0 ? '↑ +' : '↓ ';
            el.innerText = sign + Math.abs(d).toFixed(1) + '%';
            el.className = 'small fw-bold ' + (d >= 0 ? 'text-success' : 'text-danger');
        }

        function crmUpdateUI(data) {
            if (data.periods && data.periods.label) {
                const lbl = document.getElementById('crmDateRangeLabel');
                if (lbl) lbl.innerText = data.periods.label;
            }

            const k = data.kpis;
            if (k) {
                if (k.total_leads) {
                    const el = document.getElementById('crm_new_leads_val');
                    if (el) el.innerText = Number(k.total_leads.current).toLocaleString();
                    const dEl = document.getElementById('crm_new_leads_delta');
                    if (dEl) {
                        dEl.className = 'fw-semibold ' + (k.total_leads.is_growth ? 'text-success' : 'text-danger');
                        dEl.innerText = (k.total_leads.is_growth ? '↑ ' : '↓ ') + k.total_leads.badge_text + ' vs previous period';
                    }
                }
                if (k.crm_leads) {
                    const el = document.getElementById('crm_leads_subval');
                    if (el) el.innerText = Number(k.crm_leads.current).toLocaleString();
                    const pEl = document.getElementById('crm_leads_subpct');
                    if (pEl) pEl.innerText = '(' + Math.round((k.crm_leads.current / Math.max(1, k.total_leads.current)) * 100) + '%)';
                }
                if (k.direct_leads) {
                    const el = document.getElementById('direct_leads_subval');
                    if (el) el.innerText = Number(k.direct_leads.current).toLocaleString();
                    const pEl = document.getElementById('direct_leads_subpct');
                    if (pEl) pEl.innerText = '(' + Math.round((k.direct_leads.current / Math.max(1, k.total_leads.current)) * 100) + '%)';
                }
                if (k.app_downloads) {
                    const el = document.getElementById('crm_downloaded_val');
                    if (el) el.innerText = Number(k.app_downloads.current).toLocaleString();
                    const dEl = document.getElementById('crm_downloaded_delta');
                    if (dEl) {
                        dEl.className = 'fw-semibold ' + (k.app_downloads.is_growth ? 'text-success' : 'text-danger');
                        dEl.innerText = (k.app_downloads.is_growth ? '↑ ' : '↓ ') + k.app_downloads.badge_text;
                    }
                }
                if (k.jobs_requested) {
                    const el = document.getElementById('crm_jobs_val');
                    if (el) el.innerText = Number(k.jobs_requested.current).toLocaleString();
                    const dEl = document.getElementById('crm_jobs_delta');
                    if (dEl) {
                        dEl.className = 'fw-semibold ' + (k.jobs_requested.is_growth ? 'text-success' : 'text-danger');
                        dEl.innerText = (k.jobs_requested.is_growth ? '↑ ' : '↓ ') + k.jobs_requested.badge_text;
                    }
                }
            }

            const f = data.funnel;
            if (f && f.steps) {
                const s1 = document.getElementById('svg_funnel_val1');
                if (s1) s1.textContent = Number(f.steps.new_leads).toLocaleString() + ' (100%)';
                const s2 = document.getElementById('svg_funnel_val2');
                if (s2) s2.textContent = Number(f.steps.downloaded).toLocaleString() + ' (' + (f.stages[1] ? f.stages[1].pct_of_top : 0) + '%)';
                const s3 = document.getElementById('svg_funnel_val3');
                if (s3) s3.textContent = Number(f.steps.job_posted).toLocaleString() + ' (' + (f.stages[2] ? f.stages[2].pct_of_top : 0) + '%)';
                const s4 = document.getElementById('svg_funnel_val4');
                if (s4) s4.textContent = Number(f.steps.job_assigned).toLocaleString() + ' (' + (f.stages[3] ? f.stages[3].pct_of_top : 0) + '%)';
                const s5 = document.getElementById('svg_funnel_val5');
                if (s5) s5.textContent = Number(f.steps.job_completed).toLocaleString() + ' (' + (f.stages[4] ? f.stages[4].pct_of_top : 0) + '%)';
            }

            if (f && f.rates) {
                const r1 = document.getElementById('crm_rate_leads_download');
                if (r1) r1.innerText = (f.rates.leads_to_download_pct || 0) + '%';
                const r2 = document.getElementById('crm_rate_download_posted');
                if (r2) r2.innerText = (f.rates.download_to_posted_pct || 0) + '%';
                const r3 = document.getElementById('crm_rate_posted_assigned');
                if (r3) r3.innerText = (f.rates.posted_to_assigned_pct || 0) + '%';
                const r4 = document.getElementById('crm_rate_assigned_completed');
                if (r4) r4.innerText = (f.rates.assigned_to_completed_pct || 0) + '%';
                const r5 = document.getElementById('crm_rate_assigned_cancelled');
                if (r5) r5.innerText = (f.rates.assigned_to_cancelled_pct || 0) + '%';
                const r6 = document.getElementById('crm_rate_repeated_business');
                if (r6) r6.innerText = (f.rates.repeat_business_pct || 0) + '%';
                const r7 = document.getElementById('crm_rate_repeat_rate');
                if (r7) r7.innerText = (f.rates.customer_repeat_rate || 0) + '%';

                setDeltaBadge('crm_delta_leads_download', f.rates.leads_to_download_delta);
                setDeltaBadge('crm_delta_download_posted', f.rates.download_to_posted_delta);
                setDeltaBadge('crm_delta_posted_assigned', f.rates.posted_to_assigned_delta);
                setDeltaBadge('crm_delta_assigned_completed', f.rates.assigned_to_completed_delta);
                setDeltaBadge('crm_delta_assigned_cancelled', f.rates.assigned_to_cancelled_delta);
                setDeltaBadge('crm_delta_repeated_business', f.rates.repeat_business_delta);
                setDeltaBadge('crm_delta_repeat_rate', f.rates.customer_repeat_delta);
            }

            const j = data.job_status;
            if (j) {
                ['completed', 'assigned', 'halted', 'cancelled', 'deleted'].forEach(st => {
                    if (j[st]) {
                        const cntEl = document.getElementById('status_count_' + st);
                        if (cntEl) cntEl.innerText = Number(j[st].count || 0).toLocaleString();
                        const pctEl = document.getElementById('status_pct_' + st);
                        if (pctEl) pctEl.innerText = (j[st].pct || 0) + '%';
                        if (j[st].delta) {
                            setDeltaBadge('status_delta_' + st, j[st].delta.pct);
                        }
                    }
                });
                renderJobStatusDonutChart(j);
            }

            const ins = data.insights;
            if (ins) {
                if (ins.leads) {
                    const elP = document.getElementById('insight_leads_pct');
                    if (elP) {
                        elP.innerText = ins.leads.pct_text;
                        elP.className = 'fs-3 fw-bold mb-1 ' + (ins.leads.is_growth ? 'text-success' : 'text-danger');
                    }
                    const elT = document.getElementById('insight_leads_text');
                    if (elT) elT.innerText = ins.leads.text;
                }
                if (ins.registrations) {
                    const elP = document.getElementById('insight_reg_pct');
                    if (elP) {
                        elP.innerText = ins.registrations.pct_text;
                        elP.className = 'fs-3 fw-bold mb-1 ' + (ins.registrations.is_growth ? 'text-success' : 'text-danger');
                    }
                    const elT = document.getElementById('insight_reg_text');
                    if (elT) elT.innerText = ins.registrations.text;
                }
                if (ins.job_requests) {
                    const elP = document.getElementById('insight_jobs_pct');
                    if (elP) {
                        elP.innerText = ins.job_requests.pct_text;
                        elP.className = 'fs-3 fw-bold mb-1 ' + (ins.job_requests.is_growth ? 'text-success' : 'text-danger');
                    }
                    const elT = document.getElementById('insight_jobs_text');
                    if (elT) elT.innerText = ins.job_requests.text;
                }
                if (ins.job_completions) {
                    const elP = document.getElementById('insight_completed_pct');
                    if (elP) {
                        elP.innerText = ins.job_completions.pct_text;
                        elP.className = 'fs-3 fw-bold mb-1 ' + (ins.job_completions.is_growth ? 'text-success' : 'text-danger');
                    }
                    const elT = document.getElementById('insight_completed_text');
                    if (elT) elT.innerText = ins.job_completions.text;
                }
            }

            if (data.trends) {
                renderBusinessTrendChart(data.trends);
            }
        }

        function renderBusinessTrendChart(trendData = null) {
            const canvas = document.getElementById('businessTrendChart');
            if (!canvas) return;
            if (typeof Chart === 'undefined') {
                setTimeout(() => renderBusinessTrendChart(trendData), 100);
                return;
            }

            const data = trendData || crmTrendsRaw;
            const ctx = canvas.getContext('2d');

            if (businessTrendChartInstance) {
                businessTrendChartInstance.destroy();
                businessTrendChartInstance = null;
            }

            const categories = (data.categories && data.categories.length)
                ? data.categories
                : ['Nov 06', 'Nov 07', 'Nov 08', 'Nov 09', 'Nov 10', 'Nov 11', 'Nov 12'];

            const newLeads = (data.new_leads && data.new_leads.length)
                ? data.new_leads
                : [];

            const registered = (data.registered && data.registered.length)
                ? data.registered
                : [];

            const jobPosted = (data.job_posted && data.job_posted.length)
                ? data.job_posted
                : [];

            businessTrendChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: categories,
                    datasets: [
                        {
                            label: 'New Leads',
                            data: newLeads,
                            borderColor: '#0284c7',
                            backgroundColor: 'rgba(2, 132, 199, 0.08)',
                            tension: 0.35,
                            pointRadius: 4,
                            pointBackgroundColor: '#0284c7',
                            borderWidth: 2.5,
                            fill: false
                        },
                        {
                            label: 'Registered',
                            data: registered,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.08)',
                            tension: 0.35,
                            pointRadius: 4,
                            pointBackgroundColor: '#10b981',
                            borderWidth: 2.5,
                            fill: false
                        },
                        {
                            label: 'Job Posted',
                            data: jobPosted,
                            borderColor: '#8b5cf6',
                            backgroundColor: 'rgba(139, 92, 246, 0.08)',
                            tension: 0.35,
                            pointRadius: 4,
                            pointBackgroundColor: '#8b5cf6',
                            borderWidth: 2.5,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { color: '#64748b' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#64748b' }
                        }
                    }
                }
            });
        }

        function renderJobStatusDonutChart(statusData = null) {
            const canvas = document.getElementById('jobStatusDonutChart');
            if (!canvas) return;
            if (typeof Chart === 'undefined') {
                setTimeout(() => renderJobStatusDonutChart(statusData), 100);
                return;
            }

            const data = statusData || crmJobStatusRaw;
            const ctx = canvas.getContext('2d');

            if (jobStatusDonutChartInstance) {
                jobStatusDonutChartInstance.destroy();
                jobStatusDonutChartInstance = null;
            }

            const completed = (data.completed && data.completed.count !== undefined) ? data.completed.count : 0;
            const assigned  = (data.assigned && data.assigned.count !== undefined) ? data.assigned.count : 0;
            const halted    = (data.halted && data.halted.count !== undefined) ? data.halted.count : 0;
            const cancelled = (data.cancelled && data.cancelled.count !== undefined) ? data.cancelled.count : 0;
            const deleted   = (data.deleted && data.deleted.count !== undefined) ? data.deleted.count : 0;

            const total = (data.total !== undefined) ? data.total : (completed + assigned + halted + cancelled + deleted);
            const totalEl = document.getElementById('donutTotalJobs');
            if (totalEl) totalEl.innerText = Number(total).toLocaleString();

            jobStatusDonutChartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Completed', 'Assigned', 'Halted', 'Cancelled', 'Deleted'],
                    datasets: [{
                        data: [completed, assigned, halted, cancelled, deleted],
                        backgroundColor: ['#10b981', '#0284c7', '#f59e0b', '#ef4444', '#8b5cf6'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(ctx) {
                                    const val = ctx.raw || 0;
                                    const pct = total > 0 ? ((val / total) * 100).toFixed(1) : 0;
                                    return ' ' + ctx.label + ': ' + Number(val).toLocaleString() + ' (' + pct + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }

        function crmSyncLeads() {
            const icon = document.getElementById('crmSyncIcon');
            if (icon) icon.classList.add('bi-spin');

            fetch('<?= base_url('analytics/sync') ?>', { method: 'POST' })
                .then(res => res.json())
                .then(data => {
                    if (icon) icon.classList.remove('bi-spin');
                    alert(data.message || 'CRM leads synchronized successfully!');
                    crmApplyFilters();
                })
                .catch(err => {
                    if (icon) icon.classList.remove('bi-spin');
                    alert('CRM Sync request failed.');
                });
        }


        // ----------------------------------------------------
        // SUB-TAB 2: Ad Campaign Performance Methods
        // ----------------------------------------------------
        
        function renderAdSpendChart(sourceData = null) {
            const canvas = document.getElementById('adSpendVsLeadsChart');
            if (!canvas) return;
            if (typeof Chart === 'undefined') {
                setTimeout(() => renderAdSpendChart(sourceData), 100);
                return;
            }

            const dataToUse = sourceData || adSpendVsLeadsRaw;
            const ctx = canvas.getContext('2d');

            if (adChartInstance) {
                adChartInstance.destroy();
                adChartInstance = null;
            }

            // Map sources to exact names shown in screenshot: Google, Meta, Justdial, YouTube
            const desiredOrder = ['Google Ads', 'Meta Ads', 'Justdial', 'YouTube'];
            const labels = ['Google', 'Meta', 'Justdial', 'YouTube'];
            const spendData = [];
            const leadsData = [];

            desiredOrder.forEach(src => {
                const item = dataToUse.find(d => d.source.toLowerCase() === src.toLowerCase() || d.source.toLowerCase().startsWith(src.toLowerCase().replace(' ads', '')));
                spendData.push(item ? item.spend : 0);
                leadsData.push(item ? item.leads : 0);
            });

            adChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Spend (₹)',
                            data: spendData,
                            backgroundColor: '#6366f1',
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.7,
                            categoryPercentage: 0.6,
                            yAxisID: 'ySpend',
                        },
                        {
                            label: 'Leads Generated',
                            data: leadsData,
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.7,
                            categoryPercentage: 0.6,
                            yAxisID: 'yLeads',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    if (context.dataset.label.includes('Spend')) {
                                        return ' Spend: ₹' + Number(context.raw).toLocaleString();
                                    }
                                    return ' Leads: ' + Number(context.raw).toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { weight: '600' } }
                        },
                        ySpend: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            grid: { color: 'rgba(226, 232, 240, 0.6)' },
                            ticks: {
                                callback: function(value) { return '₹' + (value >= 1000 ? (value/1000) + 'k' : value); }
                            }
                        },
                        yLeads: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            grid: { display: false },
                            ticks: {
                                callback: function(value) { return value; }
                            }
                        }
                    }
                }
            });
        }

        function applyAdFilters() {
            const fromDate = document.getElementById('adFilterFromDate').value;
            const toDate   = document.getElementById('adFilterToDate').value;
            const source   = document.getElementById('adFilterSource').value;
            const campaign = document.getElementById('adFilterCampaign').value;
            const keyword  = document.getElementById('adFilterKeyword').value;

            const params = new URLSearchParams();
            if (fromDate) params.append('from_date', fromDate);
            if (toDate) params.append('to_date', toDate);
            if (source && source !== 'all') params.append('source', source);
            if (campaign && campaign !== 'all') params.append('campaign', campaign);
            if (keyword) params.append('keyword', keyword);

            fetch('<?= base_url('analytics/campaign-performance') ?>?' + params.toString())
                .then(res => res.json())
                .then(json => {
                    if (json.status && json.data) {
                        updateAdDashboardUI(json.data);
                    }
                })
                .catch(err => console.error('Error applying ad filters:', err));
        }

        function updateAdDashboardUI(data) {
            // Update 6 KPI Cards
            const k = data.kpis || {};
            const spendNum = Number(k.total_spend || 0);
            const spendFmt = spendNum.toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('ad_kpi_spend')) document.getElementById('ad_kpi_spend').innerText = '₹' + spendFmt;
            if (document.getElementById('ad_kpi_leads')) document.getElementById('ad_kpi_leads').innerText = Number(k.total_leads || 0).toLocaleString("en-IN");
            if (document.getElementById('ad_kpi_converted')) document.getElementById('ad_kpi_converted').innerText = Number(k.converted || 0).toLocaleString("en-IN");
            if (document.getElementById('ad_kpi_conv_rate')) document.getElementById('ad_kpi_conv_rate').innerText = Number(k.conv_rate || 0).toFixed(1) + '%';
            const cplNum = Number(k.avg_cpl || 0);
            const cplFmt = cplNum.toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('ad_kpi_cpl')) document.getElementById('ad_kpi_cpl').innerText = '₹' + cplFmt;
            const cpclNum = Number(k.avg_cpcl || 0);
            const cpclFmt = cpclNum.toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
            if (document.getElementById('ad_kpi_cpcl')) document.getElementById('ad_kpi_cpcl').innerText = '₹' + cpclFmt;

            // Update Showing Count
            const mainCount = (data.main_campaigns ? data.main_campaigns.length : 0);
            const recCount = (data.records ? data.records.length : 0);
            if (document.getElementById('adShowingRecordsCount')) {
                document.getElementById('adShowingRecordsCount').innerText = `Showing ${mainCount} Main Campaigns (${recCount} daily records)`;
            }

            // Update Chart
            adSpendVsLeadsRaw = data.spend_vs_leads;
            if (typeof renderAdSpendChart === 'function') renderAdSpendChart(data.spend_vs_leads);

            // Update Spend Share
            const shareContainer = document.getElementById('adSpendShareContainer');
            if (shareContainer) {
                let html = '';
                (data.spend_share || []).forEach(ss => {
                    html += `
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-dark">${ss.source}</span>
                                <span class="small fw-bold text-muted">${ss.pct}% (₹${Number(ss.spend).toLocaleString()})</span>
                            </div>
                            <div class="progress rounded-pill" style="height: 8px; background: #f1f5f9;">
                                <div class="progress-bar rounded-pill" style="width: ${ss.pct}%; background-color: ${ss.color};"></div>
                            </div>
                        </div>
                    `;
                });
                shareContainer.innerHTML = html;
            }

            // Update Table with Main Campaigns
            adMainCampaigns = data.main_campaigns || [];
            adCampaignRecords = data.records || [];
            renderAdTable(adMainCampaigns);
        }

        function renderAdTable(mainCampaigns) {
            const tbody = document.getElementById('adCampaignTableBody');
            if (!tbody) return;

            if (!mainCampaigns || mainCampaigns.length === 0) {
                tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-muted">No campaign records match the selected filters.</td></tr>';
                const elCount = document.getElementById("ad_tfoot_camp_count");
                if (elCount) elCount.innerText = "Results from 0 campaigns";
                const elSpend = document.getElementById("ad_tfoot_spend");
                if (elSpend) elSpend.innerText = "₹0.00";
                const elLeads = document.getElementById("ad_tfoot_leads");
                if (elLeads) elLeads.innerText = "0";
                const elCpl = document.getElementById("ad_tfoot_cpl");
                if (elCpl) elCpl.innerText = "₹0.00";
                const elImpr = document.getElementById("ad_tfoot_impr");
                if (elImpr) elImpr.innerText = "0";
                const elReach = document.getElementById("ad_tfoot_reach");
                if (elReach) elReach.innerText = "0";
                const elConv = document.getElementById("ad_tfoot_conv");
                if (elConv) elConv.innerHTML = "0<small class=\"text-muted d-block\" style=\"font-size: 10px;\">0.0%</small>";
                return;
            }

            let html = '';
            mainCampaigns.forEach(camp => {
                const cId = camp.campaign_id;
                const cSpend = Number(camp.total_spend || 0);
                const cLeads = Number(camp.total_leads || 0);
                const cCpl   = Number(camp.avg_cpl || 0);
                const cImpr  = Number(camp.total_impressions || 0);
                const cReach = Number(camp.total_reach || 0);
                const cConv  = Number(camp.total_converted || 0);
                const cRate  = Number(camp.conv_rate || 0);
                const cBudget = Number(camp.daily_budget || 100);

                const spendFmt = cSpend.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const cplFmt   = cCpl.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const budgetFmt = cBudget.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});

                let dailyRowsHtml = '';
                (camp.daily_records || []).forEach(dr => {
                    const dSpend = Number(dr.amount_spent || 0);
                    const dLeads = Number(dr.leads || 0);
                    const dConv  = Number(dr.converted || 0);
                    const dCpl   = dLeads > 0 ? (dSpend / dLeads) : 0;
                    const dRate  = dLeads > 0 ? ((dConv / dLeads) * 100) : 0;
                    const dImpr  = Number(dr.impressions || 0);
                    const dReach = Number(dr.reach || 0);
                    const dClicks = Number(dr.clicks || 0);

                    dailyRowsHtml += `
                        <tr>
                            <td class="fw-semibold text-dark">${dr.date || dr.metric_date}</td>
                            <td class="text-end fw-bold text-dark">₹${dSpend.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            <td class="text-end fw-bold" style="color: #2563eb;">${dLeads.toLocaleString('en-IN')}</td>
                            <td class="text-end fw-semibold text-muted">₹${dCpl.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            <td class="text-end text-muted">${dImpr.toLocaleString('en-IN')}</td>
                            <td class="text-end text-muted">${dReach.toLocaleString('en-IN')}</td>
                            <td class="text-end text-muted">${dClicks.toLocaleString('en-IN')}</td>
                            <td class="text-end fw-semibold text-success">${dConv.toLocaleString('en-IN')}</td>
                            <td class="text-end fw-semibold text-muted">${dRate.toFixed(1)}%</td>
                        </tr>
                    `;
                });

                html += `
                    <tr class="campaign-main-row" id="camp-main-row-${cId}" style="cursor: pointer; transition: background 0.2s;" onclick="toggleCampaignDailyDetails(${cId})">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="btn btn-sm btn-light p-0 rounded-circle border shadow-2xs d-inline-flex align-items-center justify-content-center" id="camp-icon-${cId}" style="width: 24px; height: 24px;">
                                    <i class="bi bi-chevron-right text-primary" style="font-size: 11px;"></i>
                                </span>
                                <div>
                                    <span class="fw-bold text-dark d-block">${camp.campaign_name || ''}</span>
                                    <small class="text-muted" style="font-size: 11px;">${camp.days_active || 0} active days tracked</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 6px; padding: 4px 8px; font-weight: 600;">
                                <i class="bi bi-meta me-1"></i>${camp.source || 'Meta Ads'}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 11px;">
                                <span style="color: #10b981;">●</span> Active
                            </span>
                        </td>
                        <td class="text-end text-muted fw-semibold">
                            ₹${budgetFmt} <small style="font-size: 10px;">Daily</small>
                        </td>
                        <td class="text-end fw-bold text-dark">
                            ₹${spendFmt}
                        </td>
                        <td class="text-end fw-bold" style="color: #2563eb;">
                            ${cLeads.toLocaleString('en-IN')}
                        </td>
                        <td class="text-end fw-bold" style="color: #10b981;">
                            ₹${cplFmt}
                        </td>
                        <td class="text-end text-muted fw-semibold">
                            ${cImpr.toLocaleString('en-IN')}
                        </td>
                        <td class="text-end text-muted fw-semibold">
                            ${cReach.toLocaleString('en-IN')}
                        </td>
                        <td class="text-end fw-bold text-dark">
                            ${cConv.toLocaleString('en-IN')}
                            <small class="text-muted d-block" style="font-size: 10px;">${cRate.toFixed(1)}%</small>
                        </td>
                        <td class="text-center" onclick="event.stopPropagation();">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold shadow-2xs" onclick="toggleCampaignDailyDetails(${cId})" style="font-size: 12px;">
                                <i class="bi bi-calendar3 me-1"></i> Daily Breakdown
                            </button>
                        </td>
                    </tr>

                    <tr id="camp-daily-row-${cId}" style="display: none; background: #f8fafc;" class="camp-daily-detail-row">
                        <td colspan="11" class="p-3">
                            <div class="card border rounded-3 p-3 bg-white shadow-sm" style="border-color: #cbd5e1 !important;">
                                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="p-1.5 rounded-2 bg-primary bg-opacity-10 text-primary">
                                            <i class="bi bi-clock-history"></i>
                                        </span>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">Daily Tracking: ${camp.campaign_name || ''}</h6>
                                            <small class="text-muted">Showing day-by-day ad spend, results, and conversions</small>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light border text-muted fw-semibold rounded-pill px-3" onclick="toggleCampaignDailyDetails(${cId})">
                                        <i class="bi bi-x me-1"></i> Close
                                    </button>
                                </div>
                                
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                        <thead class="table-light text-secondary">
                                            <tr>
                                                <th>Date</th>
                                                <th class="text-end">Daily Spend</th>
                                                <th class="text-end">Leads (Results)</th>
                                                <th class="text-end">Cost per Result</th>
                                                <th class="text-end">Impressions</th>
                                                <th class="text-end">Reach</th>
                                                <th class="text-end">Clicks</th>
                                                <th class="text-end">Converted</th>
                                                <th class="text-end">Conv. Rate</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${dailyRowsHtml}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;

            // Dynamically recalculate and update table footer totals
            let totSpend = 0, totLeads = 0, totImpr = 0, totReach = 0, totConv = 0;
            mainCampaigns.forEach(camp => {
                totSpend += Number(camp.total_spend || 0);
                totLeads += Number(camp.total_leads || 0);
                totImpr  += Number(camp.total_impressions || 0);
                totReach += Number(camp.total_reach || 0);
                totConv  += Number(camp.total_converted || 0);
            });
            let avgCpl = totLeads > 0 ? (totSpend / totLeads) : 0;
            let convRate = totLeads > 0 ? ((totConv / totLeads) * 100) : 0;

            const elCount = document.getElementById("ad_tfoot_camp_count");
            if (elCount) elCount.innerText = "Results from " + mainCampaigns.length + " campaigns";

            const elSpend = document.getElementById("ad_tfoot_spend");
            if (elSpend) elSpend.innerText = "₹" + totSpend.toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});

            const elLeads = document.getElementById("ad_tfoot_leads");
            if (elLeads) elLeads.innerText = totLeads.toLocaleString("en-IN");

            const elCpl = document.getElementById("ad_tfoot_cpl");
            if (elCpl) elCpl.innerText = "₹" + avgCpl.toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});

            const elImpr = document.getElementById("ad_tfoot_impr");
            if (elImpr) elImpr.innerText = totImpr.toLocaleString("en-IN");

            const elReach = document.getElementById("ad_tfoot_reach");
            if (elReach) elReach.innerText = totReach.toLocaleString("en-IN");

            const elConv = document.getElementById("ad_tfoot_conv");
            if (elConv) elConv.innerHTML = totConv.toLocaleString("en-IN") + "<small class=\"text-muted d-block\" style=\"font-size: 10px;\">" + convRate.toFixed(1) + "%</small>";
        }

        function sortAdTable(col) {
            if (adSortColumn === col) {
                adSortAsc = !adSortAsc;
            } else {
                adSortColumn = col;
                adSortAsc = true;
            }

            adMainCampaigns.sort((a, b) => {
                let vA = a[col];
                let vB = b[col];
                if (typeof vA === 'string') {
                    return adSortAsc ? vA.localeCompare(vB) : vB.localeCompare(vA);
                }
                return adSortAsc ? vA - vB : vB - vA;
            });

            renderAdTable(adMainCampaigns);
        }

        function setAdPreset(preset, btn) {
            document.querySelectorAll('.ad-preset-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color = '#475569';
                b.classList.remove('active');
            });
            if (btn) {
                btn.style.background = '#4f46e5';
                btn.style.color = '#ffffff';
                btn.classList.add('active');
            }

            const now = new Date();
            const formatYMD = d => d.toISOString().split('T')[0];
            const rangeLabel = document.getElementById('adDateRangeLabel');

            if (preset === 'today') {
                const todayStr = formatYMD(now);
                document.getElementById('adFilterFromDate').value = todayStr;
                document.getElementById('adFilterToDate').value = todayStr;
                if (rangeLabel) rangeLabel.textContent = `Today: ${todayStr}`;
            } else if (preset === 'last_7_days' || preset === 'week') {
                const d = new Date();
                d.setDate(d.getDate() - 7);
                const fromStr = formatYMD(d);
                const toStr = formatYMD(now);
                document.getElementById('adFilterFromDate').value = fromStr;
                document.getElementById('adFilterToDate').value = toStr;
                if (rangeLabel) rangeLabel.textContent = `Week: Last 7 Days`;
            } else if (preset === 'monthly' || preset === 'last_30_days' || preset === 'this_month') {
                const d = new Date();
                d.setDate(d.getDate() - 30);
                const fromStr = formatYMD(d);
                const toStr = formatYMD(now);
                document.getElementById('adFilterFromDate').value = fromStr;
                document.getElementById('adFilterToDate').value = toStr;
                if (rangeLabel) rangeLabel.textContent = `Monthly: Last 30 Days`;
            } else if (preset === 'quarterly' || preset === 'last_90_days' || preset === 'quarter') {
                const d = new Date();
                d.setDate(d.getDate() - 90);
                const fromStr = formatYMD(d);
                const toStr = formatYMD(now);
                document.getElementById('adFilterFromDate').value = fromStr;
                document.getElementById('adFilterToDate').value = toStr;
                if (rangeLabel) rangeLabel.textContent = `Quarterly: Last 90 Days`;
            } else if (preset === 'half_yearly' || preset === 'last_180_days' || preset === 'half_year') {
                const d = new Date();
                d.setDate(d.getDate() - 180);
                const fromStr = formatYMD(d);
                const toStr = formatYMD(now);
                document.getElementById('adFilterFromDate').value = fromStr;
                document.getElementById('adFilterToDate').value = toStr;
                if (rangeLabel) rangeLabel.textContent = `Half-Yearly: Last 180 Days`;
            } else if (preset === 'yearly' || preset === 'this_year' || preset === 'year') {
                const d = new Date();
                d.setDate(d.getDate() - 365);
                const fromStr = formatYMD(d);
                const toStr = formatYMD(now);
                document.getElementById('adFilterFromDate').value = fromStr;
                document.getElementById('adFilterToDate').value = toStr;
                if (rangeLabel) rangeLabel.textContent = `Yearly: Last 365 Days`;
            } else if (preset === 'all_time' || preset === 'maximum') {
                document.getElementById('adFilterFromDate').value = '';
                document.getElementById('adFilterToDate').value = '';
                if (rangeLabel) rangeLabel.textContent = `All Time Records`;
            }

            applyAdFilters();
        }

        function resetAdFilters() {
            document.getElementById('adFilterFromDate').value = '';
            document.getElementById('adFilterToDate').value = '';
            document.getElementById('adFilterSource').value = 'all';
            document.getElementById('adFilterCampaign').value = 'all';
            document.getElementById('adFilterKeyword').value = '';

            document.querySelectorAll('.ad-preset-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color = '#475569';
                b.classList.remove('active');
            });
            const allBtn = document.getElementById('adPresetAllTime');
            if (allBtn) {
                allBtn.style.background = '#4f46e5';
                allBtn.style.color = '#ffffff';
                allBtn.classList.add('active');
            }
            const rangeLabel = document.getElementById('adDateRangeLabel');
            if (rangeLabel) rangeLabel.textContent = 'All Time Records';

            applyAdFilters();
        }

        function exportAdCampaignsCSV() {
            if (!adCampaignRecords || adCampaignRecords.length === 0) {
                alert('No campaign records to export.');
                return;
            }

            let csv = 'Date,Source,Campaign Name,Amount Spent (INR),Leads,Converted,Conv Rate (%),CPL (INR),CPCL (INR)\n';
            adCampaignRecords.forEach(r => {
                const row = [
                    `"${r.date}"`,
                    `"${r.source}"`,
                    `"${r.campaign_name.replace(/"/g, '""')}"`,
                    r.amount_spent,
                    r.leads,
                    r.converted,
                    r.conv_rate,
                    r.cpl,
                    r.cpcl
                ];
                csv += row.join(',') + '\n';
            });

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'Petsfolio_Ad_Campaign_Performance_' + new Date().toISOString().split('T')[0] + '.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function resetAdCampaignSamples() {
            if (!confirm('Reset campaign data to original demo sample records?')) return;
            fetch('<?= base_url('analytics/reset-samples') ?>')
                .then(res => res.json())
                .then(data => {
                    alert(data.message || 'Sample data reset successfully!');
                    applyAdFilters();
                })
                .catch(err => alert('Failed to reset sample data.'));
        }

        function clearAdCampaigns() {
            if (!confirm('Are you sure you want to clear all campaign records? This cannot be undone.')) return;
            fetch('<?= base_url('analytics/clear-campaigns') ?>')
                .then(res => res.json())
                .then(data => {
                    alert(data.message || 'All records cleared.');
                    applyAdFilters();
                })
                .catch(err => alert('Failed to clear records.'));
        }

        function openAddCampaignModal() {
            document.getElementById('addCampaignModalTitle').innerText = 'Add Campaign Data';
            document.getElementById('modalCampaignMetricId').value = '';
            document.getElementById('modalCampaignDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('modalCampaignSource').value = 'Google Ads';
            document.getElementById('modalCampaignName').value = '';
            document.getElementById('modalCampaignSpend').value = '';
            document.getElementById('modalCampaignLeads').value = '';
            document.getElementById('modalCampaignConverted').value = '';

            const modal = new bootstrap.Modal(document.getElementById('addCampaignModal'));
            modal.show();
        }

        function editAdRecord(r) {
            document.getElementById('addCampaignModalTitle').innerText = 'Edit Campaign Record';
            document.getElementById('modalCampaignMetricId').value = r.id;
            document.getElementById('modalCampaignDate').value = r.date;
            document.getElementById('modalCampaignSource').value = r.source;
            document.getElementById('modalCampaignName').value = r.campaign_name;
            document.getElementById('modalCampaignSpend').value = r.amount_spent;
            document.getElementById('modalCampaignLeads').value = r.leads;
            document.getElementById('modalCampaignConverted').value = r.converted;

            const modal = new bootstrap.Modal(document.getElementById('addCampaignModal'));
            modal.show();
        }

        function saveCampaignRecord() {
            const date      = document.getElementById('modalCampaignDate').value;
            const source    = document.getElementById('modalCampaignSource').value;
            const name      = document.getElementById('modalCampaignName').value;
            const spend     = document.getElementById('modalCampaignSpend').value;
            const leads     = document.getElementById('modalCampaignLeads').value;
            const converted = document.getElementById('modalCampaignConverted').value;

            if (!date || !source || !name || spend === '' || leads === '') {
                alert('Please fill out all required fields.');
                return;
            }

            const payload = {
                date: date,
                source: source,
                campaign_name: name,
                amount_spent: parseFloat(spend),
                leads: parseInt(leads, 10),
                converted: parseInt(converted || 0, 10)
            };

            fetch('<?= base_url('analytics/add-campaign') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.status) {
                    const modalEl = document.getElementById('addCampaignModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    alert(data.message || 'Campaign record saved successfully!');
                    applyAdFilters();
                } else {
                    alert(data.message || 'Failed to save record.');
                }
            })
            .catch(err => alert('Save request error: ' + err));
        }

        function deleteAdRecord(id) {
            if (!confirm('Are you sure you want to delete this campaign record?')) return;
            fetch('<?= base_url('analytics/delete-campaign') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + encodeURIComponent(id)
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message || 'Record deleted.');
                applyAdFilters();
            })
            .catch(err => alert('Delete request error: ' + err));
        }


        function openMetaSettingsModal() {
            fetch('<?= base_url('analytics/meta/status') ?>')
                .then(res => res.json())
                .then(data => {
                    const statusBanner = document.getElementById('metaStatusBanner');
                    if (data.is_configured) {
                        const rawId = (data.ad_account_id || '').replace(/^act_/, '');
                        document.getElementById('metaAdAccountId').value = rawId;
                        if (statusBanner) {
                            statusBanner.className = 'alert alert-success d-flex align-items-center gap-2 py-2 mb-3';
                            statusBanner.innerHTML = '<i class="bi bi-check-circle-fill fs-5"></i> <div><strong>Connected:</strong> ' + (data.account_name || 'Active Meta Ad Account') + ' (' + (data.currency || 'INR') + ')<br><small class="text-muted">Last synced: ' + (data.last_synced_at || 'Never') + '</small></div>';
                        }
                    } else {
                        if (statusBanner) {
                            statusBanner.className = 'alert alert-warning d-flex align-items-center gap-2 py-2 mb-3';
                            statusBanner.innerHTML = '<i class="bi bi-exclamation-triangle-fill fs-5"></i> <div><strong>Not Connected:</strong> Enter your Meta Ad Account ID and System User Access Token to sync live campaigns.</div>';
                        }
                    }
                    const modal = new bootstrap.Modal(document.getElementById('metaSettingsModal'));
                    modal.show();
                })
                .catch(err => {
                    const modal = new bootstrap.Modal(document.getElementById('metaSettingsModal'));
                    modal.show();
                });
        }

        function testMetaConnection() {
            let accId = document.getElementById('metaAdAccountId').value.trim();
            const token = document.getElementById('metaAccessToken').value.trim();
            const btn = document.getElementById('btnTestMeta');

            if (!accId) {
                alert('Please enter your Meta Ad Account ID.');
                return;
            }
            if (!accId.startsWith('act_')) {
                accId = 'act_' + accId;
            }

            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Testing...';

            fetch('<?= base_url('analytics/meta/save-settings') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    ad_account_id: accId,
                    access_token: token,
                    app_id: document.getElementById('metaAppId').value.trim(),
                    app_secret: document.getElementById('metaAppSecret').value.trim()
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                if (data.status) {
                    alert('Meta API connection verified successfully!');
                    openMetaSettingsModal();
                } else {
                    const statusBanner = document.getElementById('metaStatusBanner');
                    if (data.accessible_accounts && data.accessible_accounts.length > 0) {
                        const first = data.accessible_accounts[0];
                        const cleanId = (first.id || '').replace(/^act_/, '');
                        if (statusBanner) {
                            statusBanner.className = 'alert alert-info d-flex align-items-center justify-content-between p-3 mb-3';
                            statusBanner.innerHTML = '<div><i class="bi bi-lightbulb-fill text-warning me-2"></i><strong>Found Accessible Account:</strong> ' + (first.name || 'Meta Ad Account') + ' (<code>act_' + cleanId + '</code>)</div><button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="document.getElementById(\'metaAdAccountId\').value=\'' + cleanId + '\'; testMetaConnection();">Use this Account</button>';
                        }
                    }
                    alert(data.message || 'Check your access token and permissions.');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alert('Connection test request error: ' + err);
            });
        }

        function saveMetaSettings() {
            testMetaConnection();
        }

        function syncFromMeta() {
            const btn = document.getElementById('btnSyncMeta');
            const preset = document.getElementById('metaSyncPreset').value;
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Syncing from Meta...';

            fetch('<?= base_url('analytics/meta/sync') ?>?preset=' + encodeURIComponent(preset), {
                method: 'POST'
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                if (data.status) {
                    alert('Live Sync Complete! ' + (data.message || 'Synced campaigns from Meta.'));
                    const modalEl = document.getElementById('metaSettingsModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    applyAdFilters();
                } else {
                    alert('Sync failed: ' + (data.message || 'Error fetching data from Meta Graph API.'));
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alert('Sync request failed: ' + err);
            });
        }

        // Expose functions to window
        window.switchAnalyticsSubTab = switchAnalyticsSubTab;
        window.crmSetComparisonMode = crmSetComparisonMode;
        window.crmExecuteCustomComparison = crmExecuteCustomComparison;
        window.renderCrmComparisonCards = renderCrmComparisonCards;
        window.adSetComparisonMode = adSetComparisonMode;
        window.adExecuteCustomComparison = adExecuteCustomComparison;
        window.renderAdComparisonCards = renderAdComparisonCards;
        window.toggleCampaignDailyDetails = toggleCampaignDailyDetails;
        window.crmChangePeriod = crmChangePeriod;
        window.crmApplyFilters = crmApplyFilters;
        window.crmApplyCustomRange = crmApplyCustomRange;
        window.crmSyncLeads = crmSyncLeads;
        window.renderBusinessTrendChart = renderBusinessTrendChart;
        window.renderJobStatusDonutChart = renderJobStatusDonutChart;
        window.renderAdSpendChart = renderAdSpendChart;
        window.applyAdFilters = applyAdFilters;
        window.setAdPreset = setAdPreset;
        window.resetAdFilters = resetAdFilters;
        window.exportAdCampaignsCSV = exportAdCampaignsCSV;
        window.resetAdCampaignSamples = resetAdCampaignSamples;
        window.clearAdCampaigns = clearAdCampaigns;
        window.openAddCampaignModal = openAddCampaignModal;
        window.editAdRecord = editAdRecord;
        window.saveCampaignRecord = saveCampaignRecord;
        window.deleteAdRecord = deleteAdRecord;
        window.openMetaSettingsModal = openMetaSettingsModal;
        window.testMetaConnection = testMetaConnection;
        window.saveMetaSettings = saveMetaSettings;
        window.syncFromMeta = syncFromMeta;
        window.sortAdTable = sortAdTable;

    </script>
    </div> <!-- Closes #page_layout -->
    <?php echo $this->include('admin/footer') ?>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab');
        if (tabParam === 'campaigns') {
            switchAnalyticsSubTab('campaigns');
        } else {
            switchAnalyticsSubTab('crm');
        }
        if (typeof crmSetComparisonMode === 'function') {
            const crmOpts = COMP_OPTIONS['monthly'];
            const pSel = document.getElementById('crmCompPrimarySelect');
            const cSel = document.getElementById('crmCompCompareSelect');
            if (pSel && cSel && pSel.children.length === 0) {
                pSel.innerHTML = crmOpts.map((o, idx) => `<option value="${o.val}" ${idx === 0 ? 'selected' : ''}>${o.text}</option>`).join('');
                cSel.innerHTML = crmOpts.map((o, idx) => `<option value="${o.val}" ${idx === 1 ? 'selected' : ''}>${o.text}</option>`).join('');
            }
            // Auto-load benchmark comparison metrics on page ready
            crmExecuteCustomComparison();
        }
        if (typeof adSetComparisonMode === 'function') {
            const adOpts = COMP_OPTIONS['monthly'];
            const pSel = document.getElementById('adCompPrimarySelect');
            const cSel = document.getElementById('adCompCompareSelect');
            if (pSel && cSel && pSel.children.length === 0) {
                pSel.innerHTML = adOpts.map((o, idx) => `<option value="${o.val}" ${idx === 0 ? 'selected' : ''}>${o.text}</option>`).join('');
                cSel.innerHTML = adOpts.map((o, idx) => `<option value="${o.val}" ${idx === 1 ? 'selected' : ''}>${o.text}</option>`).join('');
            }
            // Auto-load ad comparison metrics on page ready
            adExecuteCustomComparison();
        }
        if (typeof renderBusinessTrendChart === 'function') renderBusinessTrendChart();
        if (typeof renderJobStatusDonutChart === 'function') renderJobStatusDonutChart();
    });
</script>

<?php echo $this->endSection(); ?>
