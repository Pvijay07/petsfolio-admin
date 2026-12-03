<?= $this->extend('admin/includes/header'); ?>
<!--start content-->
<?= $this->section('content'); ?>

<main class="main-content">
    <div class="position-relative iq-banner">
        <!--Nav Start-->
        <?= $this->include('admin/nav_bar') ?>
    </div>
    <div class="conatiner-fluid content-inner mt-n5 py-0">
        <div class="row">
            <div class="col-sm-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-white py-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($clientUser)) : ?>
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px; font-size: 1.1rem;">
                                    <?= esc(strtoupper(substr(trim($clientUser->name ?? 'CL'), 0, 2))) ?>
                                </div>
                                <div>
                                    <h4 class="card-title mb-0 fw-bold text-dark">
                                        <?= esc($clientUser->name ?? 'Client') ?>'s Bookings
                                        <span class="badge bg-primary bg-opacity-10 text-primary ms-2 fs-6 fw-semibold">User #<?= (int)$clientUser->id ?></span>
                                    </h4>
                                    <div class="small text-muted d-flex flex-wrap align-items-center gap-2 mt-1">
                                        <?php if (!empty($clientUser->phone)) : ?>
                                            <span><i class="fas fa-phone-alt me-1 text-primary"></i><?= esc($clientUser->phone) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($clientUser->email)) : ?>
                                            <span>&bull;</span>
                                            <span><i class="fas fa-envelope me-1 text-secondary"></i><?= esc($clientUser->email) ?></span>
                                        <?php endif; ?>
                                        <span>&bull;</span>
                                        <span><i class="fas fa-receipt me-1 text-success"></i><?= count($bookings) ?> total booking(s)</span>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div>
                                    <h4 class="card-title mb-0 fw-bold text-dark">All Bookings Overview</h4>
                                    <span class="small text-muted">Complete master log of platform bookings</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <?php if (!empty($clientUser)) : ?>
                                <a href="<?= base_url('repeated-clients') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Repeated Clients
                                </a>
                                <a href="<?= base_url('bookings') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                    View All Bookings
                                </a>
                            <?php endif; ?>

                            <div class="d-flex align-items-center gap-2">
                                <label for="statusFilter" class="form-label mb-0 small fw-bold text-muted text-nowrap">Filter Status:</label>
                                <select id="statusFilter" class="form-select form-select-sm" style="width: 150px; border-radius: 8px;">
                                    <option value="">All Statuses</option>
                                    <option value="New">New</option>
                                    <option value="Confirmed">Confirmed</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                    <option value="Halted">Halted</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-3">
                        <div class="table-responsive">
                            <table id="clientBookingsTable" class="table table-hover align-middle mb-0" style="width: 100%;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Id</th>
                                        <th style="width: 50px;">S.No</th>
                                        <th>Client Name</th>
                                        <th>Pet Name</th>
                                        <th>Pet Detail</th>
                                        <th>Service</th>
                                        <th>Package</th>
                                        <th>Price</th>
                                        <th>Booking Dates</th>
                                        <th>Booking Time</th>
                                        <th>Status</th>
                                        <th>Created At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    foreach ($bookings as $booking) :
                                        $startDateRaw = $booking->service_start_date ?? '';
                                        $endDateRaw   = $booking->service_end_date ?? '';
                                        $dateDisplay  = '--';
                                        if (!empty($startDateRaw) && strtotime($startDateRaw)) {
                                            $dateDisplay = date('d M Y', strtotime($startDateRaw));
                                            if (!empty($endDateRaw) && strtotime($endDateRaw) && $endDateRaw !== $startDateRaw) {
                                                $dateDisplay .= ' - ' . date('d M Y', strtotime($endDateRaw));
                                            }
                                        }

                                        $serviceName = strtolower(trim($booking->service_name ?? 'walking'));
                                        $serviceBadgeClass = 'bg-secondary';
                                        if (strpos($serviceName, 'walk') !== false) {
                                            $serviceBadgeClass = 'bg-primary text-white';
                                        } elseif (strpos($serviceName, 'groom') !== false) {
                                            $serviceBadgeClass = 'bg-info text-white';
                                        } elseif (strpos($serviceName, 'train') !== false) {
                                            $serviceBadgeClass = 'bg-warning text-dark';
                                        } elseif (strpos($serviceName, 'sit') !== false || strpos($serviceName, 'board') !== false) {
                                            $serviceBadgeClass = 'bg-success text-white';
                                        }

                                        $statusClass = 'bg-secondary text-white';
                                        $statusLower = strtolower(trim($booking->status ?? ''));
                                        if ($statusLower === 'completed') {
                                            $statusClass = 'bg-success bg-opacity-10 text-success border border-success';
                                        } elseif ($statusLower === 'confirmed' || $statusLower === 'in progress') {
                                            $statusClass = 'bg-primary bg-opacity-10 text-primary border border-primary';
                                        } elseif ($statusLower === 'cancelled') {
                                            $statusClass = 'bg-danger bg-opacity-10 text-danger border border-danger';
                                        } elseif ($statusLower === 'new') {
                                            $statusClass = 'bg-warning bg-opacity-10 text-warning border border-warning';
                                        } elseif ($statusLower === 'halted') {
                                            $statusClass = 'bg-dark bg-opacity-10 text-dark border border-dark';
                                        }
                                    ?>
                                        <tr>
                                            <td><?= (int)$booking->id ?></td>
                                            <td class="text-muted small fw-semibold"><?= $i++ ?></td>
                                            <td class="fw-semibold text-dark"><?= esc($booking->user_name ?? 'Client') ?></td>
                                            <td>
                                                <div class="fw-semibold text-dark">
                                                    <i class="fas fa-paw text-primary me-1"></i><?= esc($booking->pet_name ?? '--') ?>
                                                </div>
                                            </td>
                                            <td class="small text-muted">
                                                <?= esc(!empty($booking->breed) ? ($booking->type ? $booking->type . ' (' . $booking->breed . ')' : $booking->breed) : ($booking->type ?? '--')) ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $serviceBadgeClass ?> rounded-pill px-2 py-1 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                                    <?= esc($booking->service_name ?? 'Walking') ?>
                                                </span>
                                            </td>
                                            <td class="small fw-semibold text-dark"><?= esc($booking->package_name ?? '--') ?></td>
                                            <td class="fw-bold text-dark">
                                                ₹<?= number_format((float)($booking->total_price ?? 0), 2) ?>
                                            </td>
                                            <td class="small text-muted"><?= esc($dateDisplay) ?></td>
                                            <td class="small text-muted"><?= esc($booking->preferable_time ?? '--') ?></td>
                                            <td>
                                                <span class="badge <?= $statusClass ?> rounded-pill px-2 py-1 small fw-semibold">
                                                    <?= esc($booking->status ?? 'Pending') ?>
                                                </span>
                                            </td>
                                            <td class="small text-muted">
                                                <?= !empty($booking->created_at) && strtotime($booking->created_at) ? date('d M Y, h:i A', strtotime($booking->created_at)) : '--' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?= $this->include('admin/footer') ?>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<script>
    $(document).ready(function() {
        if ($.fn.DataTable.isDataTable('#clientBookingsTable')) {
            $('#clientBookingsTable').DataTable().destroy();
        }

        var table = $('#clientBookingsTable').DataTable({
            destroy: true,
            order: [
                [0, 'desc']
            ],
            columnDefs: [{
                targets: 0,
                visible: false
            }],
            paging: true,
            searching: true,
            ordering: true,
            lengthMenu: [10, 25, 50, 100],
            pageLength: 25,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search bookings..."
            }
        });

        $('#statusFilter').on('change', function() {
            table.column(10).search(this.value).draw();
        });
    });
</script>
<?= $this->endSection() ?>