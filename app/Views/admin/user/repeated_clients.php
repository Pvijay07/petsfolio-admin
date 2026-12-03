<?= $this->extend('admin/includes/header'); ?>
<!--start content-->
<?= $this->section('content'); ?>
<style>
    /* SaaS Design System & Hero Banner */
    .nl-hero-banner {
        background: linear-gradient(135deg, #1e1b4b 0%, #2e1065 25%, #3730a3 60%, #4f46e5 100%);
        border-radius: 20px;
        padding: 1.75rem 2rem;
        color: white;
        margin-bottom: 1.5rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 25px -5px rgba(49, 46, 129, 0.2), 0 8px 10px -6px rgba(49, 46, 129, 0.2);
    }
    .nl-hero-banner::after {
        content: '';
        position: absolute;
        top: -30%;
        right: -10%;
        width: 350px;
        height: 350px;
        background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .nl-live-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(8px);
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.3px;
        margin-bottom: 0.5rem;
    }
    .nl-stat-card {
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 14px;
        padding: 0.75rem 1rem;
        transition: transform 0.2s ease, background 0.2s ease;
    }
    .nl-stat-card:hover {
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.14);
    }
    .nl-stat-val {
        font-size: 1.5rem;
        font-weight: 800;
        line-height: 1.2;
    }
    .nl-stat-lbl {
        font-size: 0.75rem;
        opacity: 0.85;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 2px;
    }

    /* Segmented Status Tabs */
    .nl-segmented-tabs {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 6px;
        overflow-x: auto;
        white-space: nowrap;
        margin-bottom: 1.25rem;
    }
    .nl-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        transition: all 0.2s ease;
        border: none;
        background: transparent;
    }
    .nl-tab-pill:hover {
        color: #1e293b;
        background: rgba(255, 255, 255, 0.8);
    }
    .nl-tab-pill.active {
        background: white;
        color: #4338ca;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    }

    /* Filter & Search Bar */
    .nl-filter-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.85rem 1.25rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }
    .nl-search-wrap {
        position: relative;
        min-width: 280px;
        flex: 1;
    }
    .nl-search-wrap i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
    }
    .nl-search-wrap input {
        padding-left: 36px !important;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        font-size: 0.875rem;
    }
    .nl-select {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        font-size: 0.875rem;
        padding: 0.45rem 1rem 0.45rem 0.75rem;
        background-color: #f8fafc;
        color: #334155;
        font-weight: 500;
    }

    /* Table Container */
    .nl-table-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -2px rgba(0, 0, 0, 0.02);
    }
    .nl-table {
        margin-bottom: 0;
        width: 100%;
    }
    .nl-table thead th {
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 0.75rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 0.85rem 0.75rem !important;
        border-bottom: 1px solid #e2e8f0 !important;
        white-space: nowrap;
    }
    .nl-table tbody td {
        padding: 0.85rem 0.75rem !important;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9 !important;
        font-size: 0.85rem;
        color: #1e293b;
    }
    .nl-table tbody tr {
        transition: background-color 0.15s ease;
    }
    .nl-table tbody tr:hover {
        background-color: #f8fafc !important;
    }

    /* Client Profile Cell */
    .client-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    /* Service Badge Breakdown */
    .service-chip {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
        margin-right: 3px;
        margin-bottom: 2px;
    }
    .service-chip.walking { background: #e0f2fe; color: #0369a1; }
    .service-chip.grooming { background: #fdf2f8; color: #be185d; }
    .service-chip.training { background: #fef3c7; color: #b45309; }
    .service-chip.sitting { background: #ecfdf5; color: #047857; }

    /* Frequency Tier Badges */
    .tier-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    .tier-vip { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
    .tier-frequent { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }
    .tier-repeat { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }

    /* Action Buttons */
    .action-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        font-size: 0.85rem;
        transition: all 0.2s ease;
        background: transparent;
        text-decoration: none;
    }
    .action-btn-view {
        color: #4338ca;
        background: #eef2ff;
    }
    .action-btn-view:hover {
        background: #4338ca;
        color: white;
    }

    /* Pagination */
    .pagination-wrapper {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 1.5rem;
        background-color: #f8fafc;
        border-top: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 1rem;
    }
</style>

<main class="main-content">
    <div class="position-relative iq-banner">
        <?= $this->include('admin/nav_bar') ?>
    </div>

    <div class="container-fluid content-inner px-4">
        <?php
        $clients = $clients ?? [];
        $stats = $stats ?? [];
        $totalRepeatClients = $stats['total_clients'] ?? count($clients);
        $totalRepeatBookings = $stats['total_bookings'] ?? 0;
        $totalRepeatRevenue = $stats['total_revenue'] ?? 0;
        $avgBookings = $stats['avg_bookings'] ?? 0;
        $activeClientsCount = $active_count ?? 0;
        $inactiveClientsCount = $inactive_count ?? 0;
        $incompleteClientsCount = $incomplete_count ?? 0;
        $globalTotalCount = $total_count ?? 0;
        $minBookingsFilter = $min_bookings ?? 2;
        ?>

        <!-- Hero Banner with Loyalty KPIs -->
        <div class="nl-hero-banner">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="nl-live-pill">
                        <i class="bi bi-arrow-repeat text-success"></i> Customer Retention Telemetry Active
                    </div>
                    <h1 class="h2 fw-bold text-white mb-1">Repeated Clients Hub</h1>
                    <p class="text-white-50 mb-0 small">
                        Real-time tracking of repeat customers with &ge; <?= (int)$minBookingsFilter ?> bookings across Walking, Grooming, Training, and Sitting.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" onclick="exportRepeatedClientsCSV()" class="btn btn-light d-flex align-items-center gap-2 shadow-sm px-3 py-2 fw-semibold border">
                        <i class="fa-solid fa-file-export text-primary"></i> Export CSV
                    </button>
                    <a href="<?= base_url('clients') ?>" class="btn btn-outline-light d-flex align-items-center gap-2 px-3 py-2 fw-semibold">
                        <i class="bi bi-arrow-left"></i> All Clients
                    </a>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="nl-stat-card">
                        <div class="nl-stat-val text-white"><?= number_format($totalRepeatClients) ?></div>
                        <div class="nl-stat-lbl text-white-50">Total Repeat Clients</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="nl-stat-card">
                        <div class="nl-stat-val text-warning"><?= number_format($totalRepeatBookings) ?></div>
                        <div class="nl-stat-lbl text-white-50">Total Repeat Bookings</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="nl-stat-card">
                        <div class="nl-stat-val text-success">&#8377;<?= number_format($totalRepeatRevenue, 2) ?></div>
                        <div class="nl-stat-lbl text-white-50">Repeat Client LTV Revenue</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="nl-stat-card">
                        <div class="nl-stat-val text-info"><?= number_format($avgBookings, 1) ?></div>
                        <div class="nl-stat-lbl text-white-50">Avg Bookings / Client</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Segmented Navigation Tabs -->
        <div class="nl-segmented-tabs">
            <?php
            $queryBase = [];
            if (!empty($date_preset) && $date_preset !== 'all') {
                $queryBase['date_preset'] = $date_preset;
            }
            if (!empty($from_date)) {
                $queryBase['from_date'] = $from_date;
            }
            if (!empty($to_date)) {
                $queryBase['to_date'] = $to_date;
            }
            $buildTabUrl = function($route, $status = null) use ($queryBase) {
                $params = $queryBase;
                if ($status !== null) {
                    $params['status'] = $status;
                }
                $qs = !empty($params) ? '?' . http_build_query($params) : '';
                return base_url($route . $qs);
            };
            ?>
            <a href="<?= $buildTabUrl('clients', 'active') ?>" class="nl-tab-pill">
                <i class="bi bi-person-check-fill text-success"></i> Active Clients
                <span class="badge bg-light text-dark"><?= $activeClientsCount ?></span>
            </a>
            <a href="<?= $buildTabUrl('clients', 'inactive') ?>" class="nl-tab-pill">
                <i class="bi bi-person-x-fill text-danger"></i> Blocked Clients
                <span class="badge bg-light text-dark"><?= $inactiveClientsCount ?></span>
            </a>
            <a href="<?= $buildTabUrl('clients', 'incomplete') ?>" class="nl-tab-pill">
                <i class="bi bi-person-exclamation text-warning"></i> Incomplete Users
                <span class="badge bg-light text-dark"><?= $incompleteClientsCount ?></span>
            </a>
            <a href="<?= $buildTabUrl('clients', 'all') ?>" class="nl-tab-pill">
                <i class="bi bi-people-fill text-primary"></i> All Clients
                <span class="badge bg-light text-dark"><?= $globalTotalCount ?></span>
            </a>
            <a href="<?= $buildTabUrl('repeated-clients') ?>" class="nl-tab-pill active">
                <i class="bi bi-arrow-repeat text-info"></i> Repeated Clients
                <span class="badge bg-primary text-white"><?= $totalRepeatClients ?></span>
            </a>
        </div>

        <!-- Filter Toolbar -->
        <div class="nl-filter-card">
            <div class="row g-2 align-items-center">
                <div class="col-lg-4 col-md-6">
                    <div class="nl-search-wrap w-100">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" id="searchRepeatedClients"
                            placeholder="Search repeated clients by name, phone, email, location..." onkeyup="filterClientsTable()">
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <select class="form-select nl-select w-100" id="datePresetFilter" onchange="handleDatePresetChange(this.value)">
                        <option value="all" <?= ($date_preset ?? '') === 'all' || empty($date_preset) ? 'selected' : '' ?>>All Time (Booking Date)</option>
                        <option value="today" <?= ($date_preset ?? '') === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="yesterday" <?= ($date_preset ?? '') === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                        <option value="last_7_days" <?= ($date_preset ?? '') === 'last_7_days' ? 'selected' : '' ?>>Last 7 Days</option>
                        <option value="last_15_days" <?= ($date_preset ?? '') === 'last_15_days' ? 'selected' : '' ?>>Last 15 Days</option>
                        <option value="last_30_days" <?= ($date_preset ?? '') === 'last_30_days' ? 'selected' : '' ?>>Last 30 Days</option>
                        <option value="this_month" <?= ($date_preset ?? '') === 'this_month' ? 'selected' : '' ?>>This Month</option>
                        <option value="last_month" <?= ($date_preset ?? '') === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                        <option value="custom" <?= (!empty($from_date) || !empty($to_date) || ($date_preset ?? '') === 'custom') ? 'selected' : '' ?>>Custom Range</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <select class="form-select nl-select w-100" id="frequencyFilter" onchange="applyFrequencyFilter(this.value)">
                        <option value="2" <?= $minBookingsFilter == 2 ? 'selected' : '' ?>>&ge; 2 Bookings (All Repeat)</option>
                        <option value="5" <?= $minBookingsFilter == 5 ? 'selected' : '' ?>>&ge; 5 Bookings (Frequent)</option>
                        <option value="10" <?= $minBookingsFilter == 10 ? 'selected' : '' ?>>&ge; 10 Bookings (VIP Loyal)</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 text-md-end d-flex align-items-center justify-content-md-end gap-2">
                    <select class="form-select form-select-sm nl-select" id="pageSizeSelect" onchange="changePageSize(this.value)" style="width: 75px;">
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="all">All</option>
                    </select>
                    <button type="button" class="btn btn-light border px-2.5 py-1.5 rounded-3 fw-bold small text-muted" onclick="resetRepeatedFilters()" title="Reset Filters">
                        <i class="fas fa-undo"></i>
                    </button>
                </div>
            </div>

            <!-- Custom Date Inputs (collapsible when Custom Range is selected) -->
            <div id="customDateRow" class="row g-2 align-items-center pt-2.5 mt-2 border-top <?= (!empty($from_date) || !empty($to_date) || ($date_preset ?? '') === 'custom') ? '' : 'd-none' ?>">
                <div class="col-auto">
                    <span class="text-muted small fw-semibold"><i class="far fa-calendar-alt me-1 text-primary"></i>Custom Date:</span>
                </div>
                <div class="col-auto">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted small">From</span>
                        <input type="date" class="form-control form-control-sm" id="fromDateFilter" value="<?= esc($from_date ?? '') ?>">
                    </div>
                </div>
                <div class="col-auto">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted small">To</span>
                        <input type="date" class="form-control form-control-sm" id="toDateFilter" value="<?= esc($to_date ?? '') ?>">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold px-3" onclick="applyRepeatedDateFilters()">Filter Date</button>
                </div>
            </div>

            <!-- Quick Date Preset Pills -->
            <div class="d-flex flex-wrap align-items-center gap-1.5 pt-2.5 mt-2 border-top" style="border-color: #f1f5f9 !important;">
                <span class="text-muted small fw-semibold me-2"><i class="fas fa-clock text-primary me-1"></i>Quick Date:</span>
                <button type="button" class="btn btn-sm <?= empty($date_preset) || $date_preset === 'all' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('all')">All Time</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'today' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('today')">Today</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'yesterday' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('yesterday')">Yesterday</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'last_7_days' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('last_7_days')">Last 7 Days</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'last_15_days' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('last_15_days')">Last 15 Days</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'last_30_days' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('last_30_days')">Last 30 Days</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'this_month' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('this_month')">This Month</button>
                <button type="button" class="btn btn-sm <?= ($date_preset ?? '') === 'last_month' ? 'btn-primary' : 'btn-light border' ?> rounded-pill py-0.5 px-2.5 tiny" onclick="setQuickDate('last_month')">Last Month</button>
            </div>
        </div>

        <!-- Data Table -->
        <div class="nl-table-card">
            <div class="table-responsive">
                <table class="table nl-table align-middle" id="repeatedClientsTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Client Profile</th>
                            <th>Location</th>
                            <th>Registered Pets</th>
                            <th class="text-center">Bookings & Services</th>
                            <th class="text-end">Total Spent</th>
                            <th>First & Last Booking</th>
                            <th class="text-center">Status</th>
                            <th class="text-end" style="width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="clientsTableBody">
                        <?php if (!empty($clients)) : ?>
                            <?php $index = 1; foreach ($clients as $c) : ?>
                                <?php
                                $totalB = (int)($c->total_bookings ?? 0);
                                $tierClass = $totalB >= 10 ? 'tier-vip' : ($totalB >= 5 ? 'tier-frequent' : 'tier-repeat');
                                $tierLabel = $totalB >= 10 ? 'VIP Loyal' : ($totalB >= 5 ? 'Frequent' : 'Repeat');
                                $nameInitials = !empty($c->name) ? strtoupper(substr(trim($c->name), 0, 2)) : 'CL';
                                ?>
                                <tr class="client-row" data-name="<?= esc(strtolower($c->name ?? '')) ?>" 
                                    data-phone="<?= esc($c->phone ?? '') ?>" 
                                    data-email="<?= esc(strtolower($c->email ?? '')) ?>"
                                    data-city="<?= esc(strtolower($c->address->city ?? '')) ?>">
                                    <td class="text-muted small fw-bold"><?= $index++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="client-avatar">
                                                <?= esc($nameInitials) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark mb-0">
                                                    <?= esc($c->name ?? 'Unnamed Client') ?>
                                                    <span class="badge <?= $tierClass ?> ms-1" style="font-size: 10px;">
                                                        <?= esc($tierLabel) ?> (<?= $totalB ?>)
                                                    </span>
                                                </div>
                                                <div class="small text-muted d-flex align-items-center gap-2">
                                                    <span><i class="fas fa-phone-alt me-1 text-secondary" style="font-size: 10px;"></i><?= esc($c->phone ?? 'N/A') ?></span>
                                                    <?php if (!empty($c->email)) : ?>
                                                        <span>&bull;</span>
                                                        <span><i class="fas fa-envelope me-1 text-secondary" style="font-size: 10px;"></i><?= esc($c->email) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($c->address)) : ?>
                                            <div class="small fw-semibold text-dark">
                                                <i class="fas fa-map-marker-alt text-danger me-1"></i><?= esc($c->address->city ?? 'Hyderabad') ?>
                                            </div>
                                            <div class="small text-muted text-truncate" style="max-width: 160px;" title="<?= esc($c->address->area ?? '') ?>">
                                                <?= esc($c->address->area ?? $c->address->landmark_areaname ?? 'N/A') ?>
                                            </div>
                                        <?php else : ?>
                                            <span class="text-muted small">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($c->pets)) : ?>
                                            <div class="d-flex flex-wrap gap-1" style="max-width: 220px;">
                                                <?php foreach ($c->pets as $pet) : ?>
                                                    <span class="badge bg-light text-dark border small fw-normal">
                                                        <i class="fas fa-paw text-primary me-1"></i><?= esc($pet->name ?? 'Pet') ?> 
                                                        <?php 
                                                            $petBreed = $pet->breed ?? $pet->breed_name ?? '';
                                                            if (!empty($petBreed)) : 
                                                        ?>
                                                            <span class="text-muted">(<?= esc($petBreed) ?>)</span>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else : ?>
                                            <span class="text-muted small">No pets listed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="mb-1">
                                            <span class="fw-bold fs-6 text-primary"><?= $totalB ?></span>
                                            <span class="small text-muted">bookings</span>
                                        </div>
                                        <div class="d-flex flex-wrap justify-content-center gap-1">
                                            <?php if (!empty($c->walking_count)) : ?>
                                                <span class="service-chip walking" title="Walking Bookings">
                                                    <i class="fas fa-walking"></i> <?= (int)$c->walking_count ?> Walk
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($c->grooming_count)) : ?>
                                                <span class="service-chip grooming" title="Grooming Bookings">
                                                    <i class="fas fa-cut"></i> <?= (int)$c->grooming_count ?> Groom
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($c->training_count)) : ?>
                                                <span class="service-chip training" title="Training Bookings">
                                                    <i class="fas fa-graduation-cap"></i> <?= (int)$c->training_count ?> Train
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($c->sitting_count)) : ?>
                                                <span class="service-chip sitting" title="Sitting Bookings">
                                                    <i class="fas fa-home"></i> <?= (int)$c->sitting_count ?> Sit
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-bold text-dark fs-6">
                                            &#8377;<?= number_format((float)($c->total_spent ?? 0), 2) ?>
                                        </div>
                                        <?php if (!empty($c->service_wallet['service_amount'])) : ?>
                                            <div class="small text-muted" title="Wallet Credit">
                                                Wallet: &#8377;<?= number_format((float)$c->service_wallet['service_amount'], 2) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <span class="text-muted">First:</span>
                                            <span class="fw-semibold text-dark"><?= !empty($c->first_booking_date) ? date('d M Y', strtotime($c->first_booking_date)) : 'N/A' ?></span>
                                        </div>
                                        <div class="small">
                                            <span class="text-muted">Latest:</span>
                                            <span class="fw-semibold text-success"><?= !empty($c->last_booking_date) ? date('d M Y', strtotime($c->last_booking_date)) : 'N/A' ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if (($c->status ?? '') === 'active') : ?>
                                            <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1">Active</span>
                                        <?php else : ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-bold px-2 py-1"><?= esc(ucfirst($c->status ?? 'Active')) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex align-items-center justify-content-end gap-1">
                                            <a href="<?= base_url('bookings?user_id=' . esc($c->id)) ?>" class="action-btn action-btn-view" title="View Bookings History">
                                                <i class="fas fa-history"></i>
                                            </a>
                                            <a href="tel:<?= esc($c->phone ?? '') ?>" class="action-btn text-success" style="background: #f0fdf4;" title="Call Client">
                                                <i class="fas fa-phone"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                    <h6 class="fw-bold">No Repeated Clients Found</h6>
                                    <p class="small text-muted mb-0">No client records found matching the current minimum booking filter.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Wrapper -->
            <div class="pagination-wrapper">
                <div class="small text-muted" id="paginationSummary">
                    Showing <span id="showingStart">1</span> to <span id="showingEnd"><?= min(15, count($clients)) ?></span> of <span id="showingTotal"><?= count($clients) ?></span> repeated clients
                </div>
                <div class="d-flex gap-1" id="paginationControls">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>
        </div>

    </div>
</main>

<script>
    let currentPage = 1;
    let pageSize = 15;
    let allRows = [];
    let filteredRows = [];

    document.addEventListener('DOMContentLoaded', () => {
        allRows = Array.from(document.querySelectorAll('#clientsTableBody .client-row'));
        filteredRows = [...allRows];
        renderPagination();
    });

    function filterClientsTable() {
        const query = (document.getElementById('searchRepeatedClients').value || '').toLowerCase().trim();

        filteredRows = allRows.filter(row => {
            const name = row.getAttribute('data-name') || '';
            const phone = row.getAttribute('data-phone') || '';
            const email = row.getAttribute('data-email') || '';
            const city = row.getAttribute('data-city') || '';
            return name.includes(query) || phone.includes(query) || email.includes(query) || city.includes(query);
        });

        currentPage = 1;
        renderPagination();
    }

    function applyFrequencyFilter(minBookings) {
        let url = new URL(window.location.href);
        if (minBookings && minBookings != '2') {
            url.searchParams.set('min_bookings', minBookings);
        } else {
            url.searchParams.delete('min_bookings');
        }
        window.location.href = url.toString();
    }

    function handleDatePresetChange(val) {
        const customRow = document.getElementById('customDateRow');
        if (val === 'custom') {
            if (customRow) customRow.classList.remove('d-none');
        } else {
            if (customRow) customRow.classList.add('d-none');
            applyRepeatedDateFilters();
        }
    }

    function setQuickDate(preset) {
        const presetSelect = document.getElementById('datePresetFilter');
        if (presetSelect) presetSelect.value = preset;
        let url = new URL(window.location.href);
        if (preset === 'all') {
            url.searchParams.delete('date_preset');
            url.searchParams.delete('from_date');
            url.searchParams.delete('to_date');
        } else {
            url.searchParams.set('date_preset', preset);
            url.searchParams.delete('from_date');
            url.searchParams.delete('to_date');
        }
        window.location.href = url.toString();
    }

    function applyRepeatedDateFilters() {
        const datePresetSelect = document.getElementById('datePresetFilter');
        const fromDateInput = document.getElementById('fromDateFilter');
        const toDateInput = document.getElementById('toDateFilter');

        const datePresetVal = datePresetSelect ? datePresetSelect.value : '';
        const fromDateVal = fromDateInput ? fromDateInput.value.trim() : '';
        const toDateVal = toDateInput ? toDateInput.value.trim() : '';

        let url = new URL(window.location.href);

        if (datePresetVal && datePresetVal !== 'all') {
            url.searchParams.set('date_preset', datePresetVal);
        } else {
            url.searchParams.delete('date_preset');
        }

        if (datePresetVal === 'custom' || (!datePresetVal && (fromDateVal || toDateVal))) {
            if (fromDateVal) {
                url.searchParams.set('from_date', fromDateVal);
            } else {
                url.searchParams.delete('from_date');
            }
            if (toDateVal) {
                url.searchParams.set('to_date', toDateVal);
            } else {
                url.searchParams.delete('to_date');
            }
            url.searchParams.set('date_preset', 'custom');
        } else {
            url.searchParams.delete('from_date');
            url.searchParams.delete('to_date');
        }

        window.location.href = url.toString();
    }

    function resetRepeatedFilters() {
        let url = new URL(window.location.href);
        url.searchParams.delete('date_preset');
        url.searchParams.delete('from_date');
        url.searchParams.delete('to_date');
        url.searchParams.delete('min_bookings');
        url.searchParams.delete('search');
        window.location.href = url.pathname;
    }

    function changePageSize(size) {
        pageSize = size === 'all' ? 999999 : parseInt(size, 10);
        currentPage = 1;
        renderPagination();
    }

    function renderPagination() {
        allRows.forEach(row => row.style.display = 'none');

        const totalItems = filteredRows.length;
        const totalPages = Math.ceil(totalItems / pageSize) || 1;

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * pageSize;
        const endIdx = Math.min(startIdx + pageSize, totalItems);

        for (let i = startIdx; i < endIdx; i++) {
            if (filteredRows[i]) {
                filteredRows[i].style.display = '';
            }
        }

        // Update summary text
        const showingStartEl = document.getElementById('showingStart');
        const showingEndEl = document.getElementById('showingEnd');
        const showingTotalEl = document.getElementById('showingTotal');
        if (showingStartEl) showingStartEl.textContent = totalItems > 0 ? (startIdx + 1) : 0;
        if (showingEndEl) showingEndEl.textContent = endIdx;
        if (showingTotalEl) showingTotalEl.textContent = totalItems;

        // Render pagination buttons
        const controls = document.getElementById('paginationControls');
        if (!controls) return;
        controls.innerHTML = '';

        if (totalPages <= 1) return;

        // Prev button
        const prevBtn = document.createElement('button');
        prevBtn.className = `btn btn-sm btn-outline-secondary ${currentPage === 1 ? 'disabled' : ''}`;
        prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
        prevBtn.onclick = () => { if (currentPage > 1) { currentPage--; renderPagination(); } };
        controls.appendChild(prevBtn);

        // Page buttons (max 5 visible)
        let startPage = Math.max(1, currentPage - 2);
        let endPage = Math.min(totalPages, startPage + 4);
        if (endPage - startPage < 4) {
            startPage = Math.max(1, endPage - 4);
        }

        for (let p = startPage; p <= endPage; p++) {
            const pageBtn = document.createElement('button');
            pageBtn.className = `btn btn-sm ${p === currentPage ? 'btn-primary' : 'btn-outline-secondary'}`;
            pageBtn.textContent = p;
            pageBtn.onclick = () => { currentPage = p; renderPagination(); };
            controls.appendChild(pageBtn);
        }

        // Next button
        const nextBtn = document.createElement('button');
        nextBtn.className = `btn btn-sm btn-outline-secondary ${currentPage === totalPages ? 'disabled' : ''}`;
        nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
        nextBtn.onclick = () => { if (currentPage < totalPages) { currentPage++; renderPagination(); } };
        controls.appendChild(nextBtn);
    }

    function exportRepeatedClientsCSV() {
        let csv = 'ID,Name,Phone,Email,City,Total Bookings,Total Spent,Walking,Grooming,Training,Sitting,First Booking,Latest Booking\n';
        
        filteredRows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length < 7) return;

            const name = (row.getAttribute('data-name') || '').replace(/,/g, ' ');
            const phone = row.getAttribute('data-phone') || '';
            const email = row.getAttribute('data-email') || '';
            const city = (row.getAttribute('data-city') || '').replace(/,/g, ' ');

            csv += `"${cells[0].textContent.trim()}","${name}","${phone}","${email}","${city}"\n`;
        });

        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', `repeated_clients_${new Date().toISOString().slice(0, 10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>

<?= $this->include('admin/footer'); ?>
<?= $this->endSection(); ?>
