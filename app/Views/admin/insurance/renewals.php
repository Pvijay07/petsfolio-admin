<?php echo $this->extend('admin/includes/header'); ?>
<!--start content-->

<?php echo $this->section('content'); ?>

<?php
if (!function_exists('getInitialsAvatar')) {
    function getInitialsAvatar($name, $id = 0) {
        $trimmed = trim($name ?? '');
        if (empty($trimmed) || $trimmed === 'Unknown') {
            return ['text' => '??', 'bg' => '#f1f5f9', 'color' => '#64748b'];
        }
        $words = preg_split('/\s+/', $trimmed);
        $initials = count($words) >= 2
            ? mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
            : mb_strtoupper(mb_substr($trimmed, 0, 2));

        $palettes = [
            ['bg' => '#ede9fe', 'color' => '#6366f1'],
            ['bg' => '#dbeafe', 'color' => '#2563eb'],
            ['bg' => '#dcfce7', 'color' => '#16a34a'],
            ['bg' => '#fce7f3', 'color' => '#db2777'],
            ['bg' => '#fef3c7', 'color' => '#d97706'],
            ['bg' => '#ccfbf1', 'color' => '#0d9488'],
        ];
        $idx = abs(crc32($trimmed . $id)) % count($palettes);
        return ['text' => $initials, 'bg' => $palettes[$idx]['bg'], 'color' => $palettes[$idx]['color']];
    }
}

$totalRenewals = count($renewals ?? []);
$manualCount = 0;
$autoCount = 0;
$totalPremiumRenewed = 0;
if (!empty($renewals)) {
    foreach ($renewals as $ren) {
        if (($ren->renewal_method ?? 'manual') === 'auto') $autoCount++;
        else $manualCount++;
        $totalPremiumRenewed += (float)($ren->premium_amount ?? 0);
    }
}
?>

<style>
  .nl-hero-banner {
    background: linear-gradient(135deg, #1e1b4b 0%, #2e1065 25%, #3730a3 60%, #4f46e5 100%);
    border-radius: 20px;
    padding: 28px 32px;
    color: #ffffff;
    box-shadow: 0 10px 30px -5px rgba(79, 70, 229, 0.25);
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
  }
  .nl-live-pill {
    display: inline-flex; align-items: center; gap: 7px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    padding: 5px 14px; border-radius: 50px;
    font-size: 11px; font-weight: 600; color: #ffffff; margin-bottom: 12px;
  }
  .nl-live-dot { width: 7px; height: 7px; background-color: #4ade80; border-radius: 50%; }
  .nl-stat-card {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 14px; padding: 14px 20px; text-align: center; min-width: 120px;
  }
  .nl-stat-card .label { font-size: 10px; font-weight: 700; text-transform: uppercase; color: rgba(255,255,255,0.72); display: block; margin-bottom: 4px; }
  .nl-stat-card .value { font-size: 24px; font-weight: 800; color: #ffffff; line-height: 1.1; }
  .nl-segmented-tabs {
    display: inline-flex; flex-wrap: wrap; background: #ffffff;
    border: 1px solid #e2e8f0; border-radius: 14px; padding: 5px; gap: 4px;
  }
  .nl-tab-pill {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;
    color: #64748b; text-decoration: none; transition: all 0.2s ease;
  }
  .nl-tab-pill:hover { color: #334155; background: #f8fafc; }
  .nl-tab-pill.active { background: #6366f1; color: #ffffff; }
  .nl-tab-badge { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 50px; background: #f1f5f9; color: #475569; }
  .nl-tab-pill.active .nl-tab-badge { background: rgba(255,255,255,0.22); color: #ffffff; }
  .nl-btn-action {
    height: 40px; padding: 0 16px; border-radius: 12px;
    font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 7px;
    background: #ffffff; border: 1px solid #e2e8f0; color: #334155; cursor: pointer;
  }
  .nl-filter-card {
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px;
    padding: 16px 20px; margin-bottom: 20px;
  }
  .nl-search-wrap { position: relative; }
  .nl-search-wrap .search-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
  .nl-search-input {
    width: 100%; height: 42px; padding: 0 14px 0 40px; border-radius: 11px;
    border: 1px solid #e2e8f0; background: #f8fafc; font-size: 13.5px;
  }
  .nl-select { height: 42px; border-radius: 11px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 13px; padding: 0 12px; }
  .nl-table-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; }
  .nl-table thead th {
    background: #f8fafc; font-size: 11px; font-weight: 700; text-transform: uppercase;
    color: #475569; padding: 14px 16px; border-bottom: 1px solid #e2e8f0;
  }
  .nl-table tbody td { padding: 14px 16px; font-size: 13.5px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
  .nl-avatar { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; }
  .status-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 50px; font-size: 11.5px; font-weight: 700; }
  .status-success { background: #dcfce7; color: #15803d; }
  .status-failed { background: #fee2e2; color: #b91c1c; }
  .status-pending { background: #fef3c7; color: #b45309; }
</style>

<div class="main-content" style="margin-top: 72px; padding: 24px 28px; background: #f8fafc; min-height: calc(100vh - 72px);">
  <div class="container-fluid p-0">
    <!-- Hero Banner -->
    <div class="nl-hero-banner">
      <div class="row align-items-center g-4 position-relative" style="z-index: 2;">
        <div class="col-lg-7">
          <div class="nl-live-pill">
            <span class="nl-live-dot"></span>
            <span>Policy Continuity Ledger</span>
          </div>
          <h2 class="fw-bold text-white mb-2" style="font-size: 30px;">Policy Renewal History</h2>
          <p class="mb-0 text-white text-opacity-75" style="font-size: 13.5px; max-width: 560px;">
            Complete audit trail of renewed pet insurance policies, previous vs. extended validity windows, renewal method, and admin remarks.
          </p>
        </div>
        <div class="col-lg-5">
          <div class="d-flex align-items-center gap-2 flex-wrap justify-content-lg-end">
            <div class="nl-stat-card">
              <span class="label">Total Renewals</span>
              <div class="value"><?= number_format($totalRenewals) ?></div>
            </div>
            <div class="nl-stat-card">
              <span class="label">Manual / Auto</span>
              <div class="value" style="font-size: 20px;"><?= $manualCount ?> / <?= $autoCount ?></div>
            </div>
            <div class="nl-stat-card">
              <span class="label">Renewed Value</span>
              <div class="value" style="color: #fde047; font-size: 20px;">₹<?= number_format($totalPremiumRenewed) ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Segmented Tabs & Action Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div class="nl-segmented-tabs">
        <a href="<?= base_url('enquiries') ?>" class="nl-tab-pill">
          <i class="bi bi-inbox-fill"></i><span>New Enquiries</span>
          <span class="nl-tab-badge"><?= $tabCounts['enquiries'] ?? 0 ?></span>
        </a>
        <a href="<?= base_url('active') ?>" class="nl-tab-pill">
          <i class="bi bi-shield-check"></i><span>Active Policies</span>
          <span class="nl-tab-badge"><?= $tabCounts['active'] ?? 0 ?></span>
        </a>
        <a href="<?= base_url('expiring') ?>" class="nl-tab-pill">
          <i class="bi bi-clock-history"></i><span>Expiring Soon</span>
          <span class="nl-tab-badge"><?= $tabCounts['expiring'] ?? 0 ?></span>
        </a>
        <a href="<?= base_url('claims') ?>" class="nl-tab-pill">
          <i class="bi bi-clipboard2-pulse"></i><span>Insurance Claims</span>
          <span class="nl-tab-badge"><?= $tabCounts['claims'] ?? 0 ?></span>
        </a>
        <a href="<?= base_url('renewals') ?>" class="nl-tab-pill active">
          <i class="bi bi-arrow-repeat"></i><span>Renewal History</span>
          <span class="nl-tab-badge"><?= $tabCounts['renewals'] ?? $totalRenewals ?></span>
        </a>
      </div>

      <button type="button" class="nl-btn-action" onclick="exportRenewalsToCSV()">
        <i class="bi bi-download"></i><span>Export CSV</span>
      </button>
    </div>

    <!-- Search & Filter -->
    <div class="nl-filter-card">
      <div class="row g-3 align-items-center">
        <div class="col-lg-6 col-md-5">
          <div class="nl-search-wrap">
            <i class="bi bi-search search-icon"></i>
            <input type="text" class="nl-search-input" id="searchRenewals" placeholder="Search by policy #, client name, phone, pet...">
          </div>
        </div>
        <div class="col-lg-3 col-md-4">
          <select class="nl-select w-100" id="methodFilter">
            <option value="all">All Methods</option>
            <option value="manual">Manual</option>
            <option value="auto">Auto</option>
          </select>
        </div>
        <div class="col-lg-3 col-md-3">
          <div class="d-flex align-items-center justify-content-md-end gap-2">
            <label class="text-muted small mb-0 fw-semibold">Show</label>
            <select class="nl-select" style="width: 80px;" id="entriesPerPage">
              <option value="10">10</option>
              <option value="25">25</option>
              <option value="50">50</option>
              <option value="all">All</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="nl-table-card">
      <div class="table-responsive">
        <table class="table nl-table mb-0" id="renewalsTable">
          <thead>
            <tr>
              <th class="text-center" style="width: 60px;">S.No.</th>
              <th>Client & Pet</th>
              <th>Policy #</th>
              <th>Previous Period</th>
              <th>Renewed Period</th>
              <th>Renewed On</th>
              <th class="text-center">Method</th>
              <th class="text-center">Status</th>
              <th>Remarks</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($renewals)): ?>
              <?php $sno = 1; foreach ($renewals as $ren):
                $avatar = getInitialsAvatar($ren->full_name ?? 'Client', $sno);
                $status = strtolower($ren->renewal_status ?? 'success');
                $statusClass = $status === 'success' ? 'status-success' : ($status === 'failed' ? 'status-failed' : 'status-pending');
              ?>
                <tr class="renewal-row" data-method="<?= esc($ren->renewal_method ?? 'manual') ?>">
                  <td class="text-center fw-bold text-muted" style="font-size: 12px;"><?= $sno ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <div class="nl-avatar" style="background: <?= $avatar['bg'] ?>; color: <?= $avatar['color'] ?>;">
                        <?= $avatar['text'] ?>
                      </div>
                      <div>
                        <div class="fw-bold text-dark"><?= esc($ren->full_name ?? 'Unknown') ?></div>
                        <div class="text-muted small"><?= esc($ren->phone ?? 'N/A') ?><?= !empty($ren->pet_name) ? ' · ' . esc($ren->pet_name) : '' ?></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="font-monospace fw-bold text-dark">#<?= esc($ren->policy_number ?? 'N/A') ?></span>
                    <div class="text-muted small"><?= esc($ren->coverage_type ?? 'Basic') ?> (<?= (int)($ren->duration_years ?? 1) ?>y)</div>
                  </td>
                  <td class="small text-muted">
                    <?= !empty($ren->old_start_date) ? date('d M Y', strtotime($ren->old_start_date)) : 'N/A' ?> →
                    <?= !empty($ren->old_end_date) ? date('d M Y', strtotime($ren->old_end_date)) : 'N/A' ?>
                  </td>
                  <td class="small fw-semibold text-dark">
                    <?= !empty($ren->new_start_date) ? date('d M Y', strtotime($ren->new_start_date)) : 'N/A' ?> →
                    <?= !empty($ren->new_end_date) ? date('d M Y', strtotime($ren->new_end_date)) : 'N/A' ?>
                  </td>
                  <td class="small">
                    <div class="fw-medium text-dark"><?= !empty($ren->renewed_on) ? date('d M Y, h:i A', strtotime($ren->renewed_on)) : 'N/A' ?></div>
                    <?php if (!empty($ren->renewed_by_name)): ?>
                      <div class="text-muted">By <?= esc($ren->renewed_by_name) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <span class="badge bg-light text-dark border rounded-pill px-3"><?= ucfirst(esc($ren->renewal_method ?? 'manual')) ?></span>
                  </td>
                  <td class="text-center">
                    <span class="status-pill <?= $statusClass ?>"><?= ucfirst($status) ?></span>
                  </td>
                  <td class="small text-muted"><?= esc($ren->remarks ?: '—') ?></td>
                </tr>
              <?php $sno++; endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" class="text-center py-5 text-muted">
                  <i class="bi bi-arrow-repeat fs-2 d-block mb-2 text-primary"></i>
                  No policy renewals recorded yet.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchRenewals');
    const methodFilter = document.getElementById('methodFilter');
    const rows = Array.from(document.querySelectorAll('.renewal-row'));

    function applyFilter() {
        const q = (searchInput.value || '').toLowerCase();
        const method = methodFilter.value;
        rows.forEach(row => {
            const textMatch = row.textContent.toLowerCase().includes(q);
            const methodMatch = method === 'all' || row.dataset.method === method;
            row.style.display = (textMatch && methodMatch) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', applyFilter);
    methodFilter?.addEventListener('change', applyFilter);
});

function exportRenewalsToCSV() {
    const rows = Array.from(document.querySelectorAll('#renewalsTable tbody tr.renewal-row'));
    if (!rows.length) { alert('No renewal records to export.'); return; }
    let csv = 'S.No,Client,Policy Number,Old Period,New Period,Renewed On,Method,Status,Remarks\n';
    rows.forEach((r, idx) => {
        const cells = r.querySelectorAll('td');
        const vals = Array.from(cells).map(c => '"' + c.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"');
        csv += vals.join(',') + '\n';
    });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `insurance_renewal_history_${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
}
</script>

<?php echo $this->endSection(); ?>
