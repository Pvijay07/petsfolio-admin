<?php echo $this->extend('admin/includes/header'); ?>
<!--start content-->

<?php echo $this->section('content'); ?>
<main class="main-content">
  <div class="position-relative iq-banner">
    <?php echo $this->include('admin/nav_bar') ?>
  </div>
  <div class="container-fluid px-4 mb-4 " style="margin-top: -50px !important;">
    <!-- Modern Header Section -->
    <div class="container-fluid p-0 mb-4">
      <div class="p-4 p-md-5 rounded-4 shadow-lg position-relative overflow-hidden text-white"
        style="background: linear-gradient(135deg, #1e1b4b 0%, #2e1065 25%, #3730a3 60%, #4f46e5 100%);">

        <!-- Subtle glass background circles -->
        <div class="position-absolute" style="top: -60px; right: -60px; width: 260px; height: 260px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0) 70%); pointer-events: none;"></div>
        <div class="position-absolute" style="bottom: -50px; left: 30%; width: 200px; height: 200px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%); pointer-events: none;"></div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 position-relative z-1">
          <div>
            <div class="d-flex align-items-center gap-2 mb-2.5">
              <span class="badge rounded-pill px-3 py-1.5 fw-bold d-inline-flex align-items-center gap-2"
                style="background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(10px); color: #a7f3d0; border: 1px solid rgba(255, 255, 255, 0.2); font-size: 0.8rem;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; display: inline-block; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.35);"></span>
                • Wallet & Ledger Tracking
              </span>
              <span class="badge rounded-pill px-2.5 py-1 text-white-50 tiny font-monospace" style="background: rgba(0,0,0,0.25);">
                Booking: #<?= $booking_id ?? 'N/A' ?>
              </span>
            </div>
            <h1 class="h2 fw-bold text-white mb-2 tracking-tight">Service Wallet Statement</h1>
            <p class="text-white-50 mb-0 fs-6">
              Track real-time payouts, commissions, refunds, and net wallet balances for service execution.
            </p>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2">
            <?php
            $fromParam = $from ?? request()->getGet('from') ?? request()->getGet('status');
            $returnTo = '';
            if (!empty($return_to)) {
              $returnTo = $return_to;
            } elseif (!empty($fromParam)) {
              $fromSlug = strtolower(trim($fromParam));
              if (in_array($fromSlug, ['in_progress', 'confirmed', 'active'])) {
                $returnTo = base_url('bookings/in_progress');
              } elseif (in_array($fromSlug, ['new', 'requests', 'bookingrequests', 'newrequests'])) {
                $returnTo = base_url('bookingRequests');
              } elseif ($fromSlug === 'completed') {
                $returnTo = base_url('bookings/completed');
              } elseif ($fromSlug === 'cancelled') {
                $returnTo = base_url('bookings/cancelled');
              } elseif ($fromSlug === 'halted') {
                $returnTo = base_url('bookings/halted');
              } elseif (in_array($fromSlug, ['no_show', 'no_shows', 'noshows'])) {
                $returnTo = base_url('bookings/no_shows');
              } elseif ($fromSlug === 'deleted') {
                $returnTo = base_url('bookings/deleted');
              } else {
                $returnTo = base_url('bookings/' . $fromSlug);
              }
            } else {
              $referer = service('request')->getServer('HTTP_REFERER');
              if (!empty($referer) && (str_contains($referer, '/bookings') || str_contains($referer, '/bookingRequests'))) {
                $returnTo = $referer;
              } else {
                $returnTo = base_url('bookings/in_progress');
              }
            }
            ?>
            <a href="<?= esc($returnTo) ?>"
              id="btn-back-to-bookings"
              onclick="if (document.referrer && (document.referrer.includes('/bookings') || document.referrer.includes('/bookingRequests'))) { event.preventDefault(); window.location.href = document.referrer; }"
              class="btn btn-outline-light rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2"
              style="backdrop-filter: blur(10px); border-color: rgba(255,255,255,0.3);">
              <i class="bi bi-arrow-left"></i> Back to Bookings
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-xl-12 col-lg-8">
        <!-- Summary Cards -->
        <div class="card border-0 shadow-sm mb-4 rounded-4 bg-white overflow-hidden">
          <div class="card-header px-4 py-3 bg-white border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(79, 70, 229, 0.1); color: #4f46e5;">
                <i class="bi bi-wallet2 fs-5"></i>
              </div>
              <h6 class="mb-0 fw-bold text-dark fs-6">Financial Ledger Overview</h6>
            </div>
            <span class="badge bg-light text-muted border rounded-pill px-3 py-1 tiny fw-semibold">
              <i class="bi bi-clock-history me-1 text-primary"></i>Live Audit Log
            </span>
          </div>
          <div class="card-body">
            <input type="hidden" name="booking_id" value="<?= $booking_id ?>" id="booking_id">
            <input type="hidden" name="service_id" value="<?= $service_id ?>" id="service_id">
            <input type="hidden" name="provider_id" value="<?= $provider_id ?>" id="provider_id">

            <div class="row g-4 summary-cards">
              <!-- Credit Amount Card -->
              <div class="col-sm-6 col-xl-3">
                <div class="card summary-card border-0 shadow-sm bg-credit mb-0">
                  <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <div>
                        <h6 class="text-muted mb-1 fw-semibold">Credit Amount</h6>
                        <h5 class="mb-0 fw-bold text-credit" id="creditAmount">₹0</h5>
                      </div>
                      <div class="card-icon">
                        <i class="bi bi-arrow-down-circle-fill text-credit"></i>
                      </div>
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-calendar-week me-1"></i>
                      Total credited amount
                    </div>
                  </div>
                </div>
              </div>

              <!-- Payment Card -->
              <div class="col-sm-6 col-xl-3">
                <div class="card summary-card border-0 shadow-sm bg-payment mb-0">
                  <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <div>
                        <h6 class="text-muted mb-1 fw-semibold">Provider Payment</h6>
                        <h5 class="mb-0 fw-bold text-warning" id="providerPayment">₹0</h5>
                      </div>
                      <div class="card-icon">
                        <i class="bi bi-cash-coin text-warning"></i>
                      </div>
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-person-badge me-1"></i>
                      Amount paid to provider
                    </div>
                  </div>
                </div>
              </div>

              <!-- Commission Card -->
              <div class="col-sm-6 col-xl-3">
                <div class="card summary-card border-0 shadow-sm bg-commission mb-0">
                  <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <div>
                        <h6 class="text-muted mb-1 fw-semibold">Platform Commission</h6>
                        <h5 class="mb-0 fw-bold text-secondary" id="platformCommission">₹0</h5>
                      </div>
                      <div class="card-icon">
                        <i class="bi bi-building text-secondary"></i>
                      </div>
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-percent me-1"></i>
                      10% platform fee
                    </div>
                  </div>
                </div>
              </div>

              <!-- Refund Card -->
              <div class="col-sm-6 col-xl-3">
                <div class="card summary-card border-0 shadow-sm bg-refund mb-0">
                  <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <div>
                        <h6 class="text-muted mb-1 fw-semibold">Client Refund</h6>
                        <h5 class="mb-0 fw-bold text-danger" id="clientRefund">₹0</h5>
                      </div>
                      <div class="card-icon">
                        <i class="bi bi-arrow-counterclockwise text-danger"></i>
                      </div>
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-arrow-left-right me-1"></i>
                      Total refunded amount
                    </div>
                  </div>
                </div>
              </div>

              <!-- Balance Card -->
              <div class="col-sm-6 col-xl-3">
                <div class="card summary-card border-0 shadow-sm bg-balance mb-0">
                  <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <div>
                        <h6 class="text-muted mb-1 fw-semibold">Balance Amount</h6>
                        <h5 class="mb-0 fw-bold text-primary" id="balanceAmount">₹0</h5>
                      </div>
                      <div class="card-icon">
                        <i class="bi bi-wallet2 text-primary"></i>
                      </div>
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-calculator me-1"></i>
                      Net wallet balance
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tracking Details Table -->
        <div class="card border-0 shadow-sm overflow-hidden rounded-4 bg-white">
          <div class="card-header px-4 py-3 bg-white border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(16, 185, 129, 0.1); color: #10b981;">
                <i class="bi bi-clock-history fs-5"></i>
              </div>
              <h6 class="mb-0 fw-bold text-dark fs-6">Tracking Details & Session Logs</h6>
            </div>
            <span class="text-muted tiny">
              <i class="bi bi-shield-check me-1 text-success"></i>Audited Records
            </span>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-striped table-hover mb-0" id="trackingTable">
                <thead id="trackingDetailsHeader">
                  <!-- Headers will be inserted here by JavaScript -->
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>

          <!-- Loading State -->
          <div id="loadingState" class="text-center py-5 d-none">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading tracking details...</p>
          </div>

          <!-- Empty State -->
          <div id="emptyState" class="text-center py-5 d-none">
            <div class="mb-3">
              <i class="bi bi-receipt display-1 text-muted"></i>
            </div>
            <h5 class="mb-2 text-dark">No tracking records found</h5>
            <p class="text-muted mb-0">No transaction history available for this booking.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Video Proof Modal -->
  <div class="modal fade" id="videoProofModal" tabindex="-1" aria-labelledby="videoProofModalLabel" aria-hidden="true" style="z-index: 1080 !important;">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
        <div class="modal-header bg-dark text-white border-0 px-4 py-3">
          <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger text-white" style="width: 36px; height: 36px;">
              <i class="bi bi-play-circle-fill fs-5"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold text-white mb-0" id="videoProofModalLabel">Video Proof</h5>
              <small class="text-white-50" id="videoProofSubtitle"></small>
            </div>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-0 bg-black text-center position-relative d-flex align-items-center justify-content-center" style="min-height: 380px;">
          <video id="trainingVideoProofPlayer" controls playsinline class="w-100" style="max-height: 72vh; background: #000; border-radius: 0;">
            Your browser does not support HTML5 video playback.
          </video>
        </div>
        <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-between align-items-center">
          <a href="#" id="videoDownloadBtn" target="_blank" download class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-download me-1"></i>Open / Download Video
          </a>
          <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Sitting Checklist & Media Modal -->
  <div class="modal fade" id="sittingChecklistModal" tabindex="-1" aria-labelledby="sittingChecklistModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
      <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
        <div class="modal-header text-white border-0 px-4 py-3" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%);">
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center bg-white bg-opacity-10 text-white" style="width: 42px; height: 42px;">
              <i class="bi bi-card-checklist fs-4 text-warning"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold text-white mb-0" id="sittingChecklistModalLabel">Sitting Session Checklist & Proofs</h5>
              <small class="text-white-50" id="sittingChecklistSubtitle"></small>
            </div>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4 bg-light">
          <div id="sittingChecklistModalContent">
            <!-- Dynamically populated via JS -->
          </div>
        </div>
        <div class="modal-footer bg-white px-4 py-2.5 border-top">
          <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Photo Viewer Modal (Lightbox) -->
  <div class="modal fade" id="photoViewerModal" tabindex="-1" aria-hidden="true" style="cursor: zoom-out; z-index: 1080 !important;">
    <!-- Fixed Top-Right Viewport Close Button -->
    <button type="button" class="btn position-fixed top-0 end-0 m-3 m-md-4 rounded-circle d-flex align-items-center justify-content-center shadow-lg" data-bs-dismiss="modal" aria-label="Close" style="width: 48px; height: 48px; background: #000000 !important; border: 2px solid #ffffff !important; z-index: 1090; cursor: pointer; padding: 0;" title="Close (Esc)">
      <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
        <line x1="18" y1="6" x2="6" y2="18"></line>
        <line x1="6" y1="6" x2="18" y2="18"></line>
      </svg>
    </button>
    <div class="modal-dialog modal-dialog-centered modal-lg" style="pointer-events: none;">
      <div class="modal-content bg-transparent border-0 shadow-none text-center" style="pointer-events: auto;">
        <div class="position-relative d-inline-block mx-auto" id="photoViewerContainer" style="cursor: default; max-width: 90vw;">
          <!-- Close button on image corner -->
          <button type="button" class="btn position-absolute top-0 end-0 m-2 rounded-circle d-flex align-items-center justify-content-center shadow-lg" data-bs-dismiss="modal" aria-label="Close" style="width: 38px; height: 38px; background: #000000 !important; border: 2px solid #ffffff !important; z-index: 1060; cursor: pointer; padding: 0;" title="Close">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
          <img id="photoViewerImage" src="" alt="Proof Photo" class="img-fluid rounded-3 shadow-lg" style="max-height: 80vh; max-width: 100%; background: #fff; display: block;">
          <div class="mt-2.5 d-flex flex-wrap align-items-center justify-content-center gap-2">
            <div id="photoViewerCaption" class="text-white bg-dark bg-opacity-75 px-3 py-1.5 rounded-pill small d-inline-block"></div>
            <a id="photoViewerDownload" href="#" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3 py-1 text-decoration-none shadow-sm">
              <i class="bi bi-box-arrow-up-right me-1"></i>Open Full Size
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Direct Wallet Payment Release & Client OTP Modal -->
  <div class="modal fade" id="paymentReleaseModal" tabindex="-1" aria-labelledby="paymentReleaseModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
        <div class="modal-header text-white border-0 px-4 py-3" style="background: linear-gradient(135deg, #1e1b4b 0%, #2e1065 50%, #4338ca 100%);">
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center bg-white bg-opacity-15 text-white" style="width: 44px; height: 44px;">
              <i class="bi bi-shield-check fs-4 text-warning"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold text-white mb-0" id="paymentReleaseModalLabel">Direct Wallet Payment Release</h5>
              <small class="text-white-50">Authorized Client-to-SP Wallet Transfer with Mandatory OTP Verification</small>
            </div>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4 bg-light">
          <!-- Loading Spinner -->
          <div id="releaseModalLoading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
              <span class="visually-hidden">Calculating...</span>
            </div>
            <div class="text-muted fw-semibold mt-3">Evaluating session eligibility & calculating per-walk split...</div>
          </div>

          <!-- Content Container -->
          <div id="releaseModalContent" class="d-none">
            <!-- Step 1: Walk & Booking Details -->
            <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
              <div class="card-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-2.5">
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fw-bold">
                    <span id="pr_service_name">Walking</span> Session
                  </span>
                  <span class="text-muted small">
                    Booking: <strong class="text-dark font-monospace" id="pr_booking_id">#</strong>
                    (<span id="pr_booking_status" class="badge bg-light text-dark border"></span>)
                  </span>
                </div>

                <!-- VR Condition Indicator Banner (VR Diagram) -->
                <div id="pr_vr_banner" class="alert alert-light border py-2 px-3 small rounded-3 mb-2.5 d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm d-none">
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary px-2 py-1 rounded-pill" id="pr_vr_badge">Condition #</span>
                    <div>
                      <strong class="text-dark d-block font-12" id="pr_vr_title">Walking Service Value-Realization</strong>
                      <span class="text-muted font-11" id="pr_vr_description">-</span>
                    </div>
                  </div>
                  <div>
                    <span class="badge bg-light text-primary border px-2.5 py-1 rounded-pill font-11" id="pr_vr_flow">
                      <i class="bi bi-wallet2 me-1"></i> <span id="pr_vr_flow_text">From Client Withdraw Wallet → SP Wallet</span>
                    </span>
                  </div>
                </div>

                <div class="row g-2 small">
                  <div class="col-md-4 col-6">
                    <span class="text-muted d-block">Pet Name:</span>
                    <strong class="text-dark fs-6" id="pr_pet_name">-</strong>
                  </div>
                  <div class="col-md-4 col-6">
                    <span class="text-muted d-block">Session Date & Time:</span>
                    <strong class="text-dark" id="pr_session_time">-</strong>
                  </div>
                  <div class="col-md-4 col-12">
                    <span class="text-muted d-block">Release Method:</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded-pill fw-bold" id="pr_vr_action_badge">
                      <i class="bi bi-person-badge-fill me-1"></i>Admin Release
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Step 2: Financial Calculation Split Cards -->
            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 bg-white h-100 border-start border-4 border-danger">
                  <div class="card-body p-3 text-center">
                    <div class="text-muted tiny text-uppercase fw-bold mb-1">Client Wallet Debit</div>
                    <div class="h3 fw-bold text-danger mb-0" id="pr_client_debit">₹0.00</div>
                    <small class="text-muted extra-small">Per-walk gross amount</small>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 bg-white h-100 border-start border-4 border-warning">
                  <div class="card-body p-3 text-center">
                    <div class="text-muted tiny text-uppercase fw-bold mb-1">Platform Commission</div>
                    <div class="h3 fw-bold text-warning mb-0" id="pr_platform_fee">₹0.00</div>
                    <small class="text-muted extra-small">Retained platform fee</small>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 bg-white h-100 border-start border-4 border-success">
                  <div class="card-body p-3 text-center">
                    <div class="text-muted tiny text-uppercase fw-bold mb-1">SP Wallet Credit</div>
                    <div class="h3 fw-bold text-success mb-0" id="pr_sp_credit">₹0.00</div>
                    <small class="text-muted extra-small">Net earnings credited</small>
                  </div>
                </div>
              </div>
            </div>

            <!-- Step 3: Parties & Live Wallet Balance Check -->
            <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
              <div class="card-body p-3">
                <div class="row g-3">
                  <!-- Client Box -->
                  <div class="col-md-6 border-end-md">
                    <div class="d-flex align-items-center gap-2 mb-2">
                      <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 32px; height: 32px;">
                        <i class="bi bi-person-fill"></i>
                      </div>
                      <div>
                        <div class="fw-bold text-dark small" id="pr_client_name">Client</div>
                        <div class="text-muted tiny" id="pr_client_phone">Phone: -</div>
                      </div>
                    </div>
                    <div class="p-2.5 rounded-2 bg-light d-flex justify-content-between align-items-center">
                      <span class="small text-muted">Available Wallet:</span>
                      <strong class="small fw-bold" id="pr_client_wallet_display">₹0.00</strong>
                    </div>
                  </div>

                  <!-- SP Box -->
                  <div class="col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-2">
                      <div class="rounded-circle d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 32px; height: 32px;">
                        <i class="bi bi-person-badge-fill"></i>
                      </div>
                      <div>
                        <div class="fw-bold text-dark small" id="pr_provider_name">Service Provider</div>
                        <div class="text-muted tiny" id="pr_provider_phone">Phone: -</div>
                      </div>
                    </div>
                    <div class="p-2.5 rounded-2 bg-light d-flex justify-content-between align-items-center">
                      <span class="small text-muted">Current SP Balance:</span>
                      <strong class="small fw-bold text-success" id="pr_sp_wallet_display">₹0.00</strong>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Wallet Balance Validation Alert -->
            <div id="pr_balance_alert" class="mb-3">
              <!-- Dynamically populated based on sufficient/insufficient balance -->
            </div>

            <!-- Step 4: Client OTP Verification Box -->
            <div class="card border-0 shadow-sm rounded-3 bg-white" id="pr_otp_section">
              <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-key-fill text-primary"></i>
                  <span class="fw-bold text-dark small">Mandatory Client OTP Verification</span>
                </div>
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle tiny px-2 py-0.5 rounded-pill">
                  <i class="bi bi-shield-lock me-1"></i>Required
                </span>
              </div>
              <div class="card-body p-3">
                <p class="text-muted small mb-3">
                  To protect client funds, an OTP must be communicated by the client to authorize debiting their wallet for this completed service.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                  <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" id="btnSendClientOtp">
                    <i class="bi bi-chat-left-dots"></i>
                    <span id="btnSendOtpText">Dispatch OTP to Client Mobile</span>
                  </button>
                  <span class="text-muted small" id="pr_otp_status_msg"></span>
                </div>

                <div class="row g-2 align-items-center">
                  <div class="col-md-5">
                    <label class="form-label small fw-bold text-dark mb-1">Enter 4-Digit Client OTP</label>
                    <input type="text" class="form-control form-control-lg text-center font-monospace fw-bold"
                      id="pr_input_otp" maxlength="4" placeholder="• • • •" autocomplete="off" style="font-size: 1.3rem; letter-spacing: 0.35rem;">
                  </div>
                  <div class="col-md-7">
                    <label class="form-label small text-muted mb-1">Admin Notes / Remarks (Optional)</label>
                    <input type="text" class="form-control" id="pr_admin_notes" placeholder="e.g. Client confirmed completed walk over call">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-white px-4 py-3 border-top d-flex justify-content-between align-items-center">
          <button type="button" class="btn btn-light rounded-pill px-4 border" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5" id="btnConfirmReleasePayment" disabled>
            <i class="bi bi-check-circle-fill"></i>
            <span>Verify OTP & Transfer Payment</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Audit Record / Receipt Modal -->
  <div class="modal fade" id="paymentReleaseAuditModal" tabindex="-1" aria-labelledby="paymentReleaseAuditModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
      <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
        <div class="modal-header bg-dark text-white border-0 px-4 py-3">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-receipt text-warning fs-5"></i>
            <h5 class="modal-title fw-bold text-white mb-0" id="paymentReleaseAuditModalLabel">Payment Release Audit Receipt</h5>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4 bg-light" id="paymentReleaseAuditContent">
          <!-- Populated dynamically via JS -->
        </div>
        <div class="modal-footer bg-white px-4 py-2 border-top">
          <button type="button" class="btn btn-secondary rounded-pill px-4 btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <?php echo $this->include('admin/footer') ?>
</main>

<style>
  /* Tracking Photo Thumbnails */
  .tracking-photo-thumb {
    transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  }

  .tracking-photo-thumb:hover {
    transform: translateY(-2px);
  }

  .tracking-photo-thumb img {
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    transition: all 0.2s ease;
  }

  .tracking-photo-thumb:hover img {
    box-shadow: 0 6px 16px rgba(79, 70, 229, 0.25) !important;
    border-color: #6366f1 !important;
    transform: scale(1.06);
  }

  /* Modern Card Styling */
  .summary-card {
    border: none;
    border-radius: 12px;
    transition: all 0.3s ease;
    overflow: hidden;
    position: relative;
  }

  .summary-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
  }

  .summary-card .card-body {
    padding: 1.5rem;
    position: relative;
    z-index: 1;
  }

  .summary-card .card-icon {
    position: absolute;
    right: 20px;
    top: 20px;
    font-size: 2.5rem;
    opacity: 0.1;
    z-index: 0;
  }

  /* Custom Scrollbar */
  .table-responsive::-webkit-scrollbar {
    height: 8px;
  }

  .table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
  }

  .table-responsive::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
  }

  .table-responsive::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
  }

  /* Status Badges */
  .status-badge {
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    font-weight: 500;
    font-size: 0.85rem;
  }

  .status-pending {
    background: rgba(245, 158, 11, 0.1) !important;
    color: #d97706 !important;
    border: 1px solid rgba(245, 158, 11, 0.2) !important;
  }

  .status-approved {
    background: rgba(34, 197, 94, 0.1) !important;
    color: #16a34a !important;
    border: 1px solid rgba(34, 197, 94, 0.2) !important;
  }

  .status-rejected {
    background: rgba(239, 68, 68, 0.1) !important;
    color: #dc2626 !important;
    border: 1px solid rgba(239, 68, 68, 0.2) !important;
  }

  .status-processing {
    background: rgba(59, 130, 246, 0.1) !important;
    color: #2563eb !important;
    border: 1px solid rgba(59, 130, 246, 0.2) !important;
  }

  .status-refunded {
    background: rgba(168, 85, 247, 0.1) !important;
    color: #9333ea !important;
    border: 1px solid rgba(168, 85, 247, 0.2) !important;
  }

  /* Table Styling */
  .table thead th {
    background: #f8fafc !important;
    color: #475569 !important;
    font-weight: 700;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    border-bottom: 2px solid #e2e8f0;
    padding: 0.85rem 1rem;
  }

  .table tbody td {
    padding: 1rem 1.5rem;
    vertical-align: middle;
    border-color: #f1f5f9;
    color: #475569;
  }

  .table tbody tr:hover {
    background-color: rgba(198, 210, 255, 0.05) !important;
  }

  .table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(248, 250, 252, 0.5);
  }

  /* Amount Colors */
  .text-credit {
    color: #16a34a !important;
  }

  .text-debit {
    color: #dc2626 !important;
  }

  .text-warning {
    color: #d97706 !important;
  }

  /* Card Background Colors */
  .bg-credit {
    background: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(34, 197, 94, 0.05)) !important;
    border: 1px solid rgba(34, 197, 94, 0.2) !important;
  }

  .bg-payment {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(245, 158, 11, 0.05)) !important;
    border: 1px solid rgba(245, 158, 11, 0.2) !important;
  }

  .bg-commission {
    background: linear-gradient(135deg, rgba(100, 116, 139, 0.1), rgba(100, 116, 139, 0.05)) !important;
    border: 1px solid rgba(100, 116, 139, 0.2) !important;
  }

  .bg-refund {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05)) !important;
    border: 1px solid rgba(239, 68, 68, 0.2) !important;
  }

  .bg-balance {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.05)) !important;
    border: 1px solid rgba(59, 130, 246, 0.2) !important;
  }

  /* Modern Header */
  .modern-header {
    background: linear-gradient(135deg, #3f30e3 0%, #5555fa 100%) !important;
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
  }

  .modern-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 200px;
    height: 200px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    transform: translate(30%, -30%);
  }

  .modern-header h1 {
    font-weight: 700;
    margin-bottom: 0.5rem;
    position: relative;
    z-index: 1;
  }

  .modern-header p {
    opacity: 0.9;
    font-size: 1.1rem;
    position: relative;
    z-index: 1;
  }

  /* Responsive Design */
  @media (max-width: 768px) {
    .modern-header {
      padding: 1.5rem;
    }

    .modern-header h1 {
      font-size: 1.5rem;
    }

    .modern-header p {
      font-size: 1rem;
    }

    .summary-card .card-body {
      padding: 1rem;
    }

    .table thead th,
    .table tbody td {
      padding: 0.75rem;
      font-size: 0.9rem;
    }

    .summary-cards .col-sm-7 {
      flex: 0 0 auto;
      width: 100%;
    }
  }

  @media (max-width: 576px) {
    .modern-header {
      text-align: center;
    }

    .status-badge {
      font-size: 0.75rem;
      padding: 0.25rem 0.5rem;
    }

    .table-responsive {
      font-size: 0.9rem;
    }
  }

  /* Animation for table rows */
  @keyframes fadeIn {
    from {
      opacity: 0;
      transform: translateY(10px);
    }

    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .table tbody tr {
    animation: fadeIn 0.3s ease-out;
  }

  /* Loading state */
  .loading-shimmer {
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
  }

  @keyframes shimmer {
    0% {
      background-position: -200% 0;
    }

    100% {
      background-position: 200% 0;
    }
  }
</style>

<script>
  $(document).ready(function() {
    var bookingId = $('#booking_id').val();
    var serviceId = $('#service_id').val();
    var providerId = $('#provider_id').val();

    // Show loading state
    $('#loadingState').removeClass('d-none');

    $.ajax({
      url: '<?php echo base_url('getBookingDetails') ?>',
      type: 'POST',
      data: {
        booking_id: bookingId,
        service_id: serviceId,
        provider_id: providerId
      },
      dataType: 'json',
      success: function(response) {
        $('#loadingState').addClass('d-none');
        processBookingDetails(response, serviceId);
      },
      error: function(xhr, status, error) {
        $('#loadingState').addClass('d-none');
        console.error(error);
        showError('Error fetching booking details');
      }
    });

    function processBookingDetails(response, serviceId) {
      // Helper to escape HTML characters safely
      function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      // Financial ledger global state variables for this render
      var creditAmount = 0;
      var currentWalletBalance = parseFloat(response && response.data ? response.data.service_amount : 0) || 0;
      var totalProcessedDebits = 0;
      var totalSpAmount = 0;
      var totalCommission = 0;
      var totalRefund = 0;
      var initialCredit = currentWalletBalance;
      var runningBalance = currentWalletBalance;

      if (response && response.data && response.data.walletDetails && response.data.walletDetails.booking) {
        var bkg = response.data.walletDetails.booking;
        creditAmount = parseFloat(bkg.bid_amount || bkg.walking_amount || bkg.training_amount || bkg.sitting_amount || bkg.grooming_amount || bkg.boarding_amount || 0);
      }

      // Clear previous data
      $('#trackingTable tbody').empty();

      // Hide empty state initially
      $('#emptyState').addClass('d-none');

      // Store current trackings globally for modal inspection
      window.currentTrackings = response.data.trackings || [];
      window.currentApiBase = response.data.api_base || '';

      // Helper to render Start / End photo thumbnails
      function renderPhotoThumbnail(photoUrl, label, petName, dateStr, type) {
        if (!photoUrl) {
          return `
            <span class="badge bg-light text-muted border tiny fw-normal" title="No ${label} uploaded">
              <i class="bi bi-camera-slash me-1"></i>No photo
            </span>
          `;
        }
        var isStart = type === 'start';
        var badgeColor = isStart ? 'success' : 'primary';
        var iconClass = isStart ? 'bi-box-arrow-in-right' : 'bi-box-arrow-left';
        var captionText = `${label} • ${petName || 'Pet'} • ${dateStr || ''}`;

        return `
          <div class="d-inline-flex flex-column align-items-center">
            <div class="position-relative d-inline-block tracking-photo-thumb" 
                 title="Click to zoom ${label}">
              <img src="${photoUrl}" 
                   class="rounded-3 border shadow-sm object-fit-cover view-photo-zoom" 
                   data-photo-url="${photoUrl}" 
                   data-caption="${captionText}" 
                   style="width: 44px; height: 44px; cursor: pointer;" 
                   alt="${label}"
                   loading="lazy">
              <span class="badge bg-${badgeColor} position-absolute bottom-0 end-0 p-1 rounded-circle shadow-sm" 
                    title="${label}" 
                    style="transform: translate(25%, 25%); line-height: 1; pointer-events: none;">
                <i class="bi ${iconClass}" style="font-size: 8px;"></i>
              </span>
            </div>
          </div>
        `;
      }

      // Helper to render Payment Release button or Released audit badge
      function renderPaymentReleaseAction(tracking, serviceId, bookingId) {
        var tId = tracking.tracking_id || tracking.id || tracking.track_id;
        if (tracking.release_status === 'released') {
          return `
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1 tiny fw-bold d-inline-flex align-items-center gap-1 btn-view-audit shadow-sm"
                    data-tracking-id="${tId}"
                    data-service-id="${serviceId}"
                    data-booking-id="${bookingId}"
                    title="Payment Released. Click to view audit log and receipt.">
              <i class="bi bi-patch-check-fill text-success"></i>
              <span>Released</span>
            </button>
          `;
        }

        // Direct payment release is strictly enabled for Walking service only (serviceId == 4)
        if (serviceId != 4 && serviceId != '4') {
          var nonWalkStatus = 'N/A';
          if (tracking.payment_status === 'paid' || tracking.payment_status === '1' || tracking.payment_status === 'completed') {
            nonWalkStatus = 'Paid';
          } else if (tracking.status === 'Untracked' || tracking.status === 'cancelled' || tracking.status === 'rejected') {
            nonWalkStatus = tracking.status ? (tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1)) : 'N/A';
          } else if (tracking.status === 'in_progress') {
            nonWalkStatus = 'In Progress';
          } else if (tracking.status === 'completed' || tracking.status === 'approved') {
            nonWalkStatus = tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1);
          } else if (tracking.payment_status) {
            nonWalkStatus = tracking.payment_status.charAt(0).toUpperCase() + tracking.payment_status.slice(1);
          }
          return `<span class="badge bg-light text-muted border rounded-pill px-2 py-1 tiny">${nonWalkStatus}</span>`;
        }

        if (tracking.is_eligible_for_release) {
          var vrPill = '';
          if (tracking.vr_condition) {
            var color = tracking.vr_badge_color || 'primary';
            vrPill = `<span class="badge bg-${color}-subtle text-${color} border border-${color}-subtle font-9 px-1.5 py-0.5 rounded-pill mt-0.5" title="${escapeHtml(tracking.vr_title || '')}"><i class="bi ${tracking.vr_icon || 'bi-info-circle'} me-1 font-9"></i>${escapeHtml(tracking.vr_short_title || ('Condition ' + tracking.vr_condition))}</span>`;
          }
          return `
            <div class="d-inline-flex flex-column align-items-center gap-1">
              <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1 tiny fw-bold d-inline-flex align-items-center gap-1 btn-release-payment shadow-sm"
                      data-tracking-id="${tId}"
                      data-service-id="${serviceId}"
                      data-booking-id="${bookingId}"
                      data-pet="${tracking.pet_name || 'Pet'}"
                      data-date="${tracking.tracking_date || ''}"
                      data-time="${tracking.service_time || ''}"
                      title="${escapeHtml(tracking.vr_title || 'Click to initiate direct wallet transfer.')}">
                <i class="bi bi-wallet2"></i>
                <span>Release Payment</span>
              </button>
              ${vrPill}
            </div>
          `;
        }

        var statusText = 'Ineligible';
        if (tracking.payment_status === 'paid' || tracking.payment_status === '1' || tracking.payment_status === 'completed') {
          statusText = 'Paid';
        } else if (tracking.status === 'Untracked' || tracking.status === 'cancelled' || tracking.status === 'rejected') {
          statusText = tracking.status ? (tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1)) : 'Ineligible';
        } else if (tracking.status === 'in_progress') {
          statusText = 'In Progress';
        }

        return `<span class="badge bg-light text-muted border rounded-pill px-2 py-1 tiny">${statusText}</span>`;
      }

      // Populate tracking details
      if (response.data.trackings && response.data.trackings.length > 0) {
        console.log("Trackings", response.data.trackings);
        // Set headers based on service type
        if (serviceId == '4') { // Walking service
          $('#trackingDetailsHeader').html(`
            <tr>
              <th class="py-3 text-center">Pet Name</th>
              <th class="py-3 text-center">Breed</th>
              <th class="py-3 text-center">Date</th>
              <th class="py-3 text-center">Service Time</th>
              <th class="py-3 text-center">Start Time</th>
              <th class="py-3 text-center">End Time</th>
              <th class="py-3 text-center">Start Photo</th>
              <th class="py-3 text-center">End Photo</th>
              <th class="py-3 text-center">Status</th>
              <th class="py-3 text-center">Approval</th>
              <th class="py-3 text-center">Payment Status</th>
              <th class="py-3 text-center">Debit</th>
              <th class="py-3 text-center">Commission</th>
              <th class="py-3 text-center">Wallet Balance</th>
              <th class="py-3 text-center">Action</th>
            </tr>
          `);
        } else if (serviceId == '3') { // Training service
          $('#trackingDetailsHeader').html(`
            <tr>
              <th class="py-3 text-center">Pet Name</th>
              <th class="py-3 text-center">Breed</th>
              <th class="py-3 text-center">Addon / Command</th>
              <th class="py-3 text-center">Date</th>
              <th class="py-3 text-center">Video Proof</th>
              <th class="py-3 text-center">Status</th>
              <th class="py-3 text-center">Approval</th>
              <th class="py-3 text-center">Approved At</th>
              <th class="py-3 text-center">Payment Status</th>
              <th class="py-3 text-center">Debit</th>
              <th class="py-3 text-center">Commission</th>
              <th class="py-3 text-center">Wallet Balance</th>
              <th class="py-3 text-center">Action</th>
            </tr>
          `);
        } else if (serviceId == '6') { // Sitting service
          $('#trackingDetailsHeader').html(`
            <tr>
              <th class="py-3 text-center">Pet Name</th>
              <th class="py-3 text-center">Breed</th>
              <th class="py-3 text-center">Date</th>
              <th class="py-3 text-center">Service Time</th>
              <th class="py-3 text-center">Start Time</th>
              <th class="py-3 text-center">End Time</th>
              <th class="py-3 text-center">Start Photo</th>
              <th class="py-3 text-center">End Photo</th>
              <th class="py-3 text-center">Checklists & Proofs</th>
              <th class="py-3 text-center">Status</th>
              <th class="py-3 text-center">Approval</th>
              <th class="py-3 text-center">Payment Status</th>
              <th class="py-3 text-center">Debit</th>
              <th class="py-3 text-center">Commission</th>
              <th class="py-3 text-center">Wallet Balance</th>
              <th class="py-3 text-center">Action</th>
            </tr>
          `);
        } else if (serviceId == '2') { // Grooming service
          $('#trackingDetailsHeader').html(`
            <tr>
              <th class="py-3 text-center">Pet Name</th>
              <th class="py-3 text-center">Breed</th>
              <th class="py-3 text-center">Addon</th>
              <th class="py-3 text-center">Date</th>
              <th class="py-3 text-center">Status</th>
              <th class="py-3 text-center">Approval</th>
              <th class="py-3 text-center">Approved At</th>
              <th class="py-3 text-center">Payment Status</th>
              <th class="py-3 text-center">Debit</th>
              <th class="py-3 text-center">Commission</th>
              <th class="py-3 text-center">Wallet Balance</th>
              <th class="py-3 text-center">Action</th>
            </tr>
          `);
        } else if (serviceId == '1') { // Boarding service
          $('#trackingDetailsHeader').html(`
            <tr>
              <th class="py-3 text-center">Pet Name</th>
              <th class="py-3 text-center">Breed</th>
              <th class="py-3 text-center">Service Time</th>
              <th class="py-3 text-center">Start Time</th>
              <th class="py-3 text-center">End Time</th>
              <th class="py-3 text-center">Status</th>
              <th class="py-3 text-center">Approval</th>
              <th class="py-3 text-center">Payment Status</th>
              <th class="py-3 text-center">Action</th>
            </tr>
          `);
        }

        currentWalletBalance = parseFloat(response.data.service_amount) || 0;
        totalProcessedDebits = 0;
        totalSpAmount = 0;
        totalCommission = 0;
        totalRefund = 0;

        // Pre-calculate total debits that have already been deducted
        $.each(response.data.trackings, function(idx, t) {
          var isTrackPaid = t.payment_status === 'paid' || t.payment_status === '1' || (t.release_info && t.release_info.status === 'released');
          var isTrackUntracked = t.status === 'Untracked' || t.status === 'rejected';
          var itemDebit = (t.release_info && parseFloat(t.release_info.client_debit_amount) > 0)
            ? parseFloat(t.release_info.client_debit_amount)
            : (parseFloat(t.client_share) || parseFloat(t.clnetAmount) || parseFloat(t.addon_price) || 0);

          if (isTrackUntracked || isTrackPaid) {
            totalProcessedDebits += itemDebit;
          }
        });

        // The initial credit before any completed sessions were debited
        var bookingBidAmount = (response.data.walletDetails && response.data.walletDetails.booking && parseFloat(response.data.walletDetails.booking.bid_amount)) ? parseFloat(response.data.walletDetails.booking.bid_amount) : (parseFloat(creditAmount) || 0);
        initialCredit = (currentWalletBalance > 0) ? (currentWalletBalance + totalProcessedDebits) : (bookingBidAmount > 0 ? bookingBidAmount : totalProcessedDebits);
        runningBalance = initialCredit;

        $.each(response.data.trackings, function(index, tracking) {
          if (serviceId == '4') {
            var payment_status = '';
            var debitAmount = 0;
            var commissionAmount = 0;
            var walletAmount = tracking.service_amount;
            var isReleasedOrPaid = (tracking.payment_status === 'paid' || tracking.payment_status === '1' || (tracking.release_info && tracking.release_info.status === 'released'));

            // Determine payment status and amounts
            if (isReleasedOrPaid) {
              payment_status = 'Paid';
              debitAmount = (tracking.release_info && parseFloat(tracking.release_info.client_debit_amount) > 0)
                ? parseFloat(tracking.release_info.client_debit_amount)
                : (parseFloat(tracking.clnetAmount) || parseFloat(tracking.client_share) || 0);

              var providerAmount = (tracking.release_info && parseFloat(tracking.release_info.sp_credit_amount) > 0)
                ? parseFloat(tracking.release_info.sp_credit_amount)
                : (parseFloat(tracking.netAmount) || parseFloat(tracking.provider_share) || 0);

              commissionAmount = (tracking.release_info && parseFloat(tracking.release_info.platform_fee) > 0)
                ? parseFloat(tracking.release_info.platform_fee)
                : ((debitAmount > providerAmount) ? (debitAmount - providerAmount) : (parseFloat(tracking.platformCharges) || parseFloat(tracking.platform_fee) || 0));

              walletAmount = parseFloat(tracking.service_amount) || 0;
              totalSpAmount += providerAmount;
              totalCommission += commissionAmount;
              runningBalance -= debitAmount;
            } else if (tracking.status == 'Untracked') {
              payment_status = 'Refunded';
              debitAmount = parseFloat(tracking.clnetAmount) || 0;
              commissionAmount = 0;
              totalRefund += debitAmount;
              runningBalance -= debitAmount;
            } else if (tracking.status == 'completed' && (tracking.is_approved == "false" || tracking.is_approved === false || tracking.is_approved == '0' || tracking.is_approved === 0)) {
              payment_status = 'Rejected';
              debitAmount = 0;
              commissionAmount = 0;
            } else if (tracking.status == 'completed') {
              payment_status = 'Processing';
              debitAmount = 0;
              commissionAmount = 0;
            } else if (tracking.status == 'in_progress') {
              payment_status = 'Pending';
              debitAmount = 0;
              commissionAmount = 0;
            } else if (tracking.status == 'rejected') {
              payment_status = 'Refunded';
              debitAmount = parseFloat(tracking.clnetAmount) || 0;
              commissionAmount = 0;
              totalRefund += debitAmount;
              runningBalance -= debitAmount;
            } else {
              payment_status = tracking.payment_status || 'Pending';
              debitAmount = 0;
              commissionAmount = 0;
            }

            var approvalStatus = '';
            if (tracking.release_info && tracking.release_info.status === 'released') {
              approvalStatus = 'Approved';
            } else if ((tracking.status == 'completed' || tracking.status == 'in_progress') && (tracking.is_approved == null || tracking.is_approved == '')) {
              approvalStatus = 'Pending';
            } else if (tracking.is_approved == true || tracking.is_approved == "true" || tracking.is_approved == '1' || tracking.is_approved === 1) {
              approvalStatus = 'Approved';
            } else if (tracking.is_approved == false || tracking.is_approved == "false" || tracking.is_approved == '0' || tracking.is_approved === 0) {
              approvalStatus = 'Rejected';
            } else if (tracking.status == 'rejected') {
              approvalStatus = 'Rejected';
            } else {
              approvalStatus = 'NO WALK';
            }

            var statusClass = getStatusClass(approvalStatus);
            var paymentStatusClass = getPaymentStatusClass(payment_status);

            var startPhotoHtml = renderPhotoThumbnail(tracking.start_photo_url, 'Walk Start Photo', tracking.pet_name, tracking.tracking_date, 'start');
            var endPhotoHtml = renderPhotoThumbnail(tracking.end_photo_url, 'Walk End Photo', tracking.pet_name, tracking.tracking_date, 'end');

            $('#trackingTable tbody').append(`
              <tr>
                <td class="text-center text-dark">${tracking.pet_name || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.pet_breed || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.tracking_date || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.service_time || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.start_time ? tracking.start_time.split(' ')[1] : 'N/A'}</td>
                <td class="text-center text-dark">${tracking.end_time ? tracking.end_time.split(' ')[1] : 'N/A'}</td>
                <td class="text-center">${startPhotoHtml}</td>
                <td class="text-center">${endPhotoHtml}</td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${tracking.status ? tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1) : 'N/A'}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${approvalStatus}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${paymentStatusClass}">
                    ${payment_status}
                  </span>
                </td>
                <td class="text-center fw-bold text-debit">
                  ${debitAmount > 0 ? '-₹' + debitAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-secondary">
                  ${commissionAmount > 0 ? '-₹' + commissionAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-primary">
                  ₹${Math.max(0, runningBalance).toFixed(2)}
                </td>
                <td class="text-center">
                  ${renderPaymentReleaseAction(tracking, serviceId, bookingId)}
                </td>
              </tr>
            `);

          } else if (serviceId == '3') {
            // Training service with Video Proof
            var isReleasedOrPaid = (tracking.payment_status === 'paid' || tracking.payment_status === '1' || (tracking.release_info && tracking.release_info.status === 'released'));
            var isApproved = tracking.status === 'approved' || tracking.is_approved == '1' || tracking.is_approved === 1 || isReleasedOrPaid;
            var isRejected = tracking.status === 'rejected' || tracking.is_approved == '0' || tracking.is_approved === 0;
            var approvalStatus = isApproved ? 'APPROVED' : isRejected ? 'REJECTED' : 'PENDING';
            var statusClass = isApproved ? 'status-approved' :
              isRejected ? 'status-rejected' : 'status-pending';

            var debitAmount = (tracking.release_info && parseFloat(tracking.release_info.client_debit_amount) > 0)
              ? parseFloat(tracking.release_info.client_debit_amount)
              : (parseFloat(tracking.client_share) || parseFloat(tracking.clnetAmount) || parseFloat(tracking.addon_price) || 0);

            var providerAmount = (tracking.release_info && parseFloat(tracking.release_info.sp_credit_amount) > 0)
              ? parseFloat(tracking.release_info.sp_credit_amount)
              : (parseFloat(tracking.provider_share) || parseFloat(tracking.netAmount) || 0);

            var commissionAmount = (tracking.release_info && parseFloat(tracking.release_info.platform_fee) > 0)
              ? parseFloat(tracking.release_info.platform_fee)
              : (parseFloat(tracking.platform_fee) || parseFloat(tracking.platformCharges) || ((debitAmount > providerAmount) ? (debitAmount - providerAmount) : 0));

            if (isReleasedOrPaid) {
              totalSpAmount += providerAmount;
              totalCommission += commissionAmount;
              runningBalance -= debitAmount;
            }

            var approvalStatusClass = isApproved ? 'status-approved' :
              isRejected ? 'status-rejected' : 'status-pending';

            var paymentStatusClass = isReleasedOrPaid ? 'status-approved' :
              tracking.payment_status === 'failed' ? 'status-rejected' : 'status-pending';

            var paymentStatusLabel = isReleasedOrPaid ? 'PAID' :
              tracking.payment_status === 'failed' ? 'FAILED' : 'PENDING';

            // Video proof button or badge
            var videoProofHtml = '';
            if (tracking.has_video && tracking.video_url) {
              videoProofHtml = `
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5 play-video-proof-btn shadow-sm"
                  data-video-url="${tracking.video_url}"
                  data-addon="${tracking.addon || 'Command'}"
                  data-pet="${tracking.pet_name || 'Pet'}"
                  data-date="${tracking.tracking_date || ''}"
                  title="Watch Video Proof">
                  <i class="bi bi-play-circle-fill text-danger fs-6"></i>
                  <span class="small fw-semibold">Video Proof</span>
                </button>
              `;
            } else {
              videoProofHtml = `
                <span class="badge bg-light text-muted border px-2 py-1 tiny">
                  <i class="bi bi-camera-video-off me-1"></i>No Video
                </span>
              `;
            }

            $('#trackingTable tbody').append(`
              <tr>
                <td class="text-center text-dark">${tracking.pet_name || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.pet_breed || 'N/A'}</td>
                <td class="text-center text-dark fw-semibold">${tracking.addon || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.tracking_date || 'N/A'}</td>
                <td class="text-center">${videoProofHtml}</td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${tracking.status ? tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1) : 'N/A'}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${approvalStatusClass}">
                    ${approvalStatus}
                  </span>
                </td>
                <td class="text-center text-dark">${tracking.approved_at || 'N/A'}</td>
                <td class="text-center">
                  <span class="status-badge ${paymentStatusClass}">
                    ${paymentStatusLabel}
                  </span>
                </td>
                <td class="text-center fw-bold text-debit">
                  ${(isReleasedOrPaid && debitAmount > 0) ? '-₹' + debitAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-secondary">
                  ${(isReleasedOrPaid && commissionAmount > 0) ? '-₹' + commissionAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-primary">
                  ₹${Math.max(0, runningBalance).toFixed(2)}
                </td>
                <td class="text-center">
                  ${renderPaymentReleaseAction(tracking, serviceId, bookingId)}
                </td>
              </tr>
            `);

          } else if (serviceId == '6') {
            // Sitting service with Checklists & Proofs
            var payment_status = '';
            var debitAmount = 0;
            var commissionAmount = 0;
            var isReleasedOrPaid = (tracking.payment_status === 'paid' || tracking.payment_status === '1' || (tracking.release_info && tracking.release_info.status === 'released'));

            if (isReleasedOrPaid) {
              payment_status = 'Paid';
              debitAmount = (tracking.release_info && parseFloat(tracking.release_info.client_debit_amount) > 0)
                ? parseFloat(tracking.release_info.client_debit_amount)
                : (parseFloat(tracking.clnetAmount) || parseFloat(tracking.client_share) || 0);

              var providerAmount = (tracking.release_info && parseFloat(tracking.release_info.sp_credit_amount) > 0)
                ? parseFloat(tracking.release_info.sp_credit_amount)
                : (parseFloat(tracking.netAmount) || parseFloat(tracking.provider_share) || 0);

              commissionAmount = (tracking.release_info && parseFloat(tracking.release_info.platform_fee) > 0)
                ? parseFloat(tracking.release_info.platform_fee)
                : ((debitAmount > providerAmount) ? (debitAmount - providerAmount) : (parseFloat(tracking.platformCharges) || parseFloat(tracking.platform_fee) || 0));

              totalSpAmount += providerAmount;
              totalCommission += commissionAmount;
              runningBalance -= debitAmount;
            } else if (tracking.status == 'Untracked') {
              payment_status = 'Refunded';
              debitAmount = parseFloat(tracking.clnetAmount) || 0;
              commissionAmount = 0;
              totalRefund += debitAmount;
              runningBalance -= debitAmount;
            } else if (tracking.status == 'completed' && (tracking.is_approved == "false" || tracking.is_approved === false || tracking.is_approved == '0' || tracking.is_approved === 0)) {
              payment_status = 'Rejected';
              debitAmount = 0;
              commissionAmount = 0;
            } else if (tracking.status == 'completed') {
              payment_status = 'Processing';
              debitAmount = 0;
              commissionAmount = 0;
            } else if (tracking.status == 'in_progress') {
              payment_status = 'Pending';
              debitAmount = 0;
              commissionAmount = 0;
            } else if (tracking.status == 'rejected') {
              payment_status = 'Refunded';
              debitAmount = parseFloat(tracking.clnetAmount) || 0;
              commissionAmount = 0;
              totalRefund += debitAmount;
              runningBalance -= debitAmount;
            } else {
              payment_status = tracking.payment_status || 'Pending';
              debitAmount = 0;
              commissionAmount = 0;
            }

            var approvalStatus = '';
            if (tracking.release_info && tracking.release_info.status === 'released') {
              approvalStatus = 'Approved';
            } else if ((tracking.status == 'completed' || tracking.status == 'in_progress') && (tracking.is_approved == null || tracking.is_approved == '')) {
              approvalStatus = 'Pending';
            } else if (tracking.is_approved == true || tracking.is_approved == "true" || tracking.is_approved == '1' || tracking.is_approved === 1) {
              approvalStatus = 'Approved';
            } else if (tracking.is_approved == false || tracking.is_approved == "false" || tracking.is_approved == '0' || tracking.is_approved === 0) {
              approvalStatus = 'Rejected';
            } else if (tracking.status == 'rejected') {
              approvalStatus = 'Rejected';
            } else {
              approvalStatus = 'N/A';
            }

            var statusClass = getStatusClass(approvalStatus);
            var paymentStatusClass = getPaymentStatusClass(payment_status);

            // Build Checklist & Proofs summary badge and button
            var chk = tracking.checklist || {};
            var imgCount = chk.images_count || 0;
            var vidCount = chk.videos_count || 0;
            var completedTasks = chk.completed_tasks_count || 0;
            var totalTasks = chk.total_tasks_count || 0;
            var hasProofs = (imgCount > 0 || vidCount > 0 || totalTasks > 0 || tracking.start_photo_url || tracking.end_photo_url);

            var checklistHtml = '';
            if (hasProofs) {
              var badgesHtml = '';
              if (imgCount > 0) {
                badgesHtml += `<span class="badge bg-primary-subtle text-primary border me-1 mb-1" title="${imgCount} photos captured"><i class="bi bi-images me-1"></i>${imgCount}</span>`;
              }
              if (vidCount > 0) {
                badgesHtml += `<span class="badge bg-danger-subtle text-danger border me-1 mb-1" title="${vidCount} videos recorded"><i class="bi bi-camera-video me-1"></i>${vidCount}</span>`;
              }
              if (totalTasks > 0) {
                badgesHtml += `<span class="badge bg-success-subtle text-success border me-1 mb-1" title="${completedTasks}/${totalTasks} care tasks completed"><i class="bi bi-check2-circle me-1"></i>${completedTasks}/${totalTasks}</span>`;
              }
              checklistHtml = `
                <div class="d-flex flex-column align-items-center gap-1">
                  <div class="d-flex align-items-center justify-content-center flex-wrap">
                    ${badgesHtml}
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5 tiny fw-semibold view-sitting-checklist-btn shadow-sm"
                    data-track-index="${index}" title="View Checklist & Media Proofs">
                    <i class="bi bi-card-checklist me-1"></i>Checklist Proofs
                  </button>
                </div>
              `;
            } else {
              checklistHtml = `
                <span class="badge bg-light text-muted border tiny">
                  <i class="bi bi-dash-circle me-1"></i>No Checklist
                </span>
              `;
            }

            var startPhotoHtml = renderPhotoThumbnail(tracking.start_photo_url, 'Sitting Start Photo', tracking.pet_name, tracking.tracking_date, 'start');
            var endPhotoHtml = renderPhotoThumbnail(tracking.end_photo_url, 'Sitting End Photo', tracking.pet_name, tracking.tracking_date, 'end');

            $('#trackingTable tbody').append(`
              <tr>
                <td class="text-center text-dark">${tracking.pet_name || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.pet_breed || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.tracking_date || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.service_time || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.start_time ? tracking.start_time.split(' ')[1] : 'N/A'}</td>
                <td class="text-center text-dark">${tracking.end_time ? tracking.end_time.split(' ')[1] : 'N/A'}</td>
                <td class="text-center">${startPhotoHtml}</td>
                <td class="text-center">${endPhotoHtml}</td>
                <td class="text-center">${checklistHtml}</td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${tracking.status ? tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1) : 'N/A'}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${approvalStatus}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${paymentStatusClass}">
                    ${payment_status}
                  </span>
                </td>
                <td class="text-center fw-bold text-debit">
                  ${debitAmount > 0 ? '-₹' + debitAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-secondary">
                  ${commissionAmount > 0 ? '-₹' + commissionAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-primary">
                  ₹${Math.max(0, runningBalance).toFixed(2)}
                </td>
                <td class="text-center">
                  ${renderPaymentReleaseAction(tracking, serviceId, bookingId)}
                </td>
              </tr>
            `);

          } else if (serviceId == '2') {
            // Grooming service
            var isReleasedOrPaid = (tracking.payment_status === '1' || tracking.payment_status === 'paid' || (tracking.release_info && tracking.release_info.status === 'released'));
            var isApproved = tracking.approved_at || tracking.is_approved === '1' || tracking.is_approved === 1 || tracking.status === 'completed' || isReleasedOrPaid;
            var approvalStatus = isApproved ? 'Approved' : 'Pending';
            var statusClass = isApproved ? 'status-approved' : 'status-pending';

            var debitAmount = (tracking.release_info && parseFloat(tracking.release_info.client_debit_amount) > 0)
              ? parseFloat(tracking.release_info.client_debit_amount)
              : (parseFloat(tracking.client_share) || parseFloat(tracking.clnetAmount) || parseFloat(tracking.addon_price) || 0);

            var providerAmount = (tracking.release_info && parseFloat(tracking.release_info.sp_credit_amount) > 0)
              ? parseFloat(tracking.release_info.sp_credit_amount)
              : (parseFloat(tracking.provider_share) || parseFloat(tracking.netAmount) || 0);

            var commissionAmount = (tracking.release_info && parseFloat(tracking.release_info.platform_fee) > 0)
              ? parseFloat(tracking.release_info.platform_fee)
              : (parseFloat(tracking.platform_fee) || parseFloat(tracking.platformCharges) || ((debitAmount > providerAmount) ? (debitAmount - providerAmount) : 0));

            if (isReleasedOrPaid) {
              totalSpAmount += providerAmount;
              totalCommission += commissionAmount;
              runningBalance -= debitAmount;
            }

            var approvalStatusClass = isApproved ? 'status-approved' : 'status-pending';
            var paymentStatusClass = isReleasedOrPaid ? 'status-approved' :
              tracking.payment_status === '0' ? 'status-pending' : 'status-processing';
            var paymentStatusLabel = isReleasedOrPaid ? 'PAID' : (tracking.payment_status === '0' ? 'PENDING' : 'PROCESSING');

            var itemTitle = tracking.addon || tracking.package_name || 'Grooming Package';
            var itemDate = tracking.tracking_date || (tracking.approved_at ? tracking.approved_at.split(' ')[0] : 'N/A');

            $('#trackingTable tbody').append(`
              <tr>
                <td class="text-center text-dark">${escapeHtml(tracking.pet_name || 'N/A')}</td>
                <td class="text-center text-dark">${escapeHtml(tracking.pet_breed || 'N/A')}</td>
                <td class="text-center text-dark">${escapeHtml(itemTitle)}</td>
                <td class="text-center text-dark">${escapeHtml(itemDate)}</td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${tracking.status ? tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1) : 'N/A'}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${approvalStatusClass}">
                    ${isApproved ? 'APPROVED' : 'PENDING'}
                  </span>
                </td>
                <td class="text-center text-dark">${tracking.approved_at || 'N/A'}</td>
                <td class="text-center">
                  <span class="status-badge ${paymentStatusClass}">
                    ${paymentStatusLabel}
                  </span>
                </td>
                <td class="text-center fw-bold text-debit">
                  ${(isReleasedOrPaid && debitAmount > 0) ? '-₹' + debitAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-secondary">
                  ${(isReleasedOrPaid && commissionAmount > 0) ? '-₹' + commissionAmount.toFixed(2) : '₹0.00'}
                </td>
                <td class="text-center fw-bold text-primary">
                  ₹${Math.max(0, runningBalance).toFixed(2)}
                </td>
                <td class="text-center">
                  ${renderPaymentReleaseAction(tracking, serviceId, bookingId)}
                </td>
              </tr>
            `);

          } else if (serviceId == '1') {
            // Boarding service logic
            var approvalStatus = '';
            if ((tracking.status == 'completed' || tracking.status == 'in_progress') && tracking.is_approved == null) {
              approvalStatus = 'Pending';
            } else if (tracking.is_approved == true || tracking.is_approved == "true") {
              approvalStatus = 'Approved';
            } else if (tracking.is_approved == false || tracking.is_approved == "false") {
              approvalStatus = 'Rejected';
            } else {
              approvalStatus = 'N/A';
            }

            var statusClass = getStatusClass(approvalStatus);
            var paymentStatusClass = getPaymentStatusClass(tracking.payment_status);

            $('#trackingTable tbody').append(`
              <tr>
                <td class="text-center text-dark">${tracking.pet_name || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.pet_breed || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.service_time || 'N/A'}</td>
                <td class="text-center text-dark">${tracking.start_time ? tracking.start_time.split(' ')[1] : 'N/A'}</td>
                <td class="text-center text-dark">${tracking.end_time ? tracking.end_time.split(' ')[1] : 'N/A'}</td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${tracking.status ? tracking.status.charAt(0).toUpperCase() + tracking.status.slice(1) : 'N/A'}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${statusClass}">
                    ${approvalStatus}
                  </span>
                </td>
                <td class="text-center">
                  <span class="status-badge ${paymentStatusClass}">
                    ${tracking.payment_status || 'N/A'}
                  </span>
                </td>
                <td class="text-center">
                  ${renderPaymentReleaseAction(tracking, serviceId, bookingId)}
                </td>
              </tr>
            `);
          }
        });

      } else {
        // Show empty state
        $('#emptyState').removeClass('d-none');
        $('#trackingDetailsHeader').html(`
          <tr>
            <th colspan="15" class="py-4 text-center text-muted">No tracking details found</th>
          </tr>
        `);
      }

      // Update summary cards with wallet details
      var service_amount = 0;
      var service_name = 'Service';
      var provider = 'Provider';
      var netSpAmount = 0;

      if (response.data.walletDetails) {
        const walletDetails = response.data.walletDetails;
        const booking = walletDetails.booking;

        if (serviceId == '4') {
          service_amount = parseFloat(booking.walking_amount || 0);
          service_name = booking.service_name || 'Walking service';
          provider = 'Walker';
        } else if (serviceId == '3') {
          service_amount = parseFloat(booking.training_amount || 0);
          service_name = booking.service_name || 'Training service';
          provider = 'Trainer';
          creditAmount = parseFloat(booking.bid_amount || creditAmount);
        } else if (serviceId == '6') {
          service_amount = parseFloat(booking.sitting_amount || 0);
          service_name = booking.service_name || 'Sitting service';
          provider = 'Sitter';
          creditAmount = parseFloat(booking.bid_amount || creditAmount);
        } else if (serviceId == '2') {
          service_amount = parseFloat(booking.grooming_amount || 0);
          service_name = booking.service_name || 'Grooming service';
          provider = 'Groomer';
        } else if (serviceId == '1') {
          service_amount = parseFloat(booking.boarding_amount || 0);
          service_name = booking.service_name || 'Boarding service';
          provider = 'Boarding';
        }
      } else {
        // Fallback defaults if walletDetails is null
        if (serviceId == '4') provider = 'Walker';
        else if (serviceId == '3') provider = 'Trainer';
        else if (serviceId == '6') provider = 'Sitter';
        else if (serviceId == '2') provider = 'Groomer';
        else if (serviceId == '1') provider = 'Boarding';
        service_amount = parseFloat(response.data.service_amount || 0);
      }

      // Final summary updates
      var numCredit = (typeof initialCredit === 'number' && initialCredit > 0) ? initialCredit : (parseFloat(creditAmount) || 0);
      var numBalance = (typeof currentWalletBalance === 'number' && currentWalletBalance > 0) ? currentWalletBalance : (typeof runningBalance === 'number' ? Math.max(0, runningBalance) : (parseFloat(response.data.service_amount) || service_amount || 0));
      var numSp = parseFloat(totalSpAmount) || 0;
      var numComm = parseFloat(totalCommission) || 0;
      var numRefund = parseFloat(totalRefund) || 0;

      $('#creditAmount').text('₹' + Number(numCredit).toFixed(2));
      $('#providerPayment').text('₹' + Number(numSp).toFixed(2));
      $('#platformCommission').text('₹' + Number(numComm).toFixed(2));
      $('#clientRefund').text('₹' + Number(numRefund).toFixed(2));
      $('#balanceAmount').text('₹' + Number(numBalance).toFixed(2));

      // Update payment card title
      $('.card.bg-payment h6').text(provider + ' Payment');
    }

    // Helper function to get status badge class
    function getStatusClass(status) {
      if (!status) return 'status-pending';
      switch (status.toString().toLowerCase()) {
        case 'approved':
          return 'status-approved';
        case 'pending':
          return 'status-pending';
        case 'rejected':
          return 'status-rejected';
        case 'processing':
          return 'status-processing';
        case 'refunded':
          return 'status-refunded';
        default:
          return 'status-pending';
      }
    }

    // Helper function to get payment status class
    function getPaymentStatusClass(status) {
      if (!status) return 'status-pending';
      switch (status.toString().toLowerCase()) {
        case 'paid':
        case 'completed':
          return 'status-approved';
        case 'pending':
        case 'processing':
          return 'status-processing';
        case 'rejected':
        case 'refunded':
          return 'status-rejected';
        default:
          return 'status-pending';
      }
    }

    // Show error message
    function showError(message) {
      const errorAlert = `
        <div class="alert alert-danger alert-dismissible fade show mx-3 mt-3" role="alert">
          <i class="bi bi-exclamation-triangle me-2"></i>
          ${message}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      `;
      $('#trackingTable').before(errorAlert);
    }

    // ── Video Proof Playback Handler ───────────────────────────────────
    $(document).on('click', '.play-video-proof-btn', function(e) {
      e.preventDefault();
      var videoUrl = $(this).data('video-url');
      var addon = $(this).data('addon') || 'Video Proof';
      var pet = $(this).data('pet') || 'Pet';
      var date = $(this).data('date') || '';

      var modalTitle = addon.toLowerCase().includes('proof') ? addon : `Video Proof: ${addon}`;
      $('#videoProofModalLabel').text(modalTitle);
      $('#videoProofSubtitle').text(`Pet: ${pet}${date ? ' • Date: ' + date : ''}`);
      $('#videoDownloadBtn').attr('href', videoUrl);

      var player = document.getElementById('trainingVideoProofPlayer');
      player.src = videoUrl;
      player.load();

      var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('videoProofModal'));
      modal.show();

      player.play().catch(function(err) {
        console.log("Autoplay blocked or video loading:", err);
      });
    });

    // Ensure stacked modals (video or photo on top of sitting checklist modal) have correct backdrop z-index
    $('#videoProofModal, #photoViewerModal').on('show.bs.modal', function() {
      setTimeout(function() {
        $('.modal-backdrop').not(':first').css('z-index', 1075);
      }, 20);
    });

    $('#videoProofModal').on('hidden.bs.modal', function() {
      var player = document.getElementById('trainingVideoProofPlayer');
      if (player) {
        player.pause();
        player.currentTime = 0;
        player.src = '';
      }
    });

    // ── Photo Zoom / Lightbox Handler ───────────────────────────────────
    $(document).on('click', '.view-photo-zoom', function(e) {
      e.preventDefault();
      e.stopPropagation();
      var photoUrl = $(this).data('photo-url');
      var caption = $(this).data('caption') || 'Photo Proof';

      $('#photoViewerImage').attr('src', photoUrl);
      $('#photoViewerCaption').text(caption);
      $('#photoViewerDownload').attr('href', photoUrl);

      var modalEl = document.getElementById('photoViewerModal');
      var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    });

    // Close Photo Viewer when clicking outside the photo (backdrop, dialog, or modal margins)
    $(document).on('click', '#photoViewerModal, #photoViewerModal .modal-dialog, #photoViewerModal .modal-content', function(e) {
      if (!$(e.target).closest('#photoViewerImage, #photoViewerCaption, #photoViewerDownload').length) {
        var modalEl = document.getElementById('photoViewerModal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
          modal.hide();
        }
      }
    });

    // ── Sitting Checklist & Media Modal Handler ─────────────────────────
    $(document).on('click', '.view-sitting-checklist-btn', function(e) {
      e.preventDefault();
      var trackIndex = $(this).data('track-index');
      var track = window.currentTrackings[trackIndex];
      if (!track) return;

      var chk = track.checklist || {};
      var images = chk.images || [];
      var videos = chk.videos || [];
      var routine = chk.routine || {};
      var feeding = chk.feeding || [];
      var meds = chk.medications || [];
      var walks = chk.walks || [];

      $('#sittingChecklistSubtitle').text(`Pet: ${track.pet_name || 'Pet'} (${track.pet_breed || 'N/A'}) • Date: ${track.tracking_date || 'N/A'} • Status: ${track.status || 'N/A'}`);

      var contentHtml = `
        <div class="row g-4">
          <!-- Left Column: Care Routines & Checklist Tasks -->
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary" style="width: 32px; height: 32px;">
                    <i class="bi bi-list-task fs-5"></i>
                  </div>
                  <h6 class="mb-0 fw-bold text-dark fs-6">Care Routine & Schedule Tasks</h6>
                </div>
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-1.5 fw-bold">
                  <i class="bi bi-check2-circle me-1"></i>${chk.completed_tasks_count || 0}/${chk.total_tasks_count || 0} Completed
                </span>
              </div>
              <div class="card-body p-4">
                
                <!-- Feeding Schedule -->
                <div class="mb-4">
                  <h6 class="fw-bold text-dark d-flex align-items-center gap-2 mb-2.5">
                    <span class="badge bg-warning bg-opacity-25 text-dark rounded-circle p-1.5"><i class="bi bi-egg-fried text-warning-emphasis"></i></span>
                    Feeding Schedules
                  </h6>
                  ${feeding.length > 0 ? `
                    <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                      ${feeding.map(f => `
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                          <div>
                            <div class="fw-semibold text-dark">${f.food_name || 'Meal'} <span class="badge bg-light text-muted border ms-1">${f.quantity || 'Portion'}</span></div>
                            <small class="text-muted"><i class="bi bi-clock me-1"></i>Scheduled: ${f.feeding_time || '--'}</small>
                          </div>
                          <div class="d-flex align-items-center gap-2">
                            ${(f.videos && f.videos.length > 0) ? `
                              <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 tiny fw-semibold play-video-proof-btn"
                                data-video-url="${f.videos[0].file_url}"
                                data-addon="Feeding Proof (${f.food_name || 'Meal'})"
                                data-pet="${track.pet_name || 'Pet'}"
                                data-date="${f.scheduled_date || track.tracking_date || ''}">
                                <i class="bi bi-play-circle-fill me-1"></i>Watch Proof
                              </button>
                            ` : ''}
                            ${(f.images && f.images.length > 0) ? `
                              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 tiny fw-semibold view-photo-zoom"
                                data-photo-url="${f.images[0].file_url}"
                                data-caption="Feeding Proof: ${f.food_name || 'Meal'} • ${track.pet_name || 'Pet'}">
                                <i class="bi bi-image me-1"></i>View Photo
                              </button>
                            ` : ''}
                            ${f.is_completed == 1 || f.is_completed == '1' ? `
                              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                <i class="bi bi-check-circle-fill me-1"></i>Completed ${f.completed_at ? 'at ' + f.completed_at.split(' ')[1] : ''}
                              </span>
                            ` : `
                              <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1">
                                <i class="bi bi-clock-history me-1"></i>Pending
                              </span>
                            `}
                          </div>
                        </div>
                      `).join('')}
                    </div>
                  ` : `
                    <p class="text-muted small fst-italic mb-0 bg-light p-2.5 rounded-3 border">No specific feeding schedules recorded for this date.</p>
                  `}
                </div>

                <!-- Medication Schedule -->
                <div class="mb-4">
                  <h6 class="fw-bold text-dark d-flex align-items-center gap-2 mb-2.5">
                    <span class="badge bg-danger bg-opacity-25 text-dark rounded-circle p-1.5"><i class="bi bi-capsule text-danger"></i></span>
                    Medications & Health
                  </h6>
                  ${meds.length > 0 ? `
                    <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                      ${meds.map(m => `
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                          <div>
                            <div class="fw-semibold text-dark">${m.medicine_name || 'Medication'} <span class="badge bg-light text-muted border ms-1">Dosage: ${m.dosage || '--'}</span></div>
                            <small class="text-muted"><i class="bi bi-clock me-1"></i>Time: ${m.medicine_time || '--'} ${m.notes ? '• Note: ' + m.notes : ''}</small>
                          </div>
                          <div class="d-flex align-items-center gap-2">
                            ${(m.videos && m.videos.length > 0) ? `
                              <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 tiny fw-semibold play-video-proof-btn"
                                data-video-url="${m.videos[0].file_url}"
                                data-addon="Medication Proof (${m.medicine_name || 'Medication'})"
                                data-pet="${track.pet_name || 'Pet'}"
                                data-date="${m.scheduled_date || track.tracking_date || ''}">
                                <i class="bi bi-play-circle-fill me-1"></i>Watch Proof
                              </button>
                            ` : ''}
                            ${(m.images && m.images.length > 0) ? `
                              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 tiny fw-semibold view-photo-zoom"
                                data-photo-url="${m.images[0].file_url}"
                                data-caption="Medication Proof: ${m.medicine_name || 'Medication'} • ${track.pet_name || 'Pet'}">
                                <i class="bi bi-image me-1"></i>View Photo
                              </button>
                            ` : ''}
                            ${m.is_completed == 1 || m.is_completed == '1' ? `
                              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                <i class="bi bi-check-circle-fill me-1"></i>Administered ${m.completed_at ? 'at ' + m.completed_at.split(' ')[1] : ''}
                              </span>
                            ` : `
                              <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1">
                                <i class="bi bi-clock-history me-1"></i>Pending
                              </span>
                            `}
                          </div>
                        </div>
                      `).join('')}
                    </div>
                  ` : `
                    <p class="text-muted small fst-italic mb-0 bg-light p-2.5 rounded-3 border">No medications scheduled for this session.</p>
                  `}
                </div>

                <!-- Walk Schedule -->
                <div class="mb-4">
                  <h6 class="fw-bold text-dark d-flex align-items-center gap-2 mb-2.5">
                    <span class="badge bg-info bg-opacity-25 text-dark rounded-circle p-1.5"><i class="bi bi-person-walking text-info"></i></span>
                    Walk Schedules
                  </h6>
                  ${walks.length > 0 ? `
                    <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                      ${walks.map(w => `
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                          <div>
                            <div class="fw-semibold text-dark">Walk Session <span class="badge bg-light text-muted border ms-1">${w.duration_minutes || 30} mins</span></div>
                            <small class="text-muted"><i class="bi bi-clock me-1"></i>Time: ${w.walk_time || '--'} ${w.notes ? '• ' + w.notes : ''}</small>
                          </div>
                          <div class="d-flex align-items-center gap-2">
                            ${(w.videos && w.videos.length > 0) ? `
                              <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 tiny fw-semibold play-video-proof-btn"
                                data-video-url="${w.videos[0].file_url}"
                                data-addon="Walk Session Proof"
                                data-pet="${track.pet_name || 'Pet'}"
                                data-date="${w.scheduled_date || track.tracking_date || ''}">
                                <i class="bi bi-play-circle-fill me-1"></i>Watch Proof
                              </button>
                            ` : ''}
                            ${(w.images && w.images.length > 0) ? `
                              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 tiny fw-semibold view-photo-zoom"
                                data-photo-url="${w.images[0].file_url}"
                                data-caption="Walk Session Proof • ${track.pet_name || 'Pet'}">
                                <i class="bi bi-image me-1"></i>View Photo
                              </button>
                            ` : ''}
                            ${w.is_completed == 1 || w.is_completed == '1' ? `
                              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1">
                                <i class="bi bi-check-circle-fill me-1"></i>Walk Completed
                              </span>
                            ` : `
                              <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1">
                                <i class="bi bi-clock-history me-1"></i>Pending
                              </span>
                            `}
                          </div>
                        </div>
                      `).join('')}
                    </div>
                  ` : `
                    <p class="text-muted small fst-italic mb-0 bg-light p-2.5 rounded-3 border">No specific walks logged.</p>
                  `}
                </div>

                <!-- Care Notes & Instructions -->
                ${routine ? `
                  <div class="p-3 bg-light rounded-3 border">
                    <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-info-circle text-primary me-1"></i>Special Instructions & Contacts</h6>
                    ${routine.special_notes ? `<div class="small text-muted mb-1"><strong>Notes:</strong> ${routine.special_notes}</div>` : ''}
                    ${routine.feeding_instructions ? `<div class="small text-muted mb-1"><strong>Feeding:</strong> ${routine.feeding_instructions}</div>` : ''}
                    ${routine.walk_instructions ? `<div class="small text-muted mb-1"><strong>Walk:</strong> ${routine.walk_instructions}</div>` : ''}
                    ${routine.medicine_instructions ? `<div class="small text-muted mb-1"><strong>Medicine:</strong> ${routine.medicine_instructions}</div>` : ''}
                    ${routine.emergency_contact_name || routine.emergency_contact_number ? `
                      <div class="small text-danger fw-semibold mt-2 pt-2 border-top">
                        <i class="bi bi-telephone-fill me-1"></i>Emergency Contact: ${routine.emergency_contact_name || ''} (${routine.emergency_contact_number || ''})
                      </div>
                    ` : ''}
                  </div>
                ` : ''}

              </div>
            </div>
          </div>

          <!-- Right Column: Photos & Video Proofs -->
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <div class="rounded-3 d-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger" style="width: 32px; height: 32px;">
                    <i class="bi bi-camera-fill fs-5"></i>
                  </div>
                  <h6 class="mb-0 fw-bold text-dark fs-6">Session Photos & Video Proofs</h6>
                </div>
                <span class="badge rounded-pill bg-light text-dark border px-3 py-1.5 fw-bold">
                  ${images.length} Photos • ${videos.length} Videos
                </span>
              </div>
              <div class="card-body p-4">

                <!-- Start & End Session Photos -->
                ${(track.start_photo_url || track.end_photo_url) ? `
                  <div class="mb-4">
                    <h6 class="fw-bold text-dark small text-uppercase tracking-wider mb-2.5">Session Check-in & Check-out Photos</h6>
                    <div class="row g-2">
                      ${track.start_photo_url ? `
                        <div class="col-6">
                          <div class="card border rounded-3 overflow-hidden position-relative group-hover">
                            <img src="${track.start_photo_url}" class="card-img-top object-fit-cover view-photo-zoom" data-photo-url="${track.start_photo_url}" data-caption="Session Check-in Photo" style="height: 140px; cursor: pointer;" alt="Start Photo">
                            <div class="card-footer p-2 text-center bg-white border-top">
                              <span class="badge bg-success-subtle text-success border border-success-subtle tiny fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>Start Photo</span>
                            </div>
                          </div>
                        </div>
                      ` : ''}
                      ${track.end_photo_url ? `
                        <div class="col-6">
                          <div class="card border rounded-3 overflow-hidden position-relative group-hover">
                            <img src="${track.end_photo_url}" class="card-img-top object-fit-cover view-photo-zoom" data-photo-url="${track.end_photo_url}" data-caption="Session Check-out Photo" style="height: 140px; cursor: pointer;" alt="End Photo">
                            <div class="card-footer p-2 text-center bg-white border-top">
                              <span class="badge bg-primary-subtle text-primary border border-primary-subtle tiny fw-semibold"><i class="bi bi-box-arrow-left me-1"></i>End Photo</span>
                            </div>
                          </div>
                        </div>
                      ` : ''}
                    </div>
                  </div>
                ` : ''}

                <!-- Video Proofs -->
                <div class="mb-4">
                  <h6 class="fw-bold text-dark small text-uppercase tracking-wider mb-2.5">
                    <i class="bi bi-camera-video-fill text-danger me-1"></i>Recorded Video Proofs (${videos.length})
                  </h6>
                  ${videos.length > 0 ? `
                    <div class="row g-2">
                      ${videos.map((v, vidIdx) => `
                        <div class="col-sm-6">
                          <div class="card border rounded-3 overflow-hidden bg-black text-center position-relative shadow-sm">
                            <div class="p-3 d-flex flex-column align-items-center justify-content-center" style="min-height: 130px; background: linear-gradient(135deg, #18181b 0%, #27272a 100%);">
                              <button type="button" class="btn btn-danger rounded-circle p-3 shadow play-video-proof-btn mb-2"
                                data-video-url="${v.file_url}"
                                data-addon="${v.title || ('Sitting Video Proof #' + (vidIdx + 1))}"
                                data-pet="${track.pet_name || 'Pet'}"
                                data-date="${v.scheduled_date || track.tracking_date || ''}">
                                <i class="bi bi-play-fill fs-4"></i>
                              </button>
                              <span class="text-white small fw-semibold">${v.title || ('Video Proof #' + (vidIdx + 1))}</span>
                              <span class="text-white-50 tiny">${v.scheduled_date || track.tracking_date || ''}</span>
                            </div>
                            <div class="card-footer p-1.5 bg-dark border-0">
                              <a href="${v.file_url}" target="_blank" download class="btn btn-link text-white-50 p-0 tiny text-decoration-none">
                                <i class="bi bi-download me-1"></i>Direct Link
                              </a>
                            </div>
                          </div>
                        </div>
                      `).join('')}
                    </div>
                  ` : `
                    <p class="text-muted small fst-italic mb-0 bg-light p-2.5 rounded-3 border">No video proofs uploaded for this session.</p>
                  `}
                </div>

                <!-- Photos Gallery Grid -->
                <div>
                  <h6 class="fw-bold text-dark small text-uppercase tracking-wider mb-2.5">
                    <i class="bi bi-images text-primary me-1"></i>Checklist Photos Gallery (${images.length})
                  </h6>
                  ${images.length > 0 ? `
                    <div class="row g-2">
                      ${images.map((img, imgIdx) => `
                        <div class="col-4 col-sm-3">
                          <div class="position-relative rounded-3 overflow-hidden border shadow-sm view-photo-zoom"
                            data-photo-url="${img.file_url}"
                            data-caption="${img.title || ('Checklist Photo #' + (imgIdx + 1))} • ${track.pet_name || ''}"
                            style="cursor: pointer; height: 90px; background: #f4f4f5;">
                            <img src="${img.file_url}" class="w-100 h-100 object-fit-cover" alt="Checklist Photo" loading="lazy">
                            <div class="position-absolute bottom-0 start-0 end-0 bg-dark bg-opacity-60 text-white tiny text-center py-0.5 text-truncate px-1">
                              ${img.title || ('Photo #' + (imgIdx + 1))}
                            </div>
                          </div>
                        </div>
                      `).join('')}
                    </div>
                  ` : `
                    <p class="text-muted small fst-italic mb-0 bg-light p-2.5 rounded-3 border">No checklist photos uploaded for this session.</p>
                  `}
                </div>

              </div>
            </div>
          </div>
        </div>
      `;

      $('#sittingChecklistModalContent').html(contentHtml);
      var modal = new bootstrap.Modal(document.getElementById('sittingChecklistModal'));
      modal.show();
    });

    // ═════════════════════════════════════════════════════════════════════════
    // ── Direct Wallet Payment Release & Client OTP Verification Handlers ──────
    // ═════════════════════════════════════════════════════════════════════════

    var currentReleaseState = null;
    var otpCooldownTimer = null;

    // 1. Open Payment Release Confirmation Modal
    $(document).on('click', '.btn-release-payment', function(e) {
      e.preventDefault();

      var trackingId = $(this).attr('data-tracking-id') || $(this).data('tracking-id') || $(this).data('trackingId');
      var serviceId = $(this).attr('data-service-id') || $(this).data('service-id') || $(this).data('serviceId');
      var bookingId = $(this).attr('data-booking-id') || $(this).data('booking-id') || $(this).data('bookingId');

      if (serviceId != 4 && serviceId != '4') {
        alert('Payment release is currently only enabled for Walking service.');
        return;
      }

      if (!trackingId || trackingId === 'undefined') {
        alert('Invalid tracking session ID. Please refresh the page and try again.');
        return;
      }

      currentReleaseState = {
        tracking_id: trackingId,
        service_id: serviceId,
        booking_id: bookingId,
        has_sufficient_balance: false
      };

      // Reset modal UI
      $('#releaseModalLoading').removeClass('d-none');
      $('#releaseModalContent').addClass('d-none');
      $('#pr_input_otp').val('').removeClass('is-invalid');
      $('#pr_admin_notes').val('');
      $('#pr_otp_status_msg').html('');
      $('#btnConfirmReleasePayment').prop('disabled', true);
      $('#btnSendClientOtp').prop('disabled', false).removeClass('disabled');
      $('#btnSendOtpText').text('Dispatch OTP to Client Mobile');
      if (otpCooldownTimer) {
        clearInterval(otpCooldownTimer);
        otpCooldownTimer = null;
      }

      var modalEl = document.getElementById('paymentReleaseModal');
      var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();

      // Fetch Release Preview & Financial Split
      $.ajax({
        url: '<?= base_url("trackings/get-release-preview") ?>',
        method: 'POST',
        data: {
          service_id: serviceId,
          booking_id: bookingId,
          tracking_id: trackingId
        },
        dataType: 'json',
        success: function(resp) {
          if (!resp.success) {
            $('#releaseModalLoading').addClass('d-none');
            alert(resp.message || 'Unable to evaluate payment release.');
            modal.hide();
            return;
          }

          if (resp.already_released) {
            $('#releaseModalLoading').addClass('d-none');
            alert('Payment for this walk/session has already been released (TXN: ' + (resp.release_record ? resp.release_record.transaction_id : '') + ').');
            modal.hide();
            // Refresh table
            if (typeof getBookingDetails === 'function') getBookingDetails();
            return;
          }

          if (!resp.is_eligible) {
            $('#releaseModalLoading').addClass('d-none');
            alert(resp.message || 'This walk/session is not eligible for payment release.');
            modal.hide();
            return;
          }

          currentReleaseState.has_sufficient_balance = resp.has_sufficient_balance;

          // Populate Modal Fields
          $('#pr_service_name').text(resp.service_name || 'Walking');
          $('#pr_booking_id').text('#' + resp.booking_id);
          $('#pr_booking_status').text(resp.booking_status || 'Cancelled');
          $('#pr_pet_name').text(resp.pet_name || 'Pet');
          $('#pr_session_time').text((resp.tracking_date || '') + ' ' + (resp.service_time || ''));

          // VR Condition Details (VR Diagram)
          if (resp.vr_condition) {
            var vrColor = resp.vr_badge_color || 'primary';
            $('#pr_vr_badge').removeClass().addClass('badge px-2 py-1 rounded-pill bg-' + vrColor).text('Condition ' + resp.vr_condition);
            $('#pr_vr_title').text(resp.vr_title || '');
            $('#pr_vr_description').text(resp.vr_description || '');
            var sourceName = (resp.client_wallet_type === 'service') ? 'Client Service Wallet' : 'Client Withdraw Wallet';
            $('#pr_vr_flow_text').text('From ' + sourceName + ' → SP Wallet');
            $('#pr_vr_action_badge').html('<i class="bi bi-person-badge-fill me-1"></i>' + (resp.vr_action || 'Admin Release'));
            $('#pr_vr_banner').removeClass('d-none');
          } else {
            $('#pr_vr_banner').addClass('d-none');
          }

          $('#pr_client_debit').text('₹' + parseFloat(resp.client_debit || 0).toFixed(2));
          $('#pr_platform_fee').text('₹' + parseFloat(resp.platform_fee || 0).toFixed(2));
          $('#pr_sp_credit').text('₹' + parseFloat(resp.sp_credit || 0).toFixed(2));

          $('#pr_client_name').text(resp.client_name || 'Client');
          $('#pr_client_phone').text('Phone: ' + (resp.client_phone_masked || resp.client_phone || 'N/A'));
          var walletTypeLabel = resp.client_wallet_type === 'withdrawal' ? 'Refund / Withdrawal Wallet' : 'Service Escrow';
          var walletBadgeHtml = resp.client_wallet_type === 'withdrawal' ? 
            '<span class="badge bg-danger-subtle text-danger border border-danger-subtle tiny px-2 py-0.5 rounded-pill"><i class="bi bi-wallet2 me-1"></i>Refund / Withdrawal Wallet</span>' :
            '<span class="badge bg-primary-subtle text-primary border border-primary-subtle tiny px-2 py-0.5 rounded-pill"><i class="bi bi-shield-lock me-1"></i>Service Escrow</span>';

          $('#pr_client_wallet_display').html('₹' + parseFloat(resp.client_available_wallet || 0).toFixed(2) + ' ' + walletBadgeHtml);

          $('#pr_provider_name').text(resp.provider_name || 'Service Provider');
          $('#pr_provider_phone').text('Phone: ' + (resp.provider_phone || 'N/A'));
          $('#pr_sp_wallet_display').text('₹' + parseFloat(resp.sp_withdrawal_bal || 0).toFixed(2));

          // Balance Validation Alert
          if (resp.has_sufficient_balance) {
            var debitSourceMsg = resp.client_wallet_type === 'withdrawal' ?
              'Deduction Source: <strong>Client Refund / Withdrawal Wallet</strong> (Rejected/Cancelled walk refund deduction).' :
              'Deduction Source: <strong>Client Service Escrow Wallet</strong> (Active session escrow deduction).';

            $('#pr_balance_alert').html(`
              <div class="alert alert-success d-flex align-items-center gap-2 mb-0 py-2.5 px-3 small rounded-3 border-0 shadow-sm">
                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <div>
                  <div><strong>Sufficient Client Balance:</strong> Client holds <strong>₹${parseFloat(resp.client_available_wallet || 0).toFixed(2)}</strong>. Direct transfer of <strong>₹${parseFloat(resp.sp_credit || 0).toFixed(2)}</strong> to SP Wallet is authorized upon OTP verification.</div>
                  <div class="mt-1 tiny text-success-emphasis"><i class="bi bi-arrow-right-short me-1"></i>${debitSourceMsg}</div>
                </div>
              </div>
            `);
            $('#pr_otp_section').removeClass('d-none opacity-50');
            $('#btnSendClientOtp').prop('disabled', false);
          } else {
            var deficitSourceMsg = resp.client_wallet_type === 'withdrawal' ?
              'This walk was rejected/cancelled; deduction is restricted to <strong>Client Refund / Withdrawal Wallet only</strong>.' :
              'Client service escrow wallet has insufficient funds.';

            $('#pr_balance_alert').html(`
              <div class="alert alert-danger d-flex align-items-center gap-2 mb-0 py-2.5 px-3 small rounded-3 border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                <div>
                  <div><strong>Insufficient Client Wallet Balance!</strong> Client holds <strong>₹${parseFloat(resp.client_available_wallet || 0).toFixed(2)}</strong> in ${walletTypeLabel}, but <strong>₹${parseFloat(resp.client_debit || 0).toFixed(2)}</strong> is required (Deficit: <strong>₹${parseFloat(resp.balance_deficit || 0).toFixed(2)}</strong>).</div>
                  <div class="mt-1 tiny text-danger-emphasis"><i class="bi bi-info-circle me-1"></i>${deficitSourceMsg} Payment release cannot proceed until client wallet is funded.</div>
                </div>
              </div>
            `);
            $('#pr_otp_section').addClass('d-none');
            $('#btnSendClientOtp').prop('disabled', true);
          }

          $('#releaseModalLoading').addClass('d-none');
          $('#releaseModalContent').removeClass('d-none');
        },
        error: function(xhr) {
          $('#releaseModalLoading').addClass('d-none');
          alert('Network or server error while checking release preview.');
          modal.hide();
        }
      });
    });

    // 2. Dispatch OTP to Client
    $('#btnSendClientOtp').on('click', function(e) {
      e.preventDefault();
      if (!currentReleaseState) return;

      var $btn = $(this);
      $btn.prop('disabled', true);
      $('#btnSendOtpText').html('<span class="spinner-border spinner-border-sm me-1"></span>Dispatching...');
      $('#pr_otp_status_msg').html('');

      $.ajax({
        url: '<?= base_url("trackings/send-client-otp") ?>',
        method: 'POST',
        data: {
          service_id: currentReleaseState.service_id,
          booking_id: currentReleaseState.booking_id,
          tracking_id: currentReleaseState.tracking_id
        },
        dataType: 'json',
        success: function(resp) {
          if (!resp.success) {
            $btn.prop('disabled', false);
            $('#btnSendOtpText').text('Dispatch OTP to Client Mobile');
            $('#pr_otp_status_msg').html('<span class="text-danger small"><i class="bi bi-exclamation-circle me-1"></i>' + (resp.message || 'Failed to send OTP') + '</span>');
            return;
          }

          var testOtpNotice = resp.debug_otp ? (' <span class="badge bg-warning text-dark border ms-1">Test OTP: ' + resp.debug_otp + '</span>') : '';
          // $('#pr_otp_status_msg').html('<span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>' + resp.message + testOtpNotice + '</span>');
          $('#pr_input_otp').focus();

          // 60-Second Cooldown Timer
          var countdown = 60;
          $btn.prop('disabled', true);
          $('#btnSendOtpText').text('Resend OTP in ' + countdown + 's');

          otpCooldownTimer = setInterval(function() {
            countdown--;
            if (countdown <= 0) {
              clearInterval(otpCooldownTimer);
              otpCooldownTimer = null;
              $btn.prop('disabled', false);
              $('#btnSendOtpText').text('Resend Client OTP');
            } else {
              $('#btnSendOtpText').text('Resend OTP in ' + countdown + 's');
            }
          }, 1000);
        },
        error: function() {
          $btn.prop('disabled', false);
          $('#btnSendOtpText').text('Dispatch OTP to Client Mobile');
          $('#pr_otp_status_msg').html('<span class="text-danger small">Network error while dispatching OTP.</span>');
        }
      });
    });

    // 3. OTP Input Validation
    $('#pr_input_otp').on('input keyup', function() {
      var val = $(this).val().replace(/[^0-9]/g, '');
      $(this).val(val);

      if (val.length === 4 && currentReleaseState && currentReleaseState.has_sufficient_balance) {
        $('#btnConfirmReleasePayment').prop('disabled', false);
      } else {
        $('#btnConfirmReleasePayment').prop('disabled', true);
      }
    });

    // 4. Verify OTP & Execute Direct Wallet Transfer
    $('#btnConfirmReleasePayment').on('click', function(e) {
      e.preventDefault();
      if (!currentReleaseState) return;

      var otpVal = $('#pr_input_otp').val().trim();
      if (otpVal.length !== 4) {
        $('#pr_input_otp').addClass('is-invalid').focus();
        return;
      }

      var $btn = $(this);
      $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Verifying & Transferring Funds...');

      $.ajax({
        url: '<?= base_url("trackings/verify-and-release-payment") ?>',
        method: 'POST',
        data: {
          service_id: currentReleaseState.service_id,
          booking_id: currentReleaseState.booking_id,
          tracking_id: currentReleaseState.tracking_id,
          otp: otpVal,
          notes: $('#pr_admin_notes').val().trim()
        },
        dataType: 'json',
        success: function(resp) {
          if (!resp.success) {
            $btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>Verify OTP & Transfer Payment');
            $('#pr_input_otp').addClass('is-invalid');
            $('#pr_otp_status_msg').html('<span class="text-danger small fw-bold"><i class="bi bi-x-circle-fill me-1"></i>' + (resp.message || 'Verification failed') + '</span>');
            return;
          }

          // Success: Close confirmation modal and show receipt alert
          var modalEl = document.getElementById('paymentReleaseModal');
          var modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();

          // Refresh the trackings ledger view
          var bookingIdVal = $('#booking_id').val();
          var serviceIdVal = $('#service_id').val();
          var providerIdVal = $('#provider_id').val();

          $.ajax({
            url: '<?= base_url('getBookingDetails') ?>',
            method: 'POST',
            data: {
              booking_id: bookingIdVal,
              service_id: serviceIdVal,
              provider_id: providerIdVal
            },
            dataType: 'json',
            success: function(refreshResp) {
              if (refreshResp.status && refreshResp.data) {
                // Re-populate using existing callback
                location.reload(); // Cleanest reload to re-calculate all totals and wallet cards
              }
            },
            error: function() {
              location.reload();
            }
          });

          alert('SUCCESS: Direct Wallet Payment Released!\n\nTransaction ID: ' + resp.transaction_id + '\nCredited to SP: ₹' + parseFloat(resp.sp_credit_amount).toFixed(2) + '\nDebited from Client: ₹' + parseFloat(resp.client_debit_amount).toFixed(2));
        },
        error: function(xhr) {
          $btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i>Verify OTP & Transfer Payment');
          alert('Error executing payment release. Please try again.');
        }
      });
    });

    // 5. View Released Transaction Audit Receipt
    $(document).on('click', '.btn-view-audit', function(e) {
      e.preventDefault();

      var trackingId = $(this).attr('data-tracking-id') || $(this).data('tracking-id') || $(this).data('trackingId');
      var serviceId = $(this).attr('data-service-id') || $(this).data('service-id') || $(this).data('serviceId');

      if (!trackingId || trackingId === 'undefined') {
        alert('Invalid tracking session ID. Please refresh the page and try again.');
        return;
      }

      $('#paymentReleaseAuditContent').html(`
        <div class="text-center py-4">
          <div class="spinner-border text-primary" role="status"></div>
          <div class="text-muted small mt-2">Loading audit record...</div>
        </div>
      `);

      var auditModalEl = document.getElementById('paymentReleaseAuditModal');
      var auditModal = bootstrap.Modal.getOrCreateInstance(auditModalEl);
      auditModal.show();

      $.ajax({
        url: '<?= base_url("trackings/get-release-audit") ?>',
        method: 'GET',
        data: {
          service_id: serviceId,
          tracking_id: trackingId
        },
        dataType: 'json',
        success: function(resp) {
          if (!resp.success || !resp.data) {
            $('#paymentReleaseAuditContent').html(`
              <div class="alert alert-warning mb-0 small">
                No recorded payment release audit record found for tracking #${trackingId}.
              </div>
            `);
            return;
          }

          var r = resp.data;
          var statusBadge = r.status === 'released' ?
            '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Released</span>' :
            '<span class="badge bg-warning-subtle text-warning border px-2.5 py-1 rounded-pill fw-bold">' + r.status + '</span>';

          $('#paymentReleaseAuditContent').html(`
            <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
              <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                  <span class="text-muted small">Status: ${statusBadge}</span>
                  <span class="text-muted tiny">${r.created_at || ''}</span>
                </div>
                <div class="mb-2">
                  <span class="text-muted tiny text-uppercase d-block fw-bold">Transaction Reference</span>
                  <strong class="font-monospace text-primary fs-6">${r.transaction_id}</strong>
                </div>
                <div class="row g-2 small border-top pt-2">
                  <div class="col-6">
                    <span class="text-muted d-block tiny">Service:</span>
                    <strong>${r.service_name || 'Walking'}</strong>
                  </div>
                  <div class="col-6">
                    <span class="text-muted d-block tiny">Booking ID:</span>
                    <strong class="font-monospace">#${r.booking_id}</strong>
                  </div>
                  <div class="col-6">
                    <span class="text-muted d-block tiny">Session Date:</span>
                    <strong>${r.session_date || 'N/A'} ${r.service_time || ''}</strong>
                  </div>
                  <div class="col-6">
                    <span class="text-muted d-block tiny">Client Mobile:</span>
                    <strong class="font-monospace">${r.client_phone ? r.client_phone.substring(0, 3) + '****' + r.client_phone.substring(7) : 'N/A'}</strong>
                  </div>
                </div>
              </div>
            </div>

            <!-- Financial Split Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-3 bg-white">
              <div class="card-body p-3">
                <h6 class="fw-bold small text-dark mb-2.5 border-bottom pb-1.5">Direct Wallet Transfer Details</h6>
                <div class="d-flex justify-content-between align-items-center mb-1.5 small">
                  <span class="text-muted">Client Wallet Debit:</span>
                  <strong class="text-danger">-₹${parseFloat(r.client_debit_amount || 0).toFixed(2)}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1.5 small">
                  <span class="text-muted">Platform Fee:</span>
                  <strong class="text-warning">₹${parseFloat(r.platform_fee || 0).toFixed(2)}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-1.5 border-top small">
                  <span class="fw-bold text-dark">SP Wallet Credited:</span>
                  <strong class="text-success fs-6">+₹${parseFloat(r.sp_credit_amount || 0).toFixed(2)}</strong>
                </div>
              </div>
            </div>

            <!-- Audit Trail & Admin Details -->
            <div class="card border-0 shadow-sm rounded-3 bg-white">
              <div class="card-body p-3 small">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="text-muted">Client OTP Verified:</span>
                  <span class="badge bg-light text-dark border"><i class="bi bi-shield-check text-success me-1"></i>${r.otp_verified_at || 'Verified'}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="text-muted">Authorized Admin:</span>
                  <strong class="text-dark">${r.admin_name || 'Admin'} (${r.admin_email || ''})</strong>
                </div>
                ${r.notes ? `
                  <div class="mt-2 pt-2 border-top">
                    <span class="text-muted tiny d-block">Admin Remarks:</span>
                    <span class="fst-italic text-dark">${r.notes}</span>
                  </div>
                ` : ''}
              </div>
            </div>
          `);
        },
        error: function() {
          $('#paymentReleaseAuditContent').html(`
            <div class="alert alert-danger mb-0 small">
              Failed to load audit receipt. Please try again.
            </div>
          `);
        }
      });
    });
  });
</script>

<?php echo $this->endSection() ?>