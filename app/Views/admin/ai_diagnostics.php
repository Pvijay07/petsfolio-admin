<?= $this->extend('admin/includes/header'); ?>
<?= $this->section('content'); ?>

<?php
$b  = $bookingDiag ?? [];
$sp = $spDiag ?? [];
$fn = $funnelDiag ?? [];

$causeBadgeStyle = function (string $cat): string {
    return match ($cat) {
        'supply'           => 'background:#fef3c7;color:#b45309;border:1px solid #fde68a;',
        'demand_pricing'   => 'background:#e0e7ff;color:#4338ca;border:1px solid #c7d2fe;',
        'payment'          => 'background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;',
        'sp_no_show'       => 'background:#fce7f3;color:#9d174d;border:1px solid #fbcfe8;',
        'policy_violation' => 'background:#fef2f2;color:#991b1b;border:1px solid #fca5a5;',
        'operational'      => 'background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;',
        'client_change'    => 'background:#ecfeff;color:#0e7490;border:1px solid #a5f3fc;',
        default            => 'background:#f8fafc;color:#475569;border:1px solid #e2e8f0;',
    };
};
?>

<style>
  @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

  .rc-page {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    background: #f8fafc;
    min-height: calc(100vh - 72px);
    padding: 24px 28px 48px;
    margin-top: 72px;
    color: #0f172a;
  }
  .rc-hero {
    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 45%, #4f46e5 100%);
    border-radius: 20px;
    padding: 28px 32px;
    color: #ffffff;
    box-shadow: 0 12px 32px -8px rgba(79, 70, 229, 0.3);
    margin-bottom: 22px;
    position: relative;
    overflow: hidden;
  }
  .rc-hero::after {
    content: '';
    position: absolute;
    top: -45%;
    right: -12%;
    width: 420px;
    height: 420px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
    border-radius: 50%;
    pointer-events: none;
  }
  .rc-pill-live {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.22);
    padding: 5px 13px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .03em;
    margin-bottom: 10px;
  }
  .rc-pill-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #4ade80;
    box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.25);
  }
  .rc-filter-bar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 16px 20px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    margin-bottom: 22px;
  }
  .rc-filter-bar .form-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #64748b;
    margin-bottom: 5px;
  }
  .rc-filter-bar .form-select,
  .rc-filter-bar .form-control {
    height: 40px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    font-size: 13px;
    font-weight: 500;
  }
  .rc-kpi {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 18px 20px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    transition: transform .15s ease, box-shadow .15s ease;
    height: 100%;
  }
  .rc-kpi:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
  }
  .rc-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }
  .rc-kpi-lbl {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #64748b;
  }
  .rc-kpi-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
  }
  .rc-kpi-val {
    font-size: 25px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.15;
    letter-spacing: -0.02em;
  }
  .rc-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
    padding: 22px;
    height: 100%;
  }
  .rc-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 4px;
  }
  .rc-card-sub {
    font-size: 12.5px;
    color: #64748b;
    margin-bottom: 16px;
  }
  .rc-table {
    width: 100%;
    table-layout: auto;
  }
  .rc-table thead th {
    background: #f8fafc;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #475569;
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap !important;
  }
  .rc-table tbody td {
    padding: 13px 14px;
    vertical-align: top;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    white-space: normal !important;
    word-break: break-word;
    overflow-wrap: anywhere;
  }
  .rc-table tbody tr:hover {
    background: #f8fafc;
  }
  .rc-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
  }
  .rc-mini-stat {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 10px;
    text-align: center;
  }
  .rc-mini-stat .num {
    font-size: 20px;
    font-weight: 800;
    line-height: 1.2;
  }
  .rc-mini-stat .txt {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    margin-top: 2px;
  }
</style>

<div class="rc-page">
  <div class="container-fluid p-0">
    <!-- Hero Banner -->
    <div class="rc-hero">
      <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
        <div class="col-lg-8">
          <div class="rc-pill-live">
            <span class="rc-pill-dot"></span>
            <span>Root-Cause Intelligence Engine</span>
          </div>
          <h2 class="fw-bold text-white mb-2" style="font-size: 28px; letter-spacing: -0.02em;">
            Root-Cause AI Analyzer
          </h2>
          <p class="mb-0 text-white text-opacity-75" style="font-size: 13.5px; max-width: 660px; line-height: 1.55;">
            Diagnose why bookings are cancelling, halting, or getting deleted, why service providers are missing services, and where client drop-offs occur across the funnel.
          </p>
        </div>
        <div class="col-lg-4 d-flex justify-content-lg-end gap-2">
          <a href="<?= base_url('ai-analyst') ?>" class="btn btn-light fw-semibold rounded-pill px-4 py-2 shadow-sm" style="font-size: 13px;">
            <i class="bi bi-stars text-primary me-1"></i>Ask AI Analyst Chat
          </a>
        </div>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="rc-filter-bar">
      <div class="row g-3 align-items-end">
        <div class="col-6 col-md-2">
          <label class="form-label">Focus</label>
          <select class="form-select" id="rcFocus">
            <option value="all" <?= $focus === 'all' ? 'selected' : '' ?>>All Lost Bookings</option>
            <option value="cancelled" <?= $focus === 'cancelled' ? 'selected' : '' ?>>Cancelled Only</option>
            <option value="halted" <?= $focus === 'halted' ? 'selected' : '' ?>>Halted Only</option>
            <option value="deleted" <?= $focus === 'deleted' ? 'selected' : '' ?>>Deleted Only</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label">Date Range</label>
          <select class="form-select" id="rcDateRange">
            <option value="all_time" <?= $date_range === 'all_time' ? 'selected' : '' ?>>All Time</option>
            <option value="30_days" <?= $date_range === '30_days' ? 'selected' : '' ?>>Last 30 Days</option>
            <option value="7_days" <?= $date_range === '7_days' ? 'selected' : '' ?>>Last 7 Days</option>
            <option value="this_month" <?= $date_range === 'this_month' ? 'selected' : '' ?>>This Month</option>
            <option value="last_month" <?= $date_range === 'last_month' ? 'selected' : '' ?>>Last Month</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label">Service</label>
          <select class="form-select" id="rcService">
            <option value="all" <?= $service_type === 'all' ? 'selected' : '' ?>>All Services</option>
            <option value="walking" <?= $service_type === 'walking' ? 'selected' : '' ?>>Walking</option>
            <option value="grooming" <?= $service_type === 'grooming' ? 'selected' : '' ?>>Grooming</option>
            <option value="training" <?= $service_type === 'training' ? 'selected' : '' ?>>Training</option>
            <option value="sitting" <?= $service_type === 'sitting' ? 'selected' : '' ?>>Sitting</option>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">City</label>
          <input type="text" class="form-control" id="rcCity" value="<?= $city !== 'all' ? esc($city) : '' ?>" placeholder="e.g. Hyderabad, Bengaluru">
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
          <button type="button" class="btn btn-primary fw-semibold flex-grow-1" style="height: 40px; border-radius: 10px; font-size: 13px;" onclick="reloadDiagnostics()">
            <i class="bi bi-funnel-fill me-1"></i>Apply Filters
          </button>
          <button type="button" class="btn btn-outline-secondary fw-semibold" style="height: 40px; border-radius: 10px; font-size: 13px;" onclick="resetDiagnostics()">
            Reset
          </button>
        </div>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-4 col-xl-2">
        <div class="rc-kpi">
          <div class="rc-kpi-top">
            <span class="rc-kpi-lbl">Total Affected</span>
            <span class="rc-kpi-icon" style="background:#eef2ff;color:#4f46e5;"><i class="bi bi-exclamation-diamond"></i></span>
          </div>
          <div class="rc-kpi-val"><?= number_format($b['total_affected'] ?? 0) ?></div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="rc-kpi">
          <div class="rc-kpi-top">
            <span class="rc-kpi-lbl">Cancelled</span>
            <span class="rc-kpi-icon" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-x-circle"></i></span>
          </div>
          <div class="rc-kpi-val text-danger"><?= number_format($b['cancelled_count'] ?? 0) ?></div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="rc-kpi">
          <div class="rc-kpi-top">
            <span class="rc-kpi-lbl">Halted</span>
            <span class="rc-kpi-icon" style="background:#fef3c7;color:#d97706;"><i class="bi bi-pause-circle"></i></span>
          </div>
          <div class="rc-kpi-val" style="color:#d97706;"><?= number_format($b['halted_count'] ?? 0) ?></div>
          <?php if (!empty($b['onhold_count'])): ?>
            <div class="text-muted mt-1" style="font-size: 11px;">+ <?= number_format($b['onhold_count']) ?> On Hold</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="rc-kpi">
          <div class="rc-kpi-top">
            <span class="rc-kpi-lbl">Deleted</span>
            <span class="rc-kpi-icon" style="background:#f1f5f9;color:#475569;"><i class="bi bi-trash3"></i></span>
          </div>
          <div class="rc-kpi-val text-secondary"><?= number_format($b['deleted_count'] ?? 0) ?></div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="rc-kpi">
          <div class="rc-kpi-top">
            <span class="rc-kpi-lbl">
              Lost GMV
              <i class="bi bi-info-circle-fill text-muted ms-1" style="cursor:pointer;font-size:11px;"
                 data-bs-toggle="tooltip" data-bs-placement="top"
                 title="Sum of booking total_amount across all Cancelled, Halted, On Hold, and Deleted bookings matching the active filters."></i>
            </span>
            <span class="rc-kpi-icon" style="background:#e0e7ff;color:#4338ca;"><i class="bi bi-currency-rupee"></i></span>
          </div>
          <div class="rc-kpi-val" style="font-size: 20px; color:#4338ca;"><?= esc($b['total_lost_gmv_inr'] ?? '₹0.00') ?></div>
          <div class="text-muted mt-1" style="font-size: 10.5px;">Sum of booking value (<?= number_format($b['total_affected'] ?? 0) ?>)</div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="rc-kpi">
          <div class="rc-kpi-top">
            <span class="rc-kpi-lbl">SP Strikes / Holds</span>
            <span class="rc-kpi-icon" style="background:#fce7f3;color:#db2777;"><i class="bi bi-shield-exclamation"></i></span>
          </div>
          <div class="rc-kpi-val" style="font-size: 20px;"><?= number_format($sp['total_strikes'] ?? 0) ?> <span class="text-muted fs-6 fw-semibold">/ <?= number_format($sp['providers_on_hold'] ?? 0) ?></span></div>
        </div>
      </div>
    </div>

    <!-- Recovery Potential Banner -->
    <div class="rc-card mb-4" style="background: linear-gradient(90deg, #ecfdf5 0%, #f0fdf4 100%); border-color: #a7f3d0;">
      <div class="row align-items-center g-3">
        <div class="col-lg-8">
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-success rounded-pill px-3 py-1">Can These Become Successful?</span>
            <span class="fw-bold text-dark">Yes — <?= number_format($b['recoverable_count'] ?? 0) ?> bookings (<?= esc($b['recoverable_gmv_inr'] ?? '₹0.00') ?>) are recoverable</span>
          </div>
          <p class="mb-0 text-muted small">
            Most Halted bookings already received SP quotes but clients didn't pay, or failed at checkout / lacked nearby SPs. Reposting with automated quote reminders, wider SP radius, and payment-retry links can convert these into active bookings.
          </p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="<?= base_url('bookings/halted') ?>" class="btn btn-success btn-sm fw-semibold rounded-pill px-4">
            <i class="bi bi-arrow-repeat me-1"></i>Go to Halted Bookings to Repost
          </a>
        </div>
      </div>
    </div>

    <!-- Charts -->
    <div class="row g-3 mb-4">
      <div class="col-lg-7">
        <div class="rc-card">
          <div class="rc-card-title">Top Root Causes</div>
          <div class="rc-card-sub">Primary reasons behind cancelled, halted, and deleted bookings</div>
          <div style="height: 270px;"><canvas id="rcCausesChart"></canvas></div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="rc-card">
          <div class="rc-card-title">Booking Conversion &amp; Drop-off Funnel</div>
          <div class="rc-card-sub">Stage-by-stage progression from request creation to completion</div>
          <div style="height: 270px;"><canvas id="rcFunnelChart"></canvas></div>
        </div>
      </div>
    </div>

    <!-- Root-Cause Table (Full Width for Clean Readability) -->
    <div class="row g-3 mb-4">
      <div class="col-12">
        <div class="rc-card p-0 overflow-hidden">
          <div class="px-4 py-3 border-bottom bg-white d-flex justify-content-between align-items-center">
            <div>
              <div class="rc-card-title mb-0">Root-Cause Breakdown</div>
              <div class="text-muted small">Ranked by impacted booking volume · Lost GMV = sum of booking <code>total_amount</code> per root cause</div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table rc-table mb-0">
              <thead>
                <tr>
                  <th style="width: 30%;">Issue &amp; Why It Happens</th>
                  <th style="width: 36%;">How to Solve</th>
                  <th class="text-center" style="width: 12%;">Success Chance</th>
                  <th class="text-end" style="width: 10%;">Bookings</th>
                  <th class="text-end" style="width: 12%;">Lost GMV</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($b['root_causes'])): ?>
                  <?php foreach ($b['root_causes'] as $rc):
                    $pot = $rc['recovery_potential'] ?? 'Medium';
                    $potBadge = $pot === 'High' ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25'
                              : ($pot === 'Medium' ? 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25'
                              : 'bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25');
                  ?>
                    <tr>
                      <td>
                        <div class="fw-bold text-dark" style="font-size: 13px; line-height: 1.35;"><?= esc($rc['title'] ?? $rc['root_cause_code']) ?></div>
                        <div class="text-muted mt-1" style="font-size: 12px; line-height: 1.45;"><?= esc($rc['why_it_happens'] ?? $rc['sample_evidence']) ?></div>
                      </td>
                      <td class="text-dark" style="font-size: 12.5px; line-height: 1.45;"><?= esc($rc['how_to_fix'] ?? '') ?></td>
                      <td class="text-center">
                        <span class="rc-badge <?= $potBadge ?>"><?= esc($pot) ?></span>
                      </td>
                      <td class="text-end fw-bold" style="white-space: nowrap !important;">
                        <?= number_format($rc['count']) ?>
                        <div class="text-muted fw-normal" style="font-size: 11px;"><?= esc($rc['share_pct']) ?></div>
                      </td>
                      <td class="text-end fw-bold text-primary" style="white-space: nowrap !important;"><?= esc($rc['lost_gmv_inr']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5" class="text-center py-4 text-muted">No root-cause records for this filter.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- SP Delivery Diagnostics & City Hotspots -->
      <div class="col-lg-6">
        <div class="rc-card">
          <div class="rc-card-title">Why SPs Are Not Going for Service</div>
          <div class="rc-card-sub">Attendance, strikes, leaves, and off-platform leakage signals</div>

          <div class="row g-2 mb-4">
            <div class="col-4">
              <div class="rc-mini-stat">
                <div class="num text-danger"><?= number_format($sp['sp_no_show_bookings_count'] ?? 0) ?></div>
                <div class="txt">No-Show Bookings</div>
              </div>
            </div>
            <div class="col-4">
              <div class="rc-mini-stat">
                <div class="num" style="color:#d97706;"><?= number_format($sp['call_leakage_signals']['off_platform_payment'] ?? 0) ?></div>
                <div class="txt">Off-App Payment</div>
              </div>
            </div>
            <div class="col-4">
              <div class="rc-mini-stat">
                <div class="num text-dark"><?= number_format($sp['call_leakage_signals']['contact_sharing'] ?? 0) ?></div>
                <div class="txt">Contact Sharing</div>
              </div>
            </div>
          </div>

          <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: .04em;">Top Strike &amp; Non-Attendance Reasons</div>
          <div class="d-flex flex-column gap-2 mb-4">
            <?php foreach (array_slice($sp['strike_reasons'] ?? [], 0, 5) as $sr): ?>
              <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border">
                <span class="small text-dark">
                  <span class="badge me-1" style="background:#ffffff;color:#334155;border:1px solid #cbd5e1;"><?= ucfirst(esc($sr['strike_type'])) ?></span>
                  <?= esc($sr['reason']) ?>
                </span>
                <span class="badge rounded-pill px-2.5" style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;font-weight:700;"><?= number_format($sr['cnt']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: .04em;">Call Recording Complaint Themes</div>
          <div class="d-flex flex-wrap gap-2">
            <?php if (!empty($b['call_complaint_themes'])): ?>
              <?php foreach ($b['call_complaint_themes'] as $th): ?>
                <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;">
                  <?= esc($th['theme']) ?> · <?= (int)$th['mentions'] ?>
                </span>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="text-muted small">No call complaint themes detected in this window.</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Top Affected Cities & Services -->
      <div class="col-lg-6">
        <div class="rc-card">
          <div class="rc-card-title">City &amp; Service Hotspots</div>
          <div class="rc-card-sub">Where cancelled, halted, and deleted bookings are concentrated</div>
          <div class="row g-3">
            <div class="col-sm-6">
              <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: .04em;">Top Affected Cities</div>
              <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($b['city_hotspots'] ?? [], 0, 6) as $ch): ?>
                  <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border small">
                    <div>
                      <span class="fw-semibold text-dark"><?= esc($ch['city']) ?></span>
                      <div class="text-muted" style="font-size: 11px;">₹<?= number_format((float)($ch['lost_gmv'] ?? 0), 0) ?></div>
                    </div>
                    <span class="badge rounded-pill px-2.5 py-1" style="background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;font-weight:700;"><?= number_format($ch['count']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="text-uppercase fw-bold text-muted mb-2" style="font-size: 11px; letter-spacing: .04em;">By Service Type</div>
              <div class="d-flex flex-column gap-2">
                <?php foreach (($b['service_breakdown'] ?? []) as $sb): ?>
                  <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border small">
                    <div>
                      <span class="fw-semibold text-dark"><?= esc($sb['service']) ?></span>
                      <div class="text-muted" style="font-size: 11px;">₹<?= number_format((float)($sb['lost_gmv'] ?? 0), 0) ?></div>
                    </div>
                    <span class="badge rounded-pill px-2.5 py-1" style="background:#f1f5f9;color:#0f172a;border:1px solid #cbd5e1;font-weight:700;"><?= number_format($sb['count']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SP Supply & Performance Breakdown (Genuine, Actively Quoting, Active Not Quoting) -->
    <?php $seg = $sp['sp_supply_segments'] ?? []; ?>
    <div class="rc-card p-0 overflow-hidden mb-4">
      <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <div class="rc-card-title mb-0">Service Provider Behaviour &amp; Quoting Activity</div>
          <div class="text-muted small">
            Out of <strong><?= number_format($seg['total_active_approved'] ?? 0) ?></strong> Active &amp; Approved SPs:
            <span class="text-success fw-bold"><?= number_format($seg['genuine_completing_sps'] ?? 0) ?> Genuine (0 Strikes)</span> ·
            <span class="text-primary fw-bold"><?= number_format($seg['actively_quoting_sps'] ?? 0) ?> Actively Quoting</span> ·
            <span class="text-danger fw-bold"><?= number_format($seg['not_quoting_sps'] ?? 0) ?> Not Making Quotes</span>
          </div>
        </div>
        <ul class="nav nav-pills gap-1" id="spSegmentTabs" role="tablist">
          <li class="nav-item">
            <button class="btn btn-sm btn-success rounded-pill px-3 active" data-bs-toggle="pill" data-bs-target="#tabGenuineSp" type="button">
              Genuine SPs (<?= number_format($seg['genuine_completing_sps'] ?? 0) ?>)
            </button>
          </li>
          <li class="nav-item">
            <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#tabQuotingSp" type="button">
              Actively Quoting (<?= number_format($seg['actively_quoting_sps'] ?? 0) ?>)
            </button>
          </li>
          <li class="nav-item">
            <button class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="pill" data-bs-target="#tabSilentSp" type="button">
              Active Not Quoting (<?= number_format($seg['not_quoting_sps'] ?? 0) ?>)
            </button>
          </li>
        </ul>
      </div>

      <div class="tab-content">
        <!-- Tab 1: Genuine SPs -->
        <div class="tab-pane fade show active" id="tabGenuineSp">
          <div class="table-responsive">
            <table class="table rc-table mb-0">
              <thead>
                <tr>
                  <th>Provider</th>
                  <th>City</th>
                  <th class="text-center">Completed Bookings</th>
                  <th class="text-center">Quotes Submitted</th>
                  <th class="text-center">Late / Cancel Strikes</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($sp['genuine_sps'] ?? []) as $gsp):
                  $lateSt = (int)($gsp['late_strikes'] ?? 0);
                  $badSt  = (int)($gsp['cancel_complaint_strikes'] ?? 0);
                ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= esc($gsp['name']) ?></div>
                      <div class="text-muted small"><?= esc($gsp['phone']) ?></div>
                    </td>
                    <td><?= esc($gsp['city'] ?: 'N/A') ?></td>
                    <td class="text-center"><span class="badge rounded-pill px-2.5" style="background:#dcfce7;color:#15803d;font-weight:700;"><?= (int)$gsp['completed_cnt'] ?></span></td>
                    <td class="text-center fw-semibold"><?= (int)$gsp['quotes_cnt'] ?></td>
                    <td class="text-center">
                      <?php if ($lateSt === 0 && $badSt === 0): ?>
                        <span class="badge rounded-pill px-2.5" style="background:#f1f5f9;color:#334155;font-weight:700;">0 Strikes</span>
                      <?php else: ?>
                        <span class="badge rounded-pill px-2.5" style="background:#fef3c7;color:#b45309;font-weight:700;"><?= $lateSt ?> Late / <?= $badSt ?> Cancel</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Tab 2: Actively Quoting SPs -->
        <div class="tab-pane fade" id="tabQuotingSp">
          <div class="table-responsive">
            <table class="table rc-table mb-0">
              <thead>
                <tr>
                  <th>Provider</th>
                  <th>City</th>
                  <th class="text-center">Total Quotes</th>
                  <th class="text-center">Accepted</th>
                  <th class="text-center">Completed</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($sp['actively_quoting_sps'] ?? []) as $qsp): ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= esc($qsp['name']) ?></div>
                      <div class="text-muted small"><?= esc($qsp['phone']) ?></div>
                    </td>
                    <td><?= esc($qsp['city'] ?: 'N/A') ?></td>
                    <td class="text-center"><span class="badge rounded-pill px-2.5" style="background:#eef2ff;color:#4338ca;font-weight:700;"><?= (int)$qsp['total_quotes'] ?></span></td>
                    <td class="text-center fw-semibold"><?= (int)$qsp['accepted_quotes'] ?></td>
                    <td class="text-center fw-semibold text-success"><?= (int)$qsp['completed_quotes'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Tab 3: Active Approved SPs Not Making Quotes -->
        <div class="tab-pane fade" id="tabSilentSp">
          <div class="table-responsive">
            <table class="table rc-table mb-0">
              <thead>
                <tr>
                  <th>Provider</th>
                  <th>City</th>
                  <th>Approved Services</th>
                  <th class="text-center">Push Notifications Received</th>
                  <th class="text-center">Quotes Submitted</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($sp['not_quoting_sps'] ?? []) as $nsp): ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= esc($nsp['name']) ?></div>
                      <div class="text-muted small"><?= esc($nsp['phone']) ?></div>
                    </td>
                    <td><?= esc($nsp['city'] ?: 'N/A') ?></td>
                    <td><?= esc($nsp['approved_services']) ?></td>
                    <td class="text-center"><span class="badge rounded-pill px-2.5" style="background:#fef3c7;color:#b45309;font-weight:700;"><?= (int)$nsp['push_received'] ?></span></td>
                    <td class="text-center"><span class="badge rounded-pill px-2.5" style="background:#fee2e2;color:#b91c1c;font-weight:700;">0 Quotes</span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Sample Diagnosed Bookings -->
    <div class="rc-card p-0 overflow-hidden">
      <div class="px-4 py-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="rc-card-title mb-0">Recent Diagnosed Bookings</div>
          <div class="text-muted small">Latest affected bookings with quote counts and root-cause evidence</div>
        </div>
        <input type="text" class="form-control form-control-sm" id="rcSampleSearch" style="max-width: 280px; border-radius: 10px;" placeholder="Filter sample bookings...">
      </div>
      <div class="table-responsive">
        <table class="table rc-table mb-0" id="rcSampleTable">
          <thead>
            <tr>
              <th>Booking ID</th>
              <th>Service</th>
              <th>Status</th>
              <th>City</th>
              <th class="text-center">Quotes</th>
              <th class="text-end">Amount</th>
              <th>Diagnosed Root Cause</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($b['sample_cases'])): ?>
              <?php foreach ($b['sample_cases'] as $sc): ?>
                <tr class="rc-sample-row">
                  <td class="font-monospace fw-bold text-dark"><?= esc($sc['booking_id']) ?></td>
                  <td><?= esc($sc['service_type']) ?></td>
                  <td>
                    <?php if (!empty($sc['is_deleted'])): ?>
                      <span class="badge bg-secondary rounded-pill">Deleted</span>
                    <?php else: ?>
                      <span class="badge bg-light text-dark border rounded-pill"><?= esc($sc['status']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td><?= esc($sc['city']) ?></td>
                  <td class="text-center fw-bold"><?= (int)$sc['quotes'] ?></td>
                  <td class="text-end fw-semibold">₹<?= number_format((float)$sc['amount'], 2) ?></td>
                  <td>
                    <div class="fw-bold text-dark" style="font-size: 12.5px;"><?= esc($sc['root_cause_title'] ?? $sc['root_cause']) ?></div>
                    <div class="text-muted" style="font-size: 11.5px;"><?= esc($sc['evidence']) ?></div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" class="text-center py-4 text-muted">No sample bookings found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const initialCauses = <?= json_encode(array_slice($b['root_causes'] ?? [], 0, 8)) ?>;
const initialFunnel = <?= json_encode($fn['funnel_stages'] ?? []) ?>;

new Chart(document.getElementById('rcCausesChart'), {
  type: 'bar',
  data: {
    labels: initialCauses.map(x => x.title || x.root_cause_code.replace(/_/g, ' ')),
    datasets: [{
      label: 'Bookings',
      data: initialCauses.map(x => x.count),
      backgroundColor: '#6366f1',
      borderRadius: 8,
      barThickness: 20
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 11 } } },
      y: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
    }
  }
});

new Chart(document.getElementById('rcFunnelChart'), {
  type: 'bar',
  data: {
    labels: initialFunnel.map(x => x.stage),
    datasets: [{
      label: 'Bookings',
      data: initialFunnel.map(x => x.count),
      backgroundColor: ['#4f46e5', '#0ea5e9', '#10b981', '#22c55e', '#ef4444'],
      borderRadius: 8,
      barThickness: 32
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { display: false }, ticks: { font: { size: 10.5 } } },
      y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 11 } } }
    }
  }
});

document.getElementById('rcSampleSearch')?.addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('.rc-sample-row').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});

document.addEventListener('DOMContentLoaded', function() {
  if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
  }
});

function reloadDiagnostics() {
  const params = new URLSearchParams({
    focus: document.getElementById('rcFocus').value,
    date_range: document.getElementById('rcDateRange').value,
    service_type: document.getElementById('rcService').value,
    city: document.getElementById('rcCity').value.trim() || 'all'
  });
  window.location.href = '<?= base_url('ai-analyst/diagnostics') ?>?' + params.toString();
}

function resetDiagnostics() {
  window.location.href = '<?= base_url('ai-analyst/diagnostics') ?>';
}
</script>

<?= $this->endSection(); ?>
