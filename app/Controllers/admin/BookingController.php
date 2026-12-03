<?php

namespace App\Controllers\admin;

use App\Controllers\BaseController;
use App\Libraries\PushNotify;
use App\Models\Booking;
use App\Models\Provider;
use App\Services\TrackingPaymentReleaseService;
use DateInterval;
use DatePeriod;
use DateTime;
use DateTimeZone;

class BookingController extends BaseController
{
    protected $bookingModel;
    protected $model;
    protected $premiumModel;

    protected $walletModel;
    protected $quotationModel;
    protected $db;
    protected TrackingPaymentReleaseService $releaseService;
    public function __construct()
    {
        $this->bookingModel = new Booking();
        $this->premiumModel = new \App\Models\PremiumRequestModel();

        $this->model = new Provider();
        $this->walletModel = new \App\Models\Wallet();
        $this->quotationModel = new \App\Models\Quotation();
        $this->db = \Config\Database::connect();
        $this->releaseService = new TrackingPaymentReleaseService();
        helper('Common_helper');
    }

    public function index()
    {
        $data['title'] = 'Walking Bookings';
        $data['page'] = 'booking';
        $data['bookings'] = $this->bookingModel->getWalkingBookings('Confirmed', 'Accepted');
        return $this->loadView('admin/bookings/walkingbookings', $data);
    }

    public function premiumRequests()
    {
        $data['title'] = 'Premium Service Requests';
        $data['page'] = 'premium_requests';
        $requests = $this->premiumModel->getRequests();

        foreach ($requests as $request) {
            $addressParts = array_filter([
                $request->houseno_floor ?? '',
                $request->building_blockno ?? '',
                $request->landmark_areaname ?? $request->area ?? '',
                $request->address ?? '',
            ]);
            $request->formatted_address = trim(implode(", ", $addressParts));

            $today = date('Y-m-d');
            $startDate = new DateTime($today);
            if (!empty($request->service_start_date)) {
                $endDate = new DateTime($request->service_start_date);
                $interval = $startDate->diff($endDate);
                $totalDays = $interval->days;
                if (property_exists($request, 'service_days') && $request->service_days == 'weekdays') {
                    $period = new DatePeriod($startDate, new DateInterval('P1D'), $endDate);
                    $totalDays = 0;
                    foreach ($period as $date) {
                        if ($date->format('w') != 0) {
                            $totalDays++;
                        }
                    }
                }
                $request->total_days = $totalDays;
            } else {
                $request->total_days = 0;
            }
        }

        $data['requests'] = $requests;
        $data['normalCount'] = count($this->getBookingRequests());
        $data['premiumCount'] = count($requests);

        return $this->loadView('admin/bookings/premium_requests', $data);
    }

    public function getQuotations($bookingId)
    {
        $db = \Config\Database::connect();
        $quotations = $db->table('quotations')
            ->select('quotations.*, service_providers.name as provider_name, service_providers.phone as provider_phone')
            ->join('service_providers', 'service_providers.id = quotations.provider_id')
            ->where('booking_id', $bookingId)
            ->get()
            ->getResult();

        return $this->response->setJSON(['status' => true, 'quotations' => $quotations]);
    }
    public function assignPremiumProvider()
    {
        $rules = [
            'request_id'  => 'required|numeric',
            'provider_id' => 'required|numeric',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'status' => false,
                'errors' => $this->validator->getErrors(),
            ]);
        }

        $requestId  = (int) $this->request->getPost('request_id');
        $providerId = (int) $this->request->getPost('provider_id');
        $notes      = $this->request->getPost('admin_notes');
        $now        = date('Y-m-d H:i:s');

        $db = \Config\Database::connect();

        $request = $db->table('premium_requests')->where('id', $requestId)->get()->getRow();
        if (!$request) {
            return $this->response->setJSON(['status' => false, 'message' => 'Request not found.']);
        }

        if ($request->status === 'Assigned') {
            return $this->response->setJSON(['status' => false, 'message' => 'Request is already assigned.']);
        }

        // 1. Resolve service metadata before starting the transaction
        $bookingId = $request->booking_id;
        $service   = $this->resolveServiceConfig($bookingId);

        if (!$service) {
            return $this->response->setJSON(['status' => false, 'message' => 'Invalid booking type.']);
        }

        $booking = $db->table($service['table'])->where('id', $bookingId)->get()->getRow();
        if (!$booking) {
            return $this->response->setJSON(['status' => false, 'message' => 'Booking record not found.']);
        }

        $price = (float) ($booking->{$service['price_col']} ?? $booking->total_price ?? 0);

        // 2. Calculate financials safely
        $platformPct         = (float) (getenv('PLATFORM_PERCENTAGE') ?: 0);
        $gstPct              = (float) (getenv('GST_PERCENTAGE') ?: 0);
        $providerPlatformPct = (float) (getenv('PROVIDER_PLATFORM_PERCENTAGE') ?: 15);

        $baseAmount        = round($price, 2);
        $clientPlatformFee = round($baseAmount * ($platformPct / 100), 2);
        $subtotal          = round($baseAmount + $clientPlatformFee, 2);
        $gstAmount         = round($subtotal * ($gstPct / 100), 2);
        $grossTotal        = round($subtotal + $gstAmount, 2);
        $receivableAmount  = round($baseAmount - ($baseAmount * ($providerPlatformPct / 100)), 2);

        $db->transStart();

        // 3. Update premium request
        $db->table('premium_requests')->where('id', $requestId)->update([
            'assigned_provider_id' => $providerId,
            'admin_notes'          => $notes,
            'status'               => 'Assigned',
            'assigned_at'          => $now,
        ]);

        // 4. Cancel competing quotations
        $db->table('quotations')
            ->where('booking_id', $bookingId)
            ->where('provider_id !=', $providerId)
            ->update(['status' => 'Cancelled', 'updated_at' => $now]);

        // 5. Confirm booking
        $db->table($service['table'])->where('id', $bookingId)->update([
            'status'               => 'Confirmed',
            $service['price_col']  => $baseAmount,
        ]);

        // 6. Upsert accepted quotation
        $existingQuotation = $db->table('quotations')
            ->select('id')
            ->where('booking_id', $bookingId)
            ->where('provider_id', $providerId)
            ->get()
            ->getRow();

        $quotationData = [
            'bid_amount'        => $grossTotal,
            'total_amount'      => $grossTotal,
            'receivable_amount' => $receivableAmount,
            'status'            => 'Accepted',
        ];

        if ($existingQuotation) {
            $quotationData['updated_at'] = $now;
            $db->table('quotations')->where('id', $existingQuotation->id)->update($quotationData);
        } else {
            $db->table('quotations')->insert(array_merge($quotationData, [
                'booking_id'  => $bookingId,
                'provider_id' => $providerId,
                'user_id'     => $request->user_id,
                'service_id'  => $service['id'],
                'created_at'  => $now,
            ]));
        }

        // 7. Credit provider wallet per pet
        $pets     = $db->table('booking_pets')->select('pet_id')->where('booking_id', $bookingId)->get()->getResult();
        $petCount = count($pets);

        if ($petCount > 0) {
            $txnId            = 'TXN_' . strtoupper(bin2hex(random_bytes(8)));
            $basePerPet       = round($receivableAmount / $petCount, 2);
            $remainder        = round($receivableAmount - ($basePerPet * $petCount), 2);
            $serviceType      = $service['type'];
            $description      = ucfirst($serviceType) . ' premium service';

            // Fetch balances once outside the loop
            $spBalanceAfter = (float) ($this->walletModel->getProviderServiceWalletSum($providerId)['service_amount'] ?? 0);
            $spEarnAmount   = $this->walletModel->getProviderWithdrawalWalletSum($providerId);

            foreach ($pets as $index => $pet) {
                // Apply any rounding remainder to the last pet so total matches $receivableAmount exactly
                $amountForPet = ($index === $petCount - 1) ? round($basePerPet + $remainder, 2) : $basePerPet;

                $this->walletModel->updateWalletAmount([
                    'provider_id'             => $providerId,
                    'pet_id'                  => $pet->pet_id,
                    $serviceType . '_amount'  => $amountForPet,
                ], $serviceType, 'sp_service_wallet');

                $spBalanceAfter = round($spBalanceAfter + $amountForPet, 2);
                $idemKey        = "{$serviceType}_premium_payout_{$bookingId}_{$providerId}_{$pet->pet_id}";

                $this->walletModel->logTransaction(
                    $providerId,
                    $service['id'],
                    $bookingId,
                    'credit',
                    $amountForPet,
                    $spBalanceAfter,
                    $spEarnAmount,
                    'booking_amount',
                    $description,
                    'sp_wallet_histories',
                    $idemKey,
                    $txnId
                );
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['status' => false, 'message' => 'Failed to assign provider.']);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Premium provider assigned and price set successfully.',
        ]);
    }

    /**
     * Maps a booking ID prefix to its service table, ID, type, and price column.
     */
    private function resolveServiceConfig(string $bookingId): ?array
    {
        $map = [
            'WLK' => ['table' => 'walking_service_bookings',  'id' => 4, 'type' => 'walking',  'price_col' => 'total_price'],
            'GRM' => ['table' => 'grooming_service_bookings', 'id' => 2, 'type' => 'grooming', 'price_col' => 'total_price'],
            'TRN' => ['table' => 'training_service_bookings', 'id' => 3, 'type' => 'training', 'price_col' => 'total_price'],
            'BOA' => ['table' => 'boarding_service_bookings', 'id' => 1, 'type' => 'boarding', 'price_col' => 'bid_amount'],
            'STT' => ['table' => 'sitting_service_bookings',  'id' => 6, 'type' => 'sitting',  'price_col' => 'bid_amount'],
        ];

        foreach ($map as $prefix => $config) {
            if (str_contains($bookingId, $prefix)) {
                return $config;
            }
        }

        return null;
    }

    public function boarding()
    {
        $data['title'] = 'Booking';
        $data['page'] = 'boarding';
        // $data['bookings'] = $this->bookingModel->getBoardingBookings();
        $data['bookings'] = [];
        return $this->loadView('admin/bookings/boardingbookings', $data);
    }
    public function grooming()
    {
        $data['title'] = 'Booking';
        $data['page'] = 'grooming';
        // $data['bookings'] = $this->bookingModel->getGroomingBookings();
        $data['bookings'] = [];

        return $this->loadView('admin/bookings/groomingbookings', $data);
    }
    public function training()
    {
        $data['title'] = 'Booking';
        $data['page'] = 'training';
        // $data['bookings'] = $this->bookingModel->getTrainingBookings();
        $data['bookings'] = [];

        return $this->loadView('admin/bookings/trainingbookings', $data);
    }
    public function allBookings()
    {
        $userId = $this->request->getGet('user_id');
        $data['user_id'] = $userId;
        $data['clientUser'] = null;

        if (!empty($userId)) {
            $data['clientUser'] = $this->db->table('users')->where('id', (int)$userId)->get()->getRow();
            $clientName = $data['clientUser']->name ?? ('Client #' . $userId);
            $data['title'] = 'Bookings - ' . $clientName;
            $data['bookings'] = $this->bookingModel->getAllBookingsForUser((int)$userId);
        } else {
            $data['title'] = 'Bookings';
            $data['bookings'] = $this->bookingModel->getWalkingBooking();
        }

        return $this->loadView('admin/bookings/client-bookings', $data);
    }
    public function walkingRequest()
    {
        $data['title'] = 'Walking Request';
        $data['page'] = 'walkingrequest';

        $data['bookings'] = $this->bookingModel->getWalkingBookings('New');
        return $this->loadView('admin/bookings/walkingrequest', $data);
    }
    public function walkingQuotes($booking_id)
    {
        $data['title'] = '';
        $data['page'] = 'walkingquotes';
        $data['booking_id'] = $booking_id;
        $data['quotations'] = $this->bookingModel->getWalkingQuotes($booking_id);

        // Fetch chat counts for each quotation strictly scoped to this booking
        $chatCounts = [];
        if (!empty($data['quotations'])) {
            $conversations = $this->db->table('booking_conversations')
                ->where('booking_id', $booking_id)
                ->get()
                ->getResult();

            if (!empty($conversations)) {
                $convIds = array_column($conversations, 'id');
                if (!empty($convIds)) {
                    $msgCounts = $this->db->table('booking_messages')
                        ->select('conversation_id, COUNT(id) as msg_count')
                        ->whereIn('conversation_id', $convIds)
                        ->groupBy('conversation_id')
                        ->get()
                        ->getResult();

                    $msgCountMap = [];
                    foreach ($msgCounts as $mc) {
                        $msgCountMap[$mc->conversation_id] = (int)$mc->msg_count;
                    }

                    foreach ($conversations as $conv) {
                        $cId = (int)$conv->service_provider_id;
                        $chatCounts[$cId] = ($chatCounts[$cId] ?? 0) + ($msgCountMap[$conv->id] ?? 0);
                    }
                }
            }
        }

        foreach ($data['quotations'] as &$quotation) {

            $distance = distanceCalculator(
                $quotation->booking_latitude,
                $quotation->booking_longitude,
                $quotation->service_latitude,
                $quotation->service_longitude
            );

            $quotation->distance = isset($distance) ? $distance : null;
            $quotation->chat_count = (int)($chatCounts[(int)$quotation->provider_id] ?? 0);
        }
        unset($quotation);

        return $this->loadView('admin/bookings/walking-quotes', $data);
    }
    public function bookingRequests()
    {
        $data['title'] = '';
        $data['page'] = 'bookingrequest';
        $data['bookings'] = $this->getBookingRequests();
        $data['normalCount'] = count($data['bookings']);
        $data['premiumCount'] = count($this->premiumModel->getRequests());

        return $this->loadView('admin/bookings/booking-requests', $data);
    }

    public function getBookingRequests()
    {
        // Get bookings (assuming 'New' status)
        $groomingBookings = $this->bookingModel->getGroomingBookings('New');
        $walkingBookings = $this->bookingModel->getWalkingBookings('New');
        $trainingBookings = $this->bookingModel->getTrainingBookings('New');
        $sittingBookings = $this->bookingModel->getSittingBookings('New');


        $allBookings = array_merge(
            $groomingBookings ?? [],
            $walkingBookings ?? [],
            $trainingBookings ?? [],
            $sittingBookings ?? []
        );

        // Convert created_at to IST and preserve UTC
        foreach ($allBookings as $booking) {
            if (!empty($booking->created_at) && $booking->created_at !== '0000-00-00 00:00:00') {
                $booking->created_at_utc = $booking->created_at;
                $booking->created_at = utcToIst($booking->created_at, 'Y-m-d H:i:s');
            }
            if (!empty($booking->updated_at) && $booking->updated_at !== '0000-00-00 00:00:00') {
                $booking->updated_at_utc = $booking->updated_at;
            }
        }

        // Sort by created_at in descending order; if reposted, order based on updated_at
        usort($allBookings, function ($a, $b) {
            $isRepostA = !empty($a->repost) && (int)$a->repost === 1;
            $isRepostB = !empty($b->repost) && (int)$b->repost === 1;

            $dateAStr = ($isRepostA && !empty($a->updated_at) && $a->updated_at !== '0000-00-00 00:00:00')
                ? $a->updated_at
                : ($a->created_at ?? $a->updated_at ?? 0);

            $dateBStr = ($isRepostB && !empty($b->updated_at) && $b->updated_at !== '0000-00-00 00:00:00')
                ? $b->updated_at
                : ($b->created_at ?? $b->updated_at ?? 0);

            $dateA = strtotime($dateAStr);
            $dateB = strtotime($dateBStr);
            return $dateB - $dateA; // For descending order
        });

        $this->bookingModel->attachPackageAndSittingDetails($allBookings);

        foreach ($allBookings as $booking) {

            if ($booking->service_id == '3' && isset($booking->package_id)) {
                $booking->includedAddons = $this->bookingModel->getPackageIncludedAddons($booking->package_id);
            }

            $addressParts = array_filter([
                $booking->houseno_floor,
                $booking->building_blockno,
                $booking->landmark_areaname,
                $booking->address,
            ]);

            $booking->address = trim(implode(", ", $addressParts));

            $booking->totalQuotes = $this->bookingModel->getTotalNewQuotes($booking->id, $booking->service_id);
            $booking->addons = $this->bookingModel->getBookingAddons($booking->id, $booking->service_id);

            $today = date('Y-m-d');
            $startDate = new DateTime($today);

            // Check if 'service_start_date' exists and is valid
            if (!empty($booking->service_start_date)) {
                $endDate = new DateTime($booking->service_start_date);
                $interval = $startDate->diff($endDate);
                $totalDays = $interval->days + 1;

                // Check if 'service_days' exists before accessing it
                if (property_exists($booking, 'service_days') && $booking->service_days == 'weekdays') {
                    $period = new DatePeriod($startDate, new DateInterval('P1D'), $endDate);
                    $totalDays = 0;

                    foreach ($period as $date) {
                        // Check if the day is not Sunday (6 is Sunday in PHP's w format?? 0 is Sunday, 6 is Saturday)
                        // PHP 'w' format: 0 (for Sunday) through 6 (for Saturday)
                        if ($date->format('w') != 0) {
                            $totalDays++;
                        }
                    }
                } else {
                    $totalDays = $startDate->diff($endDate)->days;
                }
            } else {
                // If no end date, default to 1 day for grooming bookings
                $totalDays = 1;
            }

            $booking->total_days = $totalDays;
        }

        return $allBookings;
    }

    public function groomingDisputes()
    {
        $data['title'] = '';

        $data['disputes'] = $this->bookingModel->getGroomingDisputes();
        return $this->loadView('admin/bookings/grooming-approvals', $data);
    }

    public function getGroomingData($bookingId, $providerId, $petId)
    {
        $packages = $this->bookingModel->getGroomingTrackingpackages($bookingId, $providerId, $petId);
        $addons = $this->bookingModel->getGroomingTrackingAddons($bookingId, $providerId, $petId);

        return $this->response->setJSON([
            'packages' => $packages,
            'addons' => $addons,
        ]);
    }

    public function bookings($status)
    {
        $request = service('request');
        $search = $request->getGet('search');
        $date = $request->getGet('date');
        $perPage = 25;

        $data['title'] = ucfirst($status === 'Confirmed' ? 'In Progress' : $status) . ' Bookings';
        $data['page'] = 'bookingrequest';
        $data['status'] = $status;
        $data['date_type'] = $request->getGet('date_type') ?? 'created_at';
        $data['from_date'] = $request->getGet('from_date');
        $data['to_date'] = $request->getGet('to_date');
        $data['date_preset'] = $request->getGet('date_preset');

        // Build base query
        $db = \Config\Database::connect();

        // Map status
        $dbStatus = $status;
        if ($status === 'in_progress')
            $dbStatus = 'Confirmed';
        if ($status === 'halted')
            $dbStatus = 'Halted';
        if ($status === 'cancelled')
            $dbStatus = 'Cancelled';
        if ($status === 'completed')
            $dbStatus = 'Completed';


        $page = $request->getGet('page') ?: 1;
        $result = $this->bookingModel->getBookingsPaginated($dbStatus, $search, $date);

        $data['bookings'] = $result['bookings'];
        $data['pager'] = $result['pager'];

        // Post-process only the paginated results (25 rows max)
        foreach ($data['bookings'] as $booking) {
            // Convert created_at from UTC to IST
            if (!empty($booking->created_at) && $booking->created_at !== '0000-00-00 00:00:00') {
                $booking->created_at_utc = $booking->created_at;
                $booking->created_at = utcToIst($booking->created_at, 'Y-m-d H:i:s');
            }
            if (!empty($booking->updated_at) && $booking->updated_at !== '0000-00-00 00:00:00') {
                $booking->updated_at_utc = $booking->updated_at;
            }
            if (!empty($booking->confirmed_at) && $booking->confirmed_at !== '0000-00-00 00:00:00') {
                $booking->confirmed_at = date('Y-m-d H:i:s', strtotime($booking->confirmed_at));
            }
            if (!empty($booking->deleted_at) && $booking->deleted_at !== '0000-00-00 00:00:00') {
                $booking->deleted_at_utc = $booking->deleted_at;
                $booking->deleted_at = utcToIst($booking->deleted_at, 'Y-m-d H:i:s');
            }

            $booking->totalQuotes = $this->bookingModel->getOtherQuotes($booking->id, $booking->provider_id ?? 0, $booking->service_id);

            $addressParts = array_filter([
                $booking->houseno_floor ?? '',
                $booking->building_blockno ?? '',
                $booking->landmark_areaname ?? '',
                $booking->address ?? '',
            ]);
            $booking->formatted_address = trim(implode(", ", $addressParts));

            // Fetch addons if needed for details modal
            $booking->addons = $this->bookingModel->getBookingAddons($booking->id, $booking->service_id);
        }

        return $this->loadView('admin/bookings/bookings', $data);
    }

    public function approveOrRejectGroomingTracking()
    {
        $rules = [
            'booking_id' => 'required',
            'provider_id' => 'required',
            'pet_id' => 'required',
            'action' => 'required|in_list[create,update,approve,reject]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['status' => false, 'errors' => $this->validator->getErrors()]);
        }

        $json = json_decode(json_encode($this->request->getPost()));
        log_message('info', 'Received JSON: ' . json_encode($json));

        $data = [
            'booking_id' => $json->booking_id,
            'provider_id' => $json->provider_id,
            'pet_id' => $json->pet_id,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $booking = $this->bookingModel->getGroomingPriceCalculate($json->booking_id, $json->provider_id);
        $discount = floatval($booking->discount);
        $platform_charges = floatval(getenv('PLATFORM_PERCENTAGE'));
        $bookingPackages = $this->bookingModel->getBookingPackages($data['booking_id']);
        $bookingPackageIds = array_column($bookingPackages, 'package_id');

        $pendingAmount = 0;
        $completedAmount = 0;

        $completedAmount += $this->processPackages($json->packages, $json->action, $json->pet_id, $data, $bookingPackageIds, $pendingAmount);
        $completedAmount += $this->processAddons($json->addons, $json->action, $json->pet_id, $data, $pendingAmount);

        $vanAmount = ($booking->service_mode === 'van_service') ? floatval(getenv('VAN_SERVICE')) : 0;
        $totalWithVanAmount = $completedAmount + $vanAmount;
        $discountAmount = ($discount > 0) ? ($totalWithVanAmount * $discount) / 100 : 0;
        $netAmount = $totalWithVanAmount - $discountAmount;
        $platformAmount = ($netAmount * $platform_charges) / 100;
        $providerAmount = $netAmount - $platformAmount;
        $platformFee = $netAmount - $providerAmount;
        if ($json->action === 'approve') {
            $db = \Config\Database::connect();
            $db->transStart();

            if ($netAmount > 0) {
                $this->bookingModel->creditWallet($json->provider_id, $providerAmount);
                $this->bookingModel->debitGroomingRefundAmount($json->user_id, $netAmount, $json->pet_id);
                $this->bookingModel->debitSpGroomingRefundAmount($json->provider_id, $providerAmount, $json->pet_id);

                $balanceAfter = $this->bookingModel->getServiceWalletSum($json->user_id)['service_amount'];
                $refundAmount = $this->bookingModel->getWithdrawalWalletSum($json->user_id);

                $spBalanceAfter = $this->bookingModel->getProviderServiceWalletSum($json->provider_id)['service_amount'];
                $spEarnAmount = $this->bookingModel->getProviderWithdrawalWalletSum($json->provider_id);

                $txnId = 'TXN_GR_' . strtoupper(bin2hex(random_bytes(8)));

                $idempotencyKeySP = "groom_approve_sp_{$json->booking_id}_{$json->pet_id}";
                $this->bookingModel->logTransaction(
                    $json->provider_id,
                    '2',
                    $json->booking_id,
                    'credit',
                    $providerAmount,
                    $spBalanceAfter,
                    $spEarnAmount,
                    'approved_amount',
                    'Approved Grooming service amount',
                    'sp_wallet_histories',
                    $idempotencyKeySP,
                    $txnId
                );

                $idempotencyKeyUser = "groom_approve_user_{$json->booking_id}_{$json->pet_id}";
                $this->bookingModel->logTransaction(
                    $json->user_id,
                    '2',
                    $json->booking_id,
                    'debit',
                    $netAmount,
                    $balanceAfter,
                    $refundAmount,
                    'approved_amount',
                    'Approved Grooming service amount',
                    'user_wallet_histories',
                    $idempotencyKeyUser,
                    $txnId
                );

                $idempotencyKeyPlatform = "groom_platform_{$json->booking_id}_{$json->pet_id}";
                $this->bookingModel->logPlatformTransaction(
                    $json->booking_id,
                    $json->provider_id,
                    $json->user_id,
                    '2',
                    $platformFee,
                    'credit',
                    'Grooming service amount',
                    'platform_wallet_histories',
                    $idempotencyKeyPlatform,
                    $txnId
                );
            }

            if ($pendingAmount > 0) {
                $discounPendingAmount = ($discount > 0) ? ($pendingAmount * $discount) / 100 : 0;
                $pendingNetAmount = $pendingAmount - $discounPendingAmount;
                $platformPendingAmount = ($pendingNetAmount * $platform_charges) / 100;
                $providerPendingAmount = $pendingNetAmount - $platformPendingAmount;

                $this->bookingModel->addRefundAmount($json->user_id, $pendingNetAmount, $json->pet_id, $service_id = '2');
                $this->bookingModel->debitGroomingRefundAmount($json->user_id, $pendingNetAmount, $json->pet_id);
                $this->bookingModel->debitSpGroomingRefundAmount($json->provider_id, $providerPendingAmount, $json->pet_id);
                $balanceAfter = $this->bookingModel->getServiceWalletSum($json->user_id)['service_amount'];
                $refundAmount = $this->bookingModel->getWithdrawalWalletSum($json->user_id);

                $spBalanceAfter = $this->bookingModel->getProviderServiceWalletSum($json->provider_id)['service_amount'];
                $spEarnAmount = $this->bookingModel->getProviderWithdrawalWalletSum($json->provider_id);

                $txnIdRej = 'TXN_GR_REJ_' . strtoupper(bin2hex(random_bytes(8)));

                $idempotencyKeyRejSP = "groom_reject_sp_{$json->booking_id}_{$json->pet_id}";
                $this->bookingModel->logTransaction(
                    $json->provider_id,
                    '2',
                    $json->booking_id,
                    'debit',
                    $providerPendingAmount,
                    $spBalanceAfter,
                    $spEarnAmount,
                    'cancelled_amount',
                    'Rejected Grooming service',
                    'sp_wallet_histories',
                    $idempotencyKeyRejSP,
                    $txnIdRej
                );

                $idempotencyKeyRejUser = "groom_reject_user_{$json->booking_id}_{$json->pet_id}";
                $this->bookingModel->logTransaction(
                    $json->user_id,
                    '2',
                    $json->booking_id,
                    'credit',
                    $pendingNetAmount,
                    $balanceAfter,
                    $refundAmount,
                    'refund_amount',
                    'Rejected Grooming service refund',
                    'user_wallet_histories',
                    $idempotencyKeyRejUser,
                    $txnIdRej
                );
            }
            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON(['status' => false, 'message' => 'Grooming tracking approval transaction failed']);
            }
            $allPetsApproved = $this->bookingModel->checkAllPetsApproved($json->booking_id);

            log_message('debug', 'Booking ID: ' . $json->booking_id . ' | AllPetsApproved: ' . ($allPetsApproved ? 'true' : 'false'));

            if ($allPetsApproved) {
                log_message('debug', 'Booking ' . $json->booking_id . ' - updating booking and quotation for provider: ' . $json->provider_id);

                $this->bookingModel->updateBookingStatus($json->booking_id);
                $this->bookingModel->updateQuotation($json->booking_id, $json->provider_id);

                log_message('debug', 'Booking ' . $json->booking_id . ' update completed.');
            } else {
                log_message('debug', 'Booking ' . $json->booking_id . ' not yet fully approved.');
            }
        }

        return $this->response->setJSON([
            'status' => true,
            'message' => ucfirst($json->action) . ' completed successfully',
        ]);
    }

    private function processPackages($packages, $action, $pet_id, &$data, $bookingPackageIds, &$pendingAmount)
    {
        $completedAmount = 0;

        foreach ($packages as $package) {
            $data['package_id'] = $package->package_id;
            $data['addon'] = '';
            $data['status'] = $package->status;
            $record = $this->bookingModel->getGroomingTrackingByPackage($data['booking_id'], $data['package_id'], $pet_id);

            $this->handleTracking($action, $record, $data, $pet_id);

            if (in_array($package->package_id, $bookingPackageIds)) {
                $price = floatval($this->bookingModel->getPackageById($package->package_id)->price ?? 0);
                $status = $record->status ?? $package->status ?? null;

                if ($status === 'completed') {
                    $completedAmount += $price;
                } elseif ($status === 'pending') {
                    $pendingAmount += $price;
                }
            }
        }

        return $completedAmount;
    }

    private function processAddons($addons, $action, $pet_id, &$data, &$pendingAmount)
    {
        $completedAmount = 0;

        foreach ($addons as $addon) {
            $data['addon'] = $addon->name;
            $data['status'] = $addon->status;
            $data['package_id'] = 0;
            $record = $this->bookingModel->getGroomingTrackingByAddon($data['booking_id'], $addon->name, $pet_id);

            $this->handleTracking($action, $record, $data, $pet_id);

            $price = floatval($this->bookingModel->getAddonByName($addon->name)->price ?? 0);
            $status = $record->status ?? $addon->status ?? null;

            if ($status === 'completed') {
                $completedAmount += $price;
            } elseif ($status === 'pending') {
                $pendingAmount += $price;
            }
        }

        return $completedAmount;
    }

    private function handleTracking($action, $record, $data, $pet_id)
    {
        $this->bookingModel->updateRide($data['booking_id'], 'completed');
        if (in_array($action, ['create', 'update'])) {
            if ($action === 'create' && !$record) {
                $this->bookingModel->createGroomingTrackingPkg($data);
            } elseif ($action === 'update') {
                if ($record) {
                    $this->bookingModel->updateGroomingTracking($data, $record->id);
                    $this->bookingModel->updateGroomingBooking($data['booking_id'], 'in_progress');
                } else {
                    $this->bookingModel->createGroomingTrackingPkg($data);
                    $this->bookingModel->updateGroomingBooking($data['booking_id'], 'in_progress');
                }
            }
            $this->bookingModel->updatePetTracking($data['booking_id'], $pet_id, 'in_progress');
        } elseif ($action === 'approve') {

            if (!$record) {
                $createdId = $this->bookingModel->createGroomingTrackingPkg($data);
                $this->bookingModel->approveGroomingTracking($data, $createdId);
            } else {
                $this->bookingModel->approveGroomingTracking($data, $record->id);
            }
            $this->bookingModel->updatePetTracking($data['booking_id'], $pet_id, 'approved', 'completed');
        } elseif ($action === 'reject') {
            $data['status'] = 'rejected';
            if (!$record) {
                $createdId = $this->bookingModel->createGroomingTrackingPkg($data);
                $this->bookingModel->rejectGroomingTracking($createdId);
            } else {
                $this->bookingModel->rejectGroomingTracking($record->id);
            }
            $this->bookingModel->updateGroomingBooking($data['booking_id'], 'rejected');
            $this->bookingModel->updatePetTracking($data['booking_id'], $pet_id, 'rejected');
        }
    }


    public function repostBooking()
    {
        $booking_id = $this->request->getPost('booking_id');
        $start_date = $this->request->getPost('start_date');
        $service_id = $this->request->getPost('service_id');

        if (empty($service_id) && !empty($booking_id)) {
            if (str_ends_with($booking_id, 'WLK') || str_contains($booking_id, 'WLK')) {
                $service_id = '4';
            } elseif (str_ends_with($booking_id, 'GRM') || str_contains($booking_id, 'GRM')) {
                $service_id = '2';
            } elseif (str_ends_with($booking_id, 'TRN') || str_contains($booking_id, 'TRN')) {
                $service_id = '3';
            } elseif (str_ends_with($booking_id, 'SIT') || str_contains($booking_id, 'SIT')) {
                $service_id = '6';
            } elseif (str_ends_with($booking_id, 'BRD') || str_contains($booking_id, 'BRD')) {
                $service_id = '1';
            }
        }

        $notificationTitle = '';
        $booking = null;
        $reposted = false;

        if ($service_id == '1') {
            $notificationTitle = 'New job alert - Boarding';
            $booking = $this->bookingModel->getBooking('boarding_service_bookings', $booking_id);
            $providers = $this->bookingModel->getServiceProviders($service_id);
            $reposted = $this->bookingModel->repostBoardingBooking('boarding_service_bookings', $booking_id, $start_date);
        } elseif ($service_id == '2') {
            $booking = $this->bookingModel->getBooking('grooming_service_bookings', $booking_id);
            $providers = $this->bookingModel->getServiceProviders($service_id);
            $reposted = $this->bookingModel->repostGroomingBooking('grooming_service_bookings', $booking_id, $start_date);
            $notificationTitle = 'New job alert - Grooming';
        } elseif ($service_id == '3') {
            $booking = $this->bookingModel->getBooking('training_service_bookings', $booking_id);
            $providers = $this->bookingModel->getServiceProviders($service_id);
            $reposted = $this->bookingModel->repostTrainingBooking('training_service_bookings', $booking_id, $start_date);
            $notificationTitle = 'New job alert - Training';
        } elseif ($service_id == '4') {
            $notificationTitle = 'New job alert - Walking';
            $booking = $this->bookingModel->getBooking('walking_service_bookings', $booking_id);
            $providers = $this->bookingModel->getServiceProviders($service_id);
            $pkg = $this->bookingModel->getPackageDetails($booking->package_id);
            $totalDays = $pkg->duration_days ?? $pkg->totalDays ?? 30;
            $end_date = calculateEndDate($start_date, $totalDays, $booking->service_days);
            $reposted = $this->bookingModel->repostWalkingBooking('walking_service_bookings', $booking_id, $start_date, $end_date);
        } elseif ($service_id == '6') {
            $notificationTitle = 'New job alert - Sitting';
            $booking = $this->bookingModel->getBooking('sitting_service_bookings', $booking_id);
            $providers = $this->bookingModel->getServiceProviders($service_id);
            $reposted = $this->bookingModel->repostSittingBooking('sitting_service_bookings', $booking_id, $start_date);
        }

        if ($reposted) {
            $db = \Config\Database::connect();
            $db->table('quotations')->where('booking_id', $booking_id)->delete();
        }

        if ($reposted && !empty($notificationTitle) && $booking && !empty($providers)) {
            $PushNotify = new PushNotify();
            $logModel   = new \App\Models\NotificationLogModel();

            $providerTokensMap = [];
            $hasBookingCoords = isset($booking->booking_latitude) && isset($booking->booking_longitude)
                && is_numeric($booking->booking_latitude) && is_numeric($booking->booking_longitude);

            foreach ($providers as $provider) {
                $token = trim($provider->device_token ?? '');
                if (empty($token)) {
                    continue;
                }

                // If coordinates available, enforce 30km radius
                if ($hasBookingCoords) {
                    if (!isset($provider->service_latitude) || !isset($provider->service_longitude)
                        || !is_numeric($provider->service_latitude) || !is_numeric($provider->service_longitude)) {
                        continue;
                    }
                    $d = distanceCalculator(
                        (float)$booking->booking_latitude,
                        (float)$booking->booking_longitude,
                        (float)$provider->service_latitude,
                        (float)$provider->service_longitude
                    );
                    if ($d > 30) {
                        continue;
                    }
                }

                $providerTokensMap[$token] = [
                    'provider_id' => $provider->provider_id,
                    'title'       => $notificationTitle,
                    'body'        => 'Don\'t miss out—submit your quote now!',
                ];
            }

            // Dispatch provider push notifications in parallel (up to 50 concurrent)
            if (!empty($providerTokensMap)) {
                $tokens = array_keys($providerTokensMap);
                $batchLogs = [];

                try {
                    $results = $PushNotify->notifyMultipleParallel($tokens, $notificationTitle, 'Don\'t miss out—submit your quote now!');
                    foreach ($results as $res) {
                        $tok = $res['token'] ?? '';
                        $info = $providerTokensMap[$tok] ?? null;
                        $isSuccess = (($res['status'] ?? '') === 'sent');

                        $batchLogs[] = [
                            'provider_id'   => $info ? $info['provider_id'] : null,
                            'user_type'     => 'provider',
                            'channel'       => 'push',
                            'title'         => $notificationTitle,
                            'body'          => 'Don\'t miss out—submit your quote now!',
                            'status'        => $isSuccess ? 'sent' : 'failed',
                            'error_message' => $isSuccess ? null : ($res['error'] ?? 'Push failed'),
                            'device_token'  => $tok,
                            'sent_at'       => date('Y-m-d H:i:s'),
                            'created_at'    => date('Y-m-d H:i:s'),
                        ];
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Repost booking push notification batch failed: ' . $e->getMessage());
                }

                if (!empty($batchLogs)) {
                    try {
                        $logModel->createBatchLogs($batchLogs);
                    } catch (\Throwable $e) {
                        log_message('error', 'Repost booking batch logs failed: ' . $e->getMessage());
                    }
                }
            }

            // Notify the user that their booking was reposted
            if (!empty($booking->user_device_token)) {
                $serviceName = '';
                switch ($service_id) {
                    case '1': $serviceName = 'boarding'; break;
                    case '2': $serviceName = 'grooming'; break;
                    case '3': $serviceName = 'training'; break;
                    case '4': $serviceName = 'walking'; break;
                    case '6': $serviceName = 'sitting'; break;
                }

                try {
                    $userPushRes = $PushNotify->notify(
                        $booking->user_device_token,
                        "Your {$serviceName} request has been reposted",
                        'Please check the app for new quotes.'
                    );
                    $logModel->createLog([
                        'user_id'       => $booking->user_id ?? null,
                        'user_type'     => 'user',
                        'channel'       => 'push',
                        'title'         => "Your {$serviceName} request has been reposted",
                        'body'          => 'Please check the app for new quotes.',
                        'status'        => ($userPushRes['status_code'] ?? 0) === 200 ? 'sent' : 'failed',
                        'error_message' => ($userPushRes['status_code'] ?? 0) === 200 ? null : ($userPushRes['message'] ?? 'Push failed'),
                        'device_token'  => $booking->user_device_token,
                        'sent_at'       => date('Y-m-d H:i:s'),
                        'created_at'    => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                    log_message('error', 'Repost user notification failed: ' . $e->getMessage());
                }
            }
        }

        return $this->response->setJSON([
            'status'  => $reposted,
            'message' => $reposted ? 'Repost completed successfully' : 'Repost failed',
        ]);
    }

    public function trackings()
    {
        $data['title'] = '';
        $data['booking_id'] = $this->request->getGet('booking_id');
        $data['service_id'] = $this->request->getGet('service_id');
        $data['provider_id'] = $this->request->getGet('provider_id');
        $data['from'] = $this->request->getGet('from') ?: $this->request->getGet('status');
        $data['return_to'] = $this->request->getGet('return_to');
        return $this->loadView('admin/bookings/trackings', $data);
    }

    public function getBookingDetails()
    {
        $booking_id = $this->request->getVar('booking_id') ?: $this->request->getPost('booking_id');
        $service_id = $this->request->getVar('service_id') ?: $this->request->getPost('service_id');
        $provider_id = $this->request->getVar('provider_id') ?: $this->request->getPost('provider_id');
        $totalPets = 0;

        $apiBase = rtrim(env('apiUrl') ?: (strpos(base_url(), 'staging-admin') !== false ? 'https://staging-api.petsfolio.in/' : 'https://api.petsfolio.in/'), '/') . '/';
        $calcuttaTZ = new DateTimeZone('Asia/Kolkata');
        $service_amount = 0;
        $netAmount = 0;
        $clnetAmount = 0;
        $platformCharges = 0;

        $resolvePhotoUrl = function ($photo) use ($apiBase) {
            if (empty($photo)) {
                return null;
            }
            $photo = trim($photo);
            if (strpos($photo, 'http://') === 0 || strpos($photo, 'https://') === 0) {
                return $photo;
            }
            $cleanPath = ltrim($photo, '/');
            if (strpos($cleanPath, 'public/') === 0) {
                return $apiBase . $cleanPath;
            } elseif (strpos($cleanPath, 'uploads/') === 0) {
                return $apiBase . 'public/' . $cleanPath;
            } else {
                return $apiBase . 'public/uploads/tracking/' . $cleanPath;
            }
        };

        if ($service_id == '4') {
            $trackings = $this->bookingModel->getTracking($booking_id);
            if (!empty($trackings)) {
                foreach ($trackings as $track) {
                    $track->start_photo_url = $resolvePhotoUrl($track->start_photo ?? null);
                    $track->end_photo_url = $resolvePhotoUrl($track->end_photo ?? null);
                }
            }
            $data = [
                'trackings' => $trackings,
                'walletDetails' => $this->bookingModel->getWalletDetails($booking_id),
            ];
            $booking = $this->bookingModel->getBookingforPriceCalculate($booking_id, $provider_id);
            $totalPets = $this->bookingModel->getBookingPets($booking_id) ?: 1;

            if ($booking) {
                $frequency = $this->getServiceFrequency(frequencyString: $booking->service_frequency);
                $walks = ($frequency > 0 ? $frequency : 1) * ($booking->duration_days > 0 ? $booking->duration_days : 1);
                $totalUnits = $walks * $totalPets;
                if ($totalUnits > 0) {
                    $netAmount = (float) $booking->receivable_amount / $totalUnits;
                    $clnetAmount = (float) $booking->bid_amount / $totalUnits;
                    $platformCharges = (float) $booking->platform_charges / $totalUnits;
                }
            }
        } else if ($service_id == '2') {
            $totalPets = $this->bookingModel->getBookingPets($booking_id) ?: 1;
            $trackings = $this->bookingModel->getGroomingTracking($booking_id);
            $bookingPrice = $this->bookingModel->getGroomingPriceCalculate($booking_id, $provider_id);

            // Enrich each grooming tracking row with financial split
            $totalItems = count($trackings);
            foreach ($trackings as $track) {
                if (!empty($track->client_share) && (float)$track->client_share > 0) {
                    $track->clnetAmount = (float)$track->client_share;
                    $track->netAmount = (float)($track->provider_share ?? 0);
                    $track->platformCharges = (float)($track->platform_fee ?? 0);
                    $track->addon_price = (float)$track->client_share;
                } elseif ($bookingPrice && $totalItems > 0) {
                    $track->clnetAmount = round((float)($bookingPrice->bid_amount ?? 0) / $totalItems, 2);
                    $track->netAmount = round((float)($bookingPrice->receivable_amount ?? 0) / $totalItems, 2);
                    $track->platformCharges = round((float)($bookingPrice->platform_charges ?? 0) / $totalItems, 2);
                    $track->addon_price = $track->clnetAmount;
                } else {
                    $basePrice = (float)($track->addon_amount ?? ($track->package_price ?? 0));
                    $comm = round($basePrice * 0.15, 2);
                    $track->clnetAmount = $basePrice;
                    $track->netAmount = $basePrice - $comm;
                    $track->platformCharges = $comm;
                    $track->addon_price = $basePrice;
                }
            }

            $data = [
                'trackings' => $trackings,
                'walletDetails' => $this->bookingModel->getGroomingWalletDetails($booking_id),
            ];
        } else if ($service_id == '3') {
            $totalPets = $this->bookingModel->getBookingPets($booking_id) ?: 1;
            $trackings = $this->bookingModel->getTrainingTracking($booking_id);

            $packageAddons = [];
            foreach ($trackings as $track) {
                if ($track->is_included_in_packages == '1' || $track->is_included_in_packages == 1) {
                    $packageId = $track->package_id ?? null;
                    if ($packageId && !isset($packageAddons[$packageId])) {
                        $totalIncludedAddons = $this->bookingModel->getPackageAddonCount($packageId);
                        $packageAddons[$packageId] = [
                            'price' => (float)($track->package_price ?? 0),
                            'total_addons' => $totalIncludedAddons > 0 ? $totalIncludedAddons : 1,
                        ];
                    }
                }
            }

            $bookingCalc = $this->bookingModel->getBookingforPriceCalculate($booking_id, $provider_id);
            $discount = (float)($bookingCalc->discount ?? 0);
            $platformPercentage = floatval(getenv('PLATFORM_PERCENTAGE')) ?: 10;

            foreach ($trackings as $track) {
                if (!empty($track->client_share) && (float)$track->client_share > 0) {
                    $track->clnetAmount = (float)$track->client_share;
                    $track->netAmount = (float)($track->provider_share ?? 0);
                    $track->platformCharges = (float)($track->platform_fee ?? 0);
                    $track->addon_price = (float)$track->client_share;
                } else {
                    if ($track->is_included_in_packages == '1' || $track->is_included_in_packages == 1) {
                        $packageId = $track->package_id ?? null;
                        if ($packageId && isset($packageAddons[$packageId])) {
                            $package = $packageAddons[$packageId];
                            $track->addon_price = $package['price'] / $package['total_addons'];
                        }
                    } else {
                        $track->addon_price = $track->addon_price ?? ($track->price ?? 0);
                    }

                    $addonPrice = (float)($track->addon_price ?? 0);
                    $userAmount = 0;
                    $platformAmount = 0;
                    $providerAmount = 0;

                    if ($track->status == 'approved') {
                        $discountAmount = ($discount > 0) ? ($addonPrice * $discount) / 100 : 0;
                        $userAmount = $addonPrice - $discountAmount;
                        $platformAmount = ($userAmount * $platformPercentage) / 100;
                        $providerAmount = $userAmount - $platformAmount;
                    }

                    $track->clnetAmount = round($userAmount, 2);
                    $track->platformCharges = round($platformAmount, 2);
                    $track->netAmount = round($providerAmount, 2);
                }

                // Video proof resolution
                if (!empty($track->video)) {
                    $track->video_url = (strpos($track->video, 'http') === 0) ? $track->video : ($apiBase . 'public/uploads/providers_service/training/' . $track->video);
                    $track->has_video = true;
                } else {
                    $track->video_url = null;
                    $track->has_video = false;
                }
            }

            $data = [
                'trackings' => $trackings,
                'walletDetails' => $this->bookingModel->getTrainingWalletDetails($booking_id),
            ];
        } else if ($service_id == '6') {
            $totalPets = $this->bookingModel->getBookingPets($booking_id) ?: 1;
            $trackings = $this->bookingModel->getSittingTracking($booking_id);
            $checklistData = $this->bookingModel->getSittingChecklistData($booking_id);

            $db = \Config\Database::connect();
            $quotationBuilder = $db->table('quotations')
                ->where('booking_id', $booking_id);
            if (!empty($provider_id)) {
                $quotationBuilder->where('provider_id', $provider_id);
            }
            $quotation = $quotationBuilder->whereIn('status', ['Accepted', 'Completed', 'Cancelled'])
                ->get()
                ->getRow();

            $totalTrackings = count($trackings) > 0 ? (count($trackings) / ($totalPets > 0 ? $totalPets : 1)) : 0;
            if ($quotation && $totalTrackings > 0 && $totalPets > 0) {
                $netAmount = (float) $quotation->receivable_amount / ($totalTrackings * $totalPets);
                $clnetAmount = (float) $quotation->bid_amount / ($totalTrackings * $totalPets);
                $platformCharges = (float) $quotation->platform_charges / ($totalTrackings * $totalPets);
            }

            // Attach checklist & media proofs to each sitting tracking session
            foreach ($trackings as $track) {
                $tDate = !empty($track->tracking_date) ? date('Y-m-d', strtotime($track->tracking_date)) : 'all';
                $petId = $track->pet_id ?? 0;

                // Photos & videos from sitting_checklist_media
                $sessionMedia = $checklistData['mediaByDatePet'][$tDate][$petId]
                    ?? $checklistData['mediaByDatePet'][$tDate][0]
                    ?? [];

                // Fallback to allMedia if specific date media is empty
                if (empty($sessionMedia) && !empty($checklistData['allMedia'])) {
                    $sessionMedia = array_values(array_filter($checklistData['allMedia'], function ($m) use ($petId) {
                        return ($m['pet_id'] == $petId || $m['pet_id'] == 0);
                    }));
                }

                $images = [];
                $videos = [];
                foreach ($sessionMedia as $mediaItem) {
                    if ($mediaItem['media_type'] === 'video') {
                        $videos[] = $mediaItem;
                    } else {
                        $images[] = $mediaItem;
                    }
                }

                // Care routines and tasks
                $routine = $checklistData['routinesByPet'][$petId] ?? null;
                $feedingTasks = [];
                $medTasks = [];
                $walkTasks = [];

                if ($routine) {
                    $rId = $routine->id;
                    $feedingTasks = $checklistData['feedingByRoutine'][$rId][$tDate]
                        ?? $checklistData['feedingByRoutine'][$rId]['all']
                        ?? (isset($checklistData['feedingByRoutine'][$rId]) ? reset($checklistData['feedingByRoutine'][$rId]) : []);
                    $medTasks = $checklistData['medsByRoutine'][$rId][$tDate]
                        ?? $checklistData['medsByRoutine'][$rId]['all']
                        ?? (isset($checklistData['medsByRoutine'][$rId]) ? reset($checklistData['medsByRoutine'][$rId]) : []);
                    $walkTasks = $checklistData['walksByRoutine'][$rId][$tDate]
                        ?? $checklistData['walksByRoutine'][$rId]['all']
                        ?? (isset($checklistData['walksByRoutine'][$rId]) ? reset($checklistData['walksByRoutine'][$rId]) : []);
                }

                $completedTasksCount = 0;
                $totalTasksCount = count($feedingTasks) + count($medTasks) + count($walkTasks);
                foreach ($feedingTasks as $f) {
                    if (!empty($f->is_completed)) $completedTasksCount++;
                }
                foreach ($medTasks as $m) {
                    if (!empty($m->is_completed)) $completedTasksCount++;
                }
                foreach ($walkTasks as $w) {
                    if (!empty($w->is_completed)) $completedTasksCount++;
                }

                // Start and end photos
                $startPhotoUrl = $resolvePhotoUrl($track->start_photo ?? null);
                $endPhotoUrl = $resolvePhotoUrl($track->end_photo ?? null);

                $track->start_photo_url = $startPhotoUrl;
                $track->end_photo_url = $endPhotoUrl;
                $track->checklist = [
                    'images' => $images,
                    'videos' => $videos,
                    'images_count' => count($images),
                    'videos_count' => count($videos),
                    'total_media_count' => count($images) + count($videos),
                    'routine' => $routine,
                    'feeding' => $feedingTasks,
                    'medications' => $medTasks,
                    'walks' => $walkTasks,
                    'completed_tasks_count' => $completedTasksCount,
                    'total_tasks_count' => $totalTasksCount,
                    'start_photo' => $startPhotoUrl,
                    'end_photo' => $endPhotoUrl,
                ];
            }

            $data = [
                'trackings' => $trackings,
                'walletDetails' => $this->bookingModel->getSittingWalletDetails($booking_id),
                'checklistData' => $checklistData,
            ];
        } else {
            $data = [
                'trackings' => [],
                'walletDetails' => [],
            ];
        }

        // Format times and calculate service amount
        if (!empty($data['trackings'])) {
            foreach ($data['trackings'] as $track) {
                if (isset($track->start_time) && $track->start_time != '0000-00-00 00:00:00') {
                    $start_time = new DateTime($track->start_time, new DateTimeZone('UTC'));
                    $start_time->setTimezone($calcuttaTZ);
                    $track->start_time = $start_time->format('Y-m-d h:i:s');
                } else {
                    $track->start_time = null;
                }
                if (isset($track->end_time) && $track->end_time != '0000-00-00 00:00:00') {
                    $end_time = new DateTime($track->end_time, new DateTimeZone('UTC'));
                    $end_time->setTimezone($calcuttaTZ);
                    $track->end_time = $end_time->format('Y-m-d h:i:s');
                } else {
                    $track->end_time = null;
                }

                if ($service_id == '4') {
                    $track->netAmount = $netAmount;
                    $track->clnetAmount = $clnetAmount;
                    $track->platformCharges = $platformCharges;
                    $service_amount = ($track->service_amount ?? 0) * $totalPets;
                } elseif ($service_id == '6') {
                    if (empty($track->clnetAmount)) {
                        $track->netAmount = $netAmount;
                        $track->clnetAmount = $clnetAmount;
                        $track->platformCharges = $platformCharges;
                    }
                    $service_amount = ($track->service_amount ?? 0) * $totalPets;
                }
            }
        }

        if ($service_id == '2') {
            $bkgObj = is_array($data['walletDetails'] ?? null) ? ($data['walletDetails']['booking'] ?? null) : ($data['walletDetails']->booking ?? null);
            $service_amount = (float)($bkgObj->grooming_amount ?? ($data['trackings'][0]->service_amount ?? 0));
        }

        if ($service_id == '3') {
            $bkgObj = is_array($data['walletDetails'] ?? null) ? ($data['walletDetails']['booking'] ?? null) : ($data['walletDetails']->booking ?? null);
            $service_amount = (float)($bkgObj->training_amount ?? ($data['trackings'][0]->service_amount ?? 0));
        }

        // Attach payment release status, eligibility & calculations to each tracking row
        $releaseRecords = [];
        if ($this->db->tableExists('tracking_payment_releases')) {
            $rRows = $this->db->table('tracking_payment_releases')
                ->where('booking_id', (string)$booking_id)
                ->where('service_id', (int)$service_id)
                ->where('status', 'released')
                ->get()->getResult();
            foreach ($rRows as $rr) {
                $releaseRecords[(string)$rr->tracking_id] = $rr;
            }
        }

        // Fetch raw booking status
        $rawBookingStatus = '';
        if ($service_id == '4') {
            $bkgRow = $this->db->table('walking_service_bookings')->select('status')->where('id', $booking_id)->get()->getRow();
            $rawBookingStatus = $bkgRow->status ?? '';
        } elseif ($service_id == '2') {
            $bkgRow = $this->db->table('grooming_service_bookings')->select('status')->where('id', $booking_id)->get()->getRow();
            $rawBookingStatus = $bkgRow->status ?? '';
        } elseif ($service_id == '3') {
            $bkgRow = $this->db->table('training_service_bookings')->select('status')->where('id', $booking_id)->get()->getRow();
            $rawBookingStatus = $bkgRow->status ?? '';
        } elseif ($service_id == '6') {
            $bkgRow = $this->db->table('sitting_service_bookings')->select('status')->where('id', $booking_id)->get()->getRow();
            $rawBookingStatus = $bkgRow->status ?? '';
        }

        $bkgStatusNorm = strtolower(trim((string)$rawBookingStatus));
        $isBookingScopeAllowed = in_array($bkgStatusNorm, ['completed', 'confirmed', 'in progress', 'in_progress', 'cancelled']);

        $releaseService = new \App\Services\TrackingPaymentReleaseService();
        $clientId = $booking->user_id ?? ($data['walletDetails']->booking->user_id ?? 0);
        $mockBooking = (object)[
            'id' => $booking_id,
            'user_id' => $clientId,
            'status' => $rawBookingStatus
        ];

        if (!empty($data['trackings'])) {
            foreach ($data['trackings'] as &$track) {
                $tId = (string)($track->id ?? ($track->track_id ?? ''));
                $track->tracking_id = $tId;

                $vr = $releaseService->detectVrCondition((int)$service_id, $mockBooking, $track);
                $track->vr_condition    = $vr['condition_id'];
                $track->vr_title        = $vr['title'];
                $track->vr_short_title  = $vr['short_title'];
                $track->vr_action       = $vr['action'];
                $track->vr_source_label = $vr['source_label'];
                $track->vr_badge_color  = $vr['badge_color'];
                $track->vr_icon         = $vr['icon'];
                $track->vr_description  = $vr['description'];

                if (isset($releaseRecords[$tId])) {
                    $track->is_eligible_for_release = false;
                    $track->release_status = 'released';
                    $track->release_info = $releaseRecords[$tId];
                } else {
                    $isAlreadyPaid = in_array(strtolower(trim((string)($track->payment_status ?? ''))), ['paid', '1', 'completed']);

                    if ($isAlreadyPaid) {
                        $track->is_eligible_for_release = false;
                        $track->release_status = 'released';
                    } elseif ($isBookingScopeAllowed && $vr['is_eligible']) {
                        $track->is_eligible_for_release = true;
                        $track->release_status = 'pending_release';
                    } else {
                        $track->is_eligible_for_release = false;
                        $track->release_status = 'ineligible';
                    }
                }
            }
        }

        $data['service_amount'] = $service_amount;
        $data['total_pets'] = $totalPets;
        $data['api_base'] = $apiBase;
        $data['booking_status'] = $rawBookingStatus;

        return $this->response->setJSON([
            'status' => true,
            'data' => $data,
        ]);
    }

    /**
     * AJAX: Get Payment Release Preview with Per-Walk/Session split and wallet check
     */
    public function getReleasePreview()
    {
        $serviceId  = (int)($this->request->getPost('service_id') ?: $this->request->getVar('service_id'));
        $bookingId  = trim((string)($this->request->getPost('booking_id') ?: $this->request->getVar('booking_id')));
        $trackingId = trim((string)($this->request->getPost('tracking_id') ?: $this->request->getVar('tracking_id')));

        try {
            $preview = $this->releaseService->getReleasePreview($serviceId, $bookingId, $trackingId);
            return $this->response->setJSON($preview);
        } catch (\Throwable $e) {
            log_message('error', 'getReleasePreview Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to calculate payment release: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * AJAX: Generate & Dispatch Client OTP for Payment Release
     */
    public function sendClientOtp()
    {
        $serviceId  = (int)($this->request->getPost('service_id') ?: $this->request->getVar('service_id'));
        $bookingId  = trim((string)($this->request->getPost('booking_id') ?: $this->request->getVar('booking_id')));
        $trackingId = trim((string)($this->request->getPost('tracking_id') ?: $this->request->getVar('tracking_id')));

        $sessionUser = session()->get('user');
        $adminUser = [
            'id'    => is_object($sessionUser) ? ($sessionUser->id ?? 1) : (is_array($sessionUser) ? ($sessionUser['id'] ?? 1) : (int)(session()->get('user_id') ?: 1)),
            'name'  => is_object($sessionUser) ? ($sessionUser->name ?? 'Admin') : (is_array($sessionUser) ? ($sessionUser['name'] ?? 'Admin') : 'Admin'),
            'email' => is_object($sessionUser) ? ($sessionUser->email ?? 'admin@petsfolio.com') : (is_array($sessionUser) ? ($sessionUser['email'] ?? 'admin@petsfolio.com') : 'admin@petsfolio.com'),
        ];

        try {
            $res = $this->releaseService->sendClientOtp($serviceId, $bookingId, $trackingId, $adminUser);
            return $this->response->setJSON($res);
        } catch (\Throwable $e) {
            log_message('error', 'sendClientOtp Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to dispatch OTP: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * AJAX: Verify Client OTP & Execute Direct Wallet Transfer
     */
    public function verifyAndReleasePayment()
    {
        $sessionUser = session()->get('user');
        $adminUser = [
            'id'    => is_object($sessionUser) ? ($sessionUser->id ?? 1) : (is_array($sessionUser) ? ($sessionUser['id'] ?? 1) : (int)(session()->get('user_id') ?: 1)),
            'name'  => is_object($sessionUser) ? ($sessionUser->name ?? 'Admin') : (is_array($sessionUser) ? ($sessionUser['name'] ?? 'Admin') : 'Admin'),
            'email' => is_object($sessionUser) ? ($sessionUser->email ?? 'admin@petsfolio.com') : (is_array($sessionUser) ? ($sessionUser['email'] ?? 'admin@petsfolio.com') : 'admin@petsfolio.com'),
        ];

        $postData = [
            'service_id'  => (int)$this->request->getPost('service_id'),
            'booking_id'  => trim((string)$this->request->getPost('booking_id')),
            'tracking_id' => trim((string)$this->request->getPost('tracking_id')),
            'otp'         => trim((string)$this->request->getPost('otp')),
            'notes'       => trim((string)$this->request->getPost('notes')),
        ];

        try {
            $res = $this->releaseService->verifyAndReleasePayment($postData, $adminUser);
            return $this->response->setJSON($res);
        } catch (\Throwable $e) {
            log_message('error', 'verifyAndReleasePayment Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Payment release transfer error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * AJAX: Get Payment Release Audit Record
     */
    public function getReleaseAudit()
    {
        $serviceId  = (int)($this->request->getGet('service_id') ?: $this->request->getVar('service_id'));
        $trackingId = trim((string)($this->request->getGet('tracking_id') ?: $this->request->getVar('tracking_id')));

        try {
            $res = $this->releaseService->getReleaseAudit($serviceId, $trackingId);
            return $this->response->setJSON($res);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function Payments()
    {
        $data['title'] = '';
        $data['payments'] = [];
        $payments = $this->bookingModel->getPayments('booking');
        foreach ($payments as $payment) {
            if ($payment->status == 'FAILED') {
                $payment->description = phonepeResponseDescription($payment->response_code);
            } else {
                $payment->description = '';
            }
            $data['payments'][] = $payment;
        }
        return $this->loadView('admin/payments', $data);
    }
    public function spPayments()
    {
        $data['title'] = '';
        $data['page']  = 'sp-payments';

        $date_preset = $this->request->getGet('date_preset');
        $from_date   = $this->request->getGet('from_date');
        $to_date     = $this->request->getGet('to_date');

        if (!empty($date_preset)) {
            switch ($date_preset) {
                case 'today':
                    $from_date = date('Y-m-d');
                    $to_date   = date('Y-m-d');
                    break;
                case 'yesterday':
                    $from_date = date('Y-m-d', strtotime('-1 day'));
                    $to_date   = date('Y-m-d', strtotime('-1 day'));
                    break;
                case 'last_7_days':
                    $from_date = date('Y-m-d', strtotime('-7 days'));
                    $to_date   = date('Y-m-d');
                    break;
                case 'last_15_days':
                    $from_date = date('Y-m-d', strtotime('-15 days'));
                    $to_date   = date('Y-m-d');
                    break;
                case 'last_30_days':
                    $from_date = date('Y-m-d', strtotime('-30 days'));
                    $to_date   = date('Y-m-d');
                    break;
                case 'this_month':
                    $from_date = date('Y-m-01');
                    $to_date   = date('Y-m-d');
                    break;
                case 'last_month':
                    $from_date = date('Y-m-01', strtotime('first day of last month'));
                    $to_date   = date('Y-m-t', strtotime('last day of last month'));
                    break;
                case 'custom':
                    break;
                case 'all':
                default:
                    $from_date = null;
                    $to_date   = null;
                    break;
            }
        } elseif (!empty($from_date) || !empty($to_date)) {
            $date_preset = 'custom';
        }

        $data['payments']    = $this->bookingModel->getSpPayments($from_date, $to_date);
        $data['date_preset'] = $date_preset;
        $data['from_date']   = $from_date;
        $data['to_date']     = $to_date;

        return $this->loadView('admin/sp_payments', $data);
    }
    public function deleteBooking($booking_id, $service_id)
    {
        $sessionUser = session()->get('user');
        $adminName = !empty($sessionUser->name) ? $sessionUser->name : (!empty($sessionUser->first_name) ? $sessionUser->first_name : 'Admin');
        $deletedBy = 'Admin (' . $adminName . ')';

        if ($service_id == '4' || $service_id == 4) {
            $this->bookingModel->deleteWalkingBooking($booking_id, $deletedBy);
        } else if ($service_id == '3' || $service_id == 3) {
            $this->bookingModel->deleteTrainingBooking($booking_id, $deletedBy);
        } else if ($service_id == '2' || $service_id == 2) {
            $this->bookingModel->deleteGroomingBooking($booking_id, $deletedBy);
        } else {
            $this->bookingModel->deleteWalkingBooking($booking_id, $deletedBy);
        }
        return $this->response->setJSON([
            'status' => true,
            'message' => 'Booking deleted successfully',
        ]);
    }

    public function updateCancelReason()
    {
        $booking_id = $this->request->getPost('booking_id');
        $cancel_reason = $this->request->getPost('cancel_reason');
        $service_id = $this->request->getPost('service_id');
        if ($service_id == '4' || $service_id == 4) {
            $this->bookingModel->updateCancelReasonWalking($booking_id, $cancel_reason);
        } elseif ($service_id == '3' || $service_id == 3) {
            $this->bookingModel->updateCancelReasonTraining($booking_id, $cancel_reason);
        } elseif ($service_id == '2' || $service_id == 2) {
            $this->bookingModel->updateCancelReasonGrooming($booking_id, $cancel_reason);
        } else {
            $this->bookingModel->updateCancelReason($booking_id, $cancel_reason);
        }
        return $this->response->setJSON([
            'status' => true,
            'message' => 'Cancel reason updated successfully',
        ]);
    }
    public function updateComment()
    {
        $booking_id = $this->request->getPost('booking_id');
        $comment = $this->request->getPost('comment');
        $service_id = $this->request->getPost('service_id');
        if ($service_id == '4' || $service_id == 4) {
            $this->bookingModel->updateCommentWalking($booking_id, $comment);
        } elseif ($service_id == '3' || $service_id == 3) {
            $this->bookingModel->updateCommentTraining($booking_id, $comment);
        } elseif ($service_id == '2' || $service_id == 2) {
            $this->bookingModel->updateCommentGrooming($booking_id, $comment);
        } else {
            $this->bookingModel->updateComment($booking_id, $comment);
        }

        return $this->response->setJSON([
            'status' => true,
            'message' => 'Comment updated successfully',
        ]);
    }


    private function getServiceFrequency($frequencyString)
    {
        switch ($frequencyString) {
            case 'once a day':
                return 1;
            case 'twice a day':
                return 2;
            case 'thrice a day':
                return 3;
            default:
                return 0;
        }
    }

    public function clientStatistics()
    {
        $data['title'] = '';

        $data['stats'] = [
            'walking' => $this->bookingModel->getBookingStats(),
            'grooming' => $this->bookingModel->getGroomingBookingStats(),
            'training' => $this->bookingModel->getTrainingBookingStats()
        ];
        $data['combined_stats'] = $this->combineServiceStats($data['stats']);

        return $this->loadView('admin/user/client_bookings_statistics', $data);
    }

    private function combineServiceStats($stats)
    {
        $combined = [];

        foreach ($stats as $serviceType => $serviceStats) {

            foreach ($serviceStats as $state => $stateData) {

                if (!isset($combined[$state])) {
                    $combined[$state] = [
                        'name' => $state,
                        'clients_signed_up' => 0,
                        'jobs_posted' => 0,
                        'unassigned_jobs' => 0,
                        'assigned' => 0,
                        'sp_replaced' => 0,
                        'cancelled' => 0,
                        'refunds' => 0,
                        'completed' => 0,
                        'renewals' => 0,
                        'cities' => []
                    ];
                }

                // Sum state-level statistics
                foreach ($stateData as $key => $value) {
                    if ($key !== 'name' && $key !== 'cities') {
                        $combined[$state][$key] += $value;
                    }
                }

                // Combine city-level data
                foreach ($stateData['cities'] as $city => $cityData) {

                    if (!isset($combined[$state]['cities'][$city])) {
                        $combined[$state]['cities'][$city] = [
                            'name' => $city,
                            'clients_signed_up' => 0,
                            'jobs_posted' => 0,
                            'unassigned_jobs' => 0,
                            'assigned' => 0,
                            'sp_replaced' => 0,
                            'cancelled' => 0,
                            'refunds' => 0,
                            'completed' => 0,
                            'renewals' => 0
                        ];
                    }

                    foreach ($cityData as $key => $value) {
                        if ($key !== 'name' && is_numeric($value)) {
                            $combined[$state]['cities'][$city][$key] += $value;
                        }
                    }
                }
            }
        }

        return $combined;
    }

    public function providerStatistics()
    {
        $data['title'] = '';

        // Get all providers grouped by type
        $data['walkers'] = $this->model->getByService('4');
        $data['groomers'] = $this->model->getByService('2');
        $data['trainers'] = $this->model->getByService('3');
        $data['boarders'] = $this->model->getByService('1');

        // Calculate statistics for each provider type
        $data['walker_stats'] = $this->calculateNestedProviderStats($data['walkers']);
        $data['groomer_stats'] = $this->calculateNestedProviderStats($data['groomers']);
        $data['trainer_stats'] = $this->calculateNestedProviderStats($data['trainers']);
        $data['boarder_stats'] = $this->calculateNestedProviderStats($data['boarders']);

        return $this->loadView('admin/provider/service_providers_statistics', $data);
    }

    public function providerDetailsStatistics($service_id)
    {
        $data['title'] = '';

        // Determine service name
        $service_names = [
            '4' => 'Walker',
            '2' => 'Groomer',
            '3' => 'Trainer',
            '1' => 'Boarder'
        ];
        $data['service_name'] = $service_names[$service_id] ?? 'Service';

        // Get all providers grouped by type
        $data['sp'] = $this->model->getByService($service_id);

        // Calculate statistics for each provider type
        $data['sp_stats'] = $this->calculateNestedProviderStats($data['sp']);
        return $this->loadView('admin/provider/provider_statistics_details', $data);
    }

    private function calculateNestedProviderStats($providers)
    {
        $stats = [
            'total' => count($providers),
            'active' => 0,
            'suspended' => 0,
            'total_rating' => 0,
            'total_completion' => 0,
            'states' => []
        ];

        foreach ($providers as $provider) {
            // Calculate verification completion percentage
            $provider->completionPercentage = $this->calculateCompletionPercentage($provider->id);

            // Update overall stats
            if ($provider->status == 'active') {
                $stats['active']++;
            } elseif ($provider->status == 'inactive') {
                $stats['suspended']++;
            }

            $stats['total_rating'] += $provider->rating;
            $stats['total_completion'] += $provider->completionPercentage;

            // Build nested structure: State -> City -> Area
            if (!isset($stats['states'][$provider->state])) {
                $stats['states'][$provider->state] = [
                    'name' => $provider->state,
                    'count' => 0,
                    'active' => 0,
                    'suspended' => 0,
                    'total_rating' => 0,
                    'total_completion' => 0,
                    'cities' => []
                ];
            }

            // Update state stats
            $stats['states'][$provider->state]['count']++;
            if ($provider->status == 'active') {
                $stats['states'][$provider->state]['active']++;
            } elseif ($provider->status == 'inactive') {
                $stats['states'][$provider->state]['suspended']++;
            }
            $stats['states'][$provider->state]['total_rating'] += $provider->rating;
            $stats['states'][$provider->state]['total_completion'] += $provider->completionPercentage;

            // City level
            if (!isset($stats['states'][$provider->state]['cities'][$provider->city])) {
                $stats['states'][$provider->state]['cities'][$provider->city] = [
                    'name' => $provider->city,
                    'count' => 0,
                    'active' => 0,
                    'suspended' => 0,
                    'total_rating' => 0,
                    'total_completion' => 0,
                    'areas' => []
                ];
            }

            // Update city stats
            $stats['states'][$provider->state]['cities'][$provider->city]['count']++;
            if ($provider->status == 'active') {
                $stats['states'][$provider->state]['cities'][$provider->city]['active']++;
            } elseif ($provider->status == 'inactive') {
                $stats['states'][$provider->state]['cities'][$provider->city]['suspended']++;
            }
            $stats['states'][$provider->state]['cities'][$provider->city]['total_rating'] += $provider->rating;
            $stats['states'][$provider->state]['cities'][$provider->city]['total_completion'] += $provider->completionPercentage;

            // Area level (if applicable)
            if (!empty($provider->area)) {
                if (!isset($stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area])) {
                    $stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area] = [
                        'name' => $provider->area,
                        'count' => 0,
                        'active' => 0,
                        'suspended' => 0,
                        'total_rating' => 0,
                        'total_completion' => 0
                    ];
                }

                // Update area stats
                $stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area]['count']++;
                if ($provider->status == 'active') {
                    $stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area]['active']++;
                } elseif ($provider->status == 'inactive') {
                    $stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area]['suspended']++;
                }
                $stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area]['total_rating'] += $provider->rating;
                $stats['states'][$provider->state]['cities'][$provider->city]['areas'][$provider->area]['total_completion'] += $provider->completionPercentage;
            }
        }

        // Calculate averages for all levels
        if ($stats['total'] > 0) {
            $stats['avg_rating'] = round($stats['total_rating'] / $stats['total'], 1);
            $stats['avg_completion'] = round($stats['total_completion'] / $stats['total'], 1);

            foreach ($stats['states'] as &$state) {
                $state['avg_rating'] = round($state['total_rating'] / $state['count'], 1);
                $state['avg_completion'] = round($state['total_completion'] / $state['count'], 1);

                foreach ($state['cities'] as &$city) {
                    $city['avg_rating'] = round($city['total_rating'] / $city['count'], 1);
                    $city['avg_completion'] = round($city['total_completion'] / $city['count'], 1);

                    foreach ($city['areas'] as &$area) {
                        $area['avg_rating'] = round($area['total_rating'] / $area['count'], 1);
                        $area['avg_completion'] = round($area['total_completion'] / $area['count'], 1);
                    }
                }
            }
        }

        return $stats;
    }

    private function calculateCompletionPercentage($providerId)
    {
        $verifications = $this->model->getAllVerfications($providerId);
        $verificationArray = (array) $verifications;

        $verificationFields = [
            'email_verified',
            'mobile_verified',
            'identity_proof_verified',
            'address_proof_verified',
            'police_verification_verified',
            'post_card_verified',
            'walking_verified',
            'profile_picture_verified',
            'call_verification',
            'training_verified',
            'grooming_verified',
            'boarding_verified',
            'aadhaar_card_no',
            'upi_id'
        ];

        $totalVerifications = count($verificationFields);
        $completedVerifications = 0;

        foreach ($verificationFields as $field) {
            if (!empty($verificationArray[$field])) {
                $completedVerifications++;
            }
        }

        return ($totalVerifications > 0) ? round(($completedVerifications / $totalVerifications) * 100, 1) : 0;
    }

    public function missedWalksReports()
    {
        $data['walks'] = $this->bookingModel->getUntrackedWalks();
        return $this->loadView('admin/bookings/missed_walks_report', $data);
    }

    public function updateReason()
    {
        $trackId = $this->request->getPost('track_id');
        $reason = $this->request->getPost('reason');
        $this->bookingModel->updateUntrackReason($trackId, $reason);

        return $this->response->setJSON([
            'status' => true,
            'message' => 'Reason updated successfully',
        ]);
    }

    public function getBookingsData($status)
    {
        ob_start();

        $request = service('request');
        $draw = $request->getPost('draw');
        $start = $request->getPost('start') ?? 0;
        $length = $request->getPost('length') ?? 10;
        $searchValue = $request->getPost('search')['value'] ?? '';
        $orderColumn = $request->getPost('order')[0]['column'] ?? 0;
        $orderDirection = $request->getPost('order')[0]['dir'] ?? 'desc';
        $serviceType = $request->getPost('service_type');
        $columns = [
            'updated_at',
            'id',
            'user_name',
            'user_phone',
            'pet_name',
            'breed',
            'service_name',
            'bid_amount',
            'state'
        ];

        $orderBy = $columns[$orderColumn] ?? 'updated_at';

        // Route to appropriate method based on status
        if ($status == 'Confirmed') {
            $result = $this->bookingModel->getBookingsServerSide($status, $start, $length, $searchValue, $orderBy, $orderDirection);
        } elseif ($status == 'halted') {
            $result = $this->getHaltedBookingsPaginated($start, $length, $searchValue, $orderBy, $orderDirection);
        } elseif ($status == 'cancelled') {
            $result = $this->getCancelledBookingsPaginated($start, $length, $searchValue, $orderBy, $orderDirection);
        } elseif ($status == 'deleted') {
            $result = $this->getDeletedBookingsPaginated($start, $length, $searchValue, $orderBy, $orderDirection);
        } else {
            $result = $this->getCompletedBookingsPaginated($start, $length, $searchValue, $orderBy, $orderDirection);
        }

        // Process data for display
        $processedData = [];
        $counter = $start + 1;

        foreach ($result['data'] as $booking) {
            // Add provider quotes if applicable
            if (isset($booking->provider_id)) {
                $booking->totalQuotes = $this->bookingModel->getOtherQuotes($booking->id, $booking->provider_id, $booking->service_id);
            }

            // Determine status text
            $status_text = $booking->status ?? '';
            if ($booking->status == 'Confirmed') {
                $status_text = 'In Progress';
            } elseif ($booking->status == 'Completed') {
                $status_text = 'Completed';
            }

            $row = [
                'DT_RowId' => 'row_' . $booking->id,
                'id' => $booking->id,
                'updated_at' => $booking->updated_at ?? '--',
                'sno' => $counter++,
                'user_name' => $booking->user_name ?? '--',
                'user_phone' => $booking->user_phone ?? '--',
                'pet_name' => $booking->pet_name ?? '--',
                'breed' => $booking->breed ?? '--',
                'provider_id' => $booking->provider_id ?? '',
                'price' => $booking->bid_amount ?? $booking->total_price ?? '--',
                'status_text' => $status_text ?? '',
                'provider_name' => $booking->provider_name ?? '--',
                'provider_phone' => $booking->provider_phone ?? '--',
                'service_start_date' => $booking->service_start_date ?? '--',
                'service_end_date' => $booking->service_end_date ?? '--',
                'service_date' => $booking->service_start_date ?? '--',
                'totalQuotes' => $booking->totalQuotes ?? 0,
                'comment' => $booking->comment ?? '',
                'cancel_reason' => $booking->cancel_reason ?? '',
                'user_withdrawal_amount' => $booking->user_withdrawal_amount ?? '--',
                'created_at' => (!empty($booking->created_at) && $booking->created_at !== '0000-00-00 00:00:00') ? utcToIst($booking->created_at, 'Y-m-d H:i:s') : ($booking->created_at ?? '--'),
                'created_date' => (!empty($booking->created_at) && $booking->created_at !== '0000-00-00 00:00:00') ? utcToIst($booking->created_at, 'd M Y') : '--',
                'confirmed_at' => (!empty($booking->confirmed_at) && $booking->confirmed_at !== '0000-00-00 00:00:00') ? date('Y-m-d H:i:s', strtotime($booking->confirmed_at)) : '--',
                'confirmed_date' => (!empty($booking->confirmed_at) && $booking->confirmed_at !== '0000-00-00 00:00:00') ? date('d M Y', strtotime($booking->confirmed_at)) : '--',
                'deleted_at' => $booking->deleted_at ?? '--',
                'deleted_by' => $booking->deleted_by ?? 'User',
                'service_type' => $booking->service_type ?? 'walking',
                'service_name' => $booking->service_name ?? ucfirst($booking->service_type ?? 'walking'),
                'service_frequency' => $booking->service_frequency ?? '',
                'walk_duration' => $booking->walk_duration ?? '',
                'service_days' => $booking->service_days ?? '',
                'preferable_time' => $booking->preferable_time ?? ''
            ];

            $processedData[] = $row;
        }

        ob_clean();

        return $this->response->setJSON([
            'success' => true,
            'draw' => intval($draw),
            'recordsTotal' => intval($result['total']),
            'recordsFiltered' => intval($result['filtered']),
            'data' => $processedData
        ]);
    }

    private function getHaltedBookingsPaginated($start, $length, $search, $orderBy, $orderDir)
    {
        // Initialize variables
        $seen = [];
        $filtered = [];

        // Get all halted bookings (this should ideally be optimized at DB level)
        $bookings = $this->bookingModel->getHaltedWalkingBookings();

        // Apply deduplication first
        foreach ($bookings as $booking) {
            $number = trim(strtolower($booking->user_phone ?? ''));
            $pet = trim(strtolower($booking->pet_name ?? ''));
            $service = trim(strtolower($booking->service_name ?? ''));

            $baseKey = "{$number}_{$pet}";
            $comboKey = "{$baseKey}_{$service}";

            // Allow unique combination (number, pet, service_type)
            if (!isset($seen[$comboKey])) {
                $seen[$comboKey] = true;
                $filtered[] = $booking;
            }
        }

        // Get total after deduplication
        $total = count($filtered);

        // Apply search filter
        if (!empty($search)) {
            $filtered = array_filter($filtered, function ($booking) use ($search) {
                return stripos($booking->user_name, $search) !== false ||
                    stripos($booking->user_phone, $search) !== false ||
                    stripos($booking->service_name, $search) !== false;
            });
        }

        // Get filtered count
        $filteredCount = count($filtered);

        // Apply sorting
        usort($filtered, function ($a, $b) use ($orderBy, $orderDir) {
            $aValue = $a->{$orderBy} ?? '';
            $bValue = $b->{$orderBy} ?? '';

            if ($orderDir === 'desc') {
                return $bValue <=> $aValue;
            }
            return $aValue <=> $bValue;
        });

        // Apply pagination to FILTERED array
        $paginatedData = array_slice($filtered, $start, $length);

        return [
            'total' => $total,
            'filtered' => $filteredCount,
            'data' => $paginatedData
        ];
    }

    private function getCancelledBookingsPaginated($start, $length, $search, $orderBy, $orderDir)
    {
        $bookings = $this->bookingModel->getCancelledBookings('Cancelled');

        // Get total count
        $total = count($bookings);

        // Apply search filter
        if (!empty($search)) {
            $bookings = array_filter($bookings, function ($booking) use ($search) {
                return stripos($booking->user_name, $search) !== false ||
                    stripos($booking->user_phone, $search) !== false ||
                    stripos($booking->provider_name, $search) !== false;
            });
        }

        // Get filtered count
        $filtered = count($bookings);

        // Apply sorting
        usort($bookings, function ($a, $b) use ($orderBy, $orderDir) {
            $aValue = $a->{$orderBy} ?? '';
            $bValue = $b->{$orderBy} ?? '';

            if ($orderDir === 'desc') {
                return $bValue <=> $aValue;
            }
            return $aValue <=> $bValue;
        });

        // Apply pagination
        $paginatedData = array_slice($bookings, $start, $length);

        return [
            'total' => $total,
            'filtered' => $filtered,
            'data' => $paginatedData
        ];
    }

    private function getDeletedBookingsPaginated($start, $length, $search, $orderBy, $orderDir)
    {
        $bookings = $this->bookingModel->getDeletedBookings('deleted');

        // Get total count
        $total = count($bookings);

        // Apply search filter
        if (!empty($search)) {
            $bookings = array_filter($bookings, function ($booking) use ($search) {
                return stripos($booking->user_name, $search) !== false ||
                    stripos($booking->user_phone, $search) !== false;
            });
        }

        // Get filtered count
        $filtered = count($bookings);

        // Apply sorting
        usort($bookings, function ($a, $b) use ($orderBy, $orderDir) {
            $aValue = $a->{$orderBy} ?? '';
            $bValue = $b->{$orderBy} ?? '';

            if ($orderDir === 'desc') {
                return $bValue <=> $aValue;
            }
            return $aValue <=> $bValue;
        });

        // Apply pagination
        $paginatedData = array_slice($bookings, $start, $length);

        return [
            'total' => $total,
            'filtered' => $filtered,
            'data' => $paginatedData
        ];
    }

    private function getCompletedBookingsPaginated($start, $length, $search, $orderBy, $orderDir)
    {
        $bookings = $this->bookingModel->getCompletedBookings();

        // Get total count
        $total = count($bookings);

        // Apply search filter
        if (!empty($search)) {
            $bookings = array_filter($bookings, function ($booking) use ($search) {
                return stripos($booking->user_name, $search) !== false ||
                    stripos($booking->user_phone, $search) !== false ||
                    stripos($booking->provider_name, $search) !== false;
            });
        }

        // Get filtered count
        $filtered = count($bookings);

        // Apply sorting
        usort($bookings, function ($a, $b) use ($orderBy, $orderDir) {
            $aValue = $a->{$orderBy} ?? '';
            $bValue = $b->{$orderBy} ?? '';

            if ($orderDir === 'desc') {
                return $bValue <=> $aValue;
            }
            return $aValue <=> $bValue;
        });

        // Apply pagination
        $paginatedData = array_slice($bookings, $start, $length);

        return [
            'total' => $total,
            'filtered' => $filtered,
            'data' => $paginatedData
        ];
    }


    public function getNearbyProviders($bookingId)
    {
        $booking = $this->bookingModel->getBookingById($bookingId);

        if (!$booking) {
            return $this->response->setJSON(['error' => 'Booking not found']);
        }

        $lat = $booking->booking_latitude ?? null;
        $lon = $booking->booking_longitude ?? null;

        if (empty($lat) || empty($lon) || !is_numeric($lat) || !is_numeric($lon) || ((float)$lat == 0.0 && (float)$lon == 0.0)) {
            return $this->response->setJSON([
                'providers' => [],
                'booking'   => $booking,
                'message'   => 'Booking address does not have valid coordinates to locate nearby providers.'
            ]);
        }

        // Batch fetch all provider data at once
        $nearbyProviders = $this->bookingModel->getNearbyProvidersByService(
            $booking->service_id,
            $lat,
            $lon,
            50
        );

        if (empty($nearbyProviders)) {
            return $this->response->setJSON([
                'providers' => [],
                'booking' => $booking
            ]);
        }

        // Get all provider IDs for batch processing
        $providerIds = array_column($nearbyProviders, 'provider_id');

        // Batch fetch ratings for all providers
        $ratings = $this->bookingModel->getAverageRatingsBatch($providerIds);

        // Batch fetch verifications for all providers
        $allVerifications = $this->bookingModel->getAllVerificationsBatch($providerIds);

        $verificationFields = [
            'email_verified',
            'mobile_verified',
            'identity_proof_verified',
            'address_proof_verified',
            'police_verification_verified',
            'post_card_verified',
            'walking_verified',
            'profile_picture_verified',
            'call_verification',
            'training_verified',
            'grooming_verified',
            'boarding_verified',
        ];

        $totalVerifications = count($verificationFields);

        foreach ($nearbyProviders as $provider) {
            // Set rating from batch results
            $provider->rating = $ratings[$provider->provider_id] ?? 0;

            // Get verifications from batch results
            $verificationArray = (array) ($allVerifications[$provider->provider_id] ?? []);

            $completedVerifications = 0;
            foreach ($verificationFields as $field) {
                if (!empty($verificationArray[$field])) {
                    $completedVerifications++;
                }
            }

            $provider->completionPercentage = ($totalVerifications > 0)
                ? round(($completedVerifications / $totalVerifications) * 100, 1)
                : 0;
        }

        return $this->response->setJSON([
            'providers' => $nearbyProviders,
            'booking' => $booking
        ]);
    }

    /**
     * Notify nearby providers about a booking request
     */
    public function notifyNearbyProviders()
    {
        $bookingId   = $this->request->getPost('booking_id');
        $providerIds = $this->request->getPost('provider_ids');
        $queueOnly   = $this->request->getPost('queue_only');

        if (empty($bookingId) || empty($providerIds)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Booking ID and at least one provider must be selected.',
            ]);
        }

        if (is_string($providerIds)) {
            $decoded = json_decode($providerIds, true);
            $providerIds = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
                ? $decoded
                : explode(',', $providerIds);
        }
        $providerIds = array_values(array_filter(array_map('trim', (array) $providerIds)));

        if (empty($providerIds)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'No valid provider IDs specified.',
            ]);
        }

        $booking = $this->bookingModel->getBookingById($bookingId);
        $serviceName = 'Service';
        if ($booking && isset($booking->service_id)) {
            switch ((string) $booking->service_id) {
                case '1':
                    $serviceName = 'Boarding';
                    break;
                case '2':
                    $serviceName = 'Grooming';
                    break;
                case '3':
                    $serviceName = 'Training';
                    break;
                case '4':
                    $serviceName = 'Walking';
                    break;
                case '6':
                    $serviceName = 'Sitting';
                    break;
            }
        }

        $db = \Config\Database::connect();
        $providers = $db->table('service_providers')
            ->select('id, name, phone, device_token')
            ->whereIn('id', $providerIds)
            ->get()->getResult();

        if (empty($providers)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Selected providers were not found in the database.',
            ]);
        }

        $isQueue = ($queueOnly === '1' || $queueOnly === 1 || $queueOnly === true || $queueOnly === 'true' || $queueOnly === 'on');
        $title = "New job alert - {$serviceName}";
        $body = "A new {$serviceName} request is available near you. Submit your quote now!";

        $logModel = new \App\Models\NotificationLogModel();
        $pushNotify = new PushNotify();

        $sentCount = 0;
        $failCount = 0;
        $tokens = [];
        $providerByToken = [];

        $hasQueueProviderId = $db->fieldExists('provider_id', 'notification_queue');
        $hasQueueBookingId  = $db->fieldExists('booking_id', 'notification_queue');

        foreach ($providers as $provider) {
            $token = trim($provider->device_token ?? '');
            $hasToken = !empty($token) && $token !== 'default_token';

            if ($isQueue) {
                if ($hasToken) {
                    $queueData = [
                        'tokens'       => json_encode([$token]),
                        'title'        => $title,
                        'message'      => $body,
                        'priority'     => 'high',
                        'status'       => 'pending',
                        'scheduled_at' => date('Y-m-d H:i:s'),
                        'attempts'     => 0,
                        'created_at'   => date('Y-m-d H:i:s'),
                        'updated_at'   => date('Y-m-d H:i:s'),
                    ];

                    if ($hasQueueProviderId) {
                        $queueData['provider_id'] = $provider->id;
                    }
                    if ($hasQueueBookingId) {
                        $queueData['booking_id'] = $bookingId;
                    }

                    $db->table('notification_queue')->insert($queueData);
                }

                $logModel->createLog([
                    'provider_id'   => $provider->id,
                    'user_type'     => 'provider',
                    'channel'       => 'push',
                    'title'         => $title,
                    'body'          => $body,
                    'status'        => $hasToken ? 'queued' : 'failed',
                    'error_message' => $hasToken ? null : 'Missing device push token',
                    'device_token'  => $hasToken ? $token : null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);

                if ($hasToken) {
                    $sentCount++;
                } else {
                    $failCount++;
                }
            } else {
                if (!$hasToken) {
                    $failCount++;
                    $logModel->createLog([
                        'provider_id'   => $provider->id,
                        'user_type'     => 'provider',
                        'channel'       => 'push',
                        'title'         => $title,
                        'body'          => $body,
                        'status'        => 'failed',
                        'error_message' => 'Missing device push token',
                        'device_token'  => null,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ]);
                    continue;
                }

                $tokens[] = $token;
                $providerByToken[$token] = $provider;
            }
        }

        if (!$isQueue && !empty($tokens)) {
            $results = $pushNotify->notifyMultipleParallel($tokens, $title, $body);

            foreach ($results as $res) {
                $tok = $res['token'] ?? '';
                $p = $providerByToken[$tok] ?? null;
                $isSuccess = ($res['status'] === 'sent');

                if ($isSuccess) {
                    $sentCount++;
                } else {
                    $failCount++;
                }

                $logModel->createLog([
                    'provider_id'   => $p ? $p->id : null,
                    'user_type'     => 'provider',
                    'channel'       => 'push',
                    'title'         => $title,
                    'body'          => $body,
                    'status'        => $isSuccess ? 'sent' : 'failed',
                    'error_message' => $isSuccess ? null : ($res['error'] ?? 'FCM dispatch failed'),
                    'device_token'  => $tok,
                    'sent_at'       => $isSuccess ? date('Y-m-d H:i:s') : null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return $this->response->setJSON([
            'status'     => true,
            'is_queue'   => $isQueue,
            'message'    => $isQueue
                ? "{$sentCount} notification(s) queued for booking #{$bookingId}."
                : "{$sentCount} notification(s) sent successfully" . ($failCount > 0 ? " ({$failCount} failed)" : "") . ".",
            'sent_count' => $sentCount,
            'fail_count' => $failCount,
        ]);
    }

    /**
     * Send bulk notifications to providers and/or clients for selected halted bookings
     */
    public function sendBulkNotifications()
    {
        $bookingIds  = $this->request->getPost('booking_ids');
        $targetAudience = $this->request->getPost('target_audience') ?: 'clients'; // 'clients', 'providers', 'both'
        $customTitle = trim($this->request->getPost('title') ?? '');
        $customMessage = trim($this->request->getPost('message') ?? '');
        $radiusKm = (int) ($this->request->getPost('radius_km') ?? 25);
        if ($radiusKm <= 0) $radiusKm = 25;

        if (empty($bookingIds)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Please select at least one halted booking.'
            ]);
        }

        if (is_string($bookingIds)) {
            $decoded = json_decode($bookingIds, true);
            $bookingIds = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
                ? $decoded
                : explode(',', $bookingIds);
        }
        $bookingIds = array_values(array_unique(array_filter(array_map('trim', (array) $bookingIds))));

        if (empty($bookingIds)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'No valid bookings selected.'
            ]);
        }

        $pushNotify = new PushNotify();
        $logModel = new \App\Models\NotificationLogModel();
        $db = \Config\Database::connect();

        $providerTokensMap = []; // token => ['provider_id' => ..., 'title' => ..., 'body' => ...]
        $clientTokensMap   = []; // token => ['user_id' => ..., 'title' => ..., 'body' => ...]

        $processedBookingsCount = 0;
        $noTokenCount = 0;

        foreach ($bookingIds as $bookingId) {
            $booking = $this->bookingModel->getBookingById($bookingId);
            if (!$booking) continue;

            $processedBookingsCount++;
            $serviceName = 'Service';
            if (isset($booking->service_id)) {
                switch ((string) $booking->service_id) {
                    case '1':
                        $serviceName = 'Boarding';
                        break;
                    case '2':
                        $serviceName = 'Grooming';
                        break;
                    case '3':
                        $serviceName = 'Training';
                        break;
                    case '4':
                        $serviceName = 'Walking';
                        break;
                    case '6':
                        $serviceName = 'Sitting';
                        break;
                }
            }

            // 1. Notify Nearby Service Providers
            if ($targetAudience === 'providers' || $targetAudience === 'both') {
                $nearbyProviders = [];
                if (!empty($booking->booking_latitude) && !empty($booking->booking_longitude)) {
                    $nearbyProviders = $this->bookingModel->getNearbyProvidersByService(
                        $booking->service_id,
                        $booking->booking_latitude,
                        $booking->booking_longitude,
                        $radiusKm
                    );
                }

                $pTitle = !empty($customTitle) ? $customTitle : "Reactivate Booking - {$serviceName}";
                $pBody  = !empty($customMessage) ? $customMessage : "A service request in your area is currently awaiting confirmation. Open the Petsfolio app to reactivate your booking and take action now.";

                if (!empty($nearbyProviders)) {
                    foreach ($nearbyProviders as $provider) {
                        $tok = trim($provider->device_token ?? '');
                        if (!empty($tok) && $tok !== 'default_token') {
                            if (!isset($providerTokensMap[$tok])) {
                                $providerTokensMap[$tok] = [
                                    'provider_id' => $provider->provider_id,
                                    'title'       => $pTitle,
                                    'body'        => $pBody,
                                ];
                            }
                        } else {
                            $noTokenCount++;
                            $logModel->createLog([
                                'provider_id'   => $provider->provider_id ?? null,
                                'user_type'     => 'provider',
                                'channel'       => 'push',
                                'title'         => $pTitle,
                                'body'          => $pBody,
                                'status'        => 'failed',
                                'error_message' => 'No active push device token registered on device',
                                'device_token'  => null,
                                'created_at'    => date('Y-m-d H:i:s'),
                            ]);
                        }
                    }
                }
            }

            // 2. Notify Clients / Pet Parents
            if ($targetAudience === 'clients' || $targetAudience === 'both') {
                $clientToken = trim($booking->user_device_token ?? '');
                if (!empty($clientToken) && $clientToken !== 'default_token') {
                    $cTitle = !empty($customTitle) ? $customTitle : "Reactivate Booking - Petsfolio";
                    $cBody  = !empty($customMessage) ? $customMessage : "A service request in your area is currently awaiting confirmation. Open the Petsfolio app to reactivate your booking and take action now.";

                    if (!isset($clientTokensMap[$clientToken])) {
                        $clientTokensMap[$clientToken] = [
                            'user_id' => $booking->user_id ?? null,
                            'title'   => $cTitle,
                            'body'    => $cBody,
                        ];
                    }
                } else {
                    $noTokenCount++;
                    $logModel->createLog([
                        'user_id'       => $booking->user_id ?? null,
                        'user_type'     => 'user',
                        'channel'       => 'push',
                        'title'         => !empty($customTitle) ? $customTitle : "Reactivate Booking - Petsfolio",
                        'body'          => !empty($customMessage) ? $customMessage : "A service request in your area is currently awaiting confirmation. Open the Petsfolio app to reactivate your booking and take action now.",
                        'status'        => 'failed',
                        'error_message' => 'No active push device token registered on device',
                        'device_token'  => null,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        $totalProvidersSent = 0;
        $totalClientsSent   = 0;
        $totalFailed        = 0;

        // Dispatch provider notifications in parallel
        if (!empty($providerTokensMap)) {
            $tokens = array_keys($providerTokensMap);
            // Use first provider message or default
            $firstProv = reset($providerTokensMap);
            $results = $pushNotify->notifyMultipleParallel($tokens, $firstProv['title'], $firstProv['body']);

            foreach ($results as $res) {
                $tok = $res['token'] ?? '';
                $info = $providerTokensMap[$tok] ?? null;
                $isSuccess = ($res['status'] === 'sent');

                if ($isSuccess) {
                    $totalProvidersSent++;
                } else {
                    $totalFailed++;
                }

                $logModel->createLog([
                    'provider_id'   => $info ? $info['provider_id'] : null,
                    'user_type'     => 'provider',
                    'channel'       => 'push',
                    'title'         => $info['title'] ?? 'Job Notification',
                    'body'          => $info['body'] ?? 'Job Notification Body',
                    'status'        => $isSuccess ? 'sent' : 'failed',
                    'error_message' => $isSuccess ? null : ($res['error'] ?? 'FCM dispatch failed'),
                    'device_token'  => $tok,
                    'sent_at'       => $isSuccess ? date('Y-m-d H:i:s') : null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }

        // Dispatch client notifications in parallel
        if (!empty($clientTokensMap)) {
            $cTokens = array_keys($clientTokensMap);
            $firstCli = reset($clientTokensMap);
            $cResults = $pushNotify->notifyMultipleParallel($cTokens, $firstCli['title'], $firstCli['body']);

            foreach ($cResults as $res) {
                $tok = $res['token'] ?? '';
                $info = $clientTokensMap[$tok] ?? null;
                $isSuccess = ($res['status'] === 'sent');

                if ($isSuccess) {
                    $totalClientsSent++;
                } else {
                    $totalFailed++;
                }

                $logModel->createLog([
                    'user_id'       => $info ? $info['user_id'] : null,
                    'user_type'     => 'user',
                    'channel'       => 'push',
                    'title'         => $info['title'] ?? 'Booking Update',
                    'body'          => $info['body'] ?? 'Booking Update Body',
                    'status'        => $isSuccess ? 'sent' : 'failed',
                    'error_message' => $isSuccess ? null : ($res['error'] ?? 'FCM dispatch failed'),
                    'device_token'  => $tok,
                    'sent_at'       => $isSuccess ? date('Y-m-d H:i:s') : null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $totalSent = $totalProvidersSent + $totalClientsSent;

        if ($totalSent === 0 && $totalFailed === 0) {
            $msg = ($targetAudience === 'clients')
                ? "No active device push tokens found for the clients of the selected {$processedBookingsCount} booking(s). The pet parents might not have active push notifications registered in the mobile app."
                : "No active device push tokens found for the selected bookings or nearby providers within {$radiusKm}km.";
            return $this->response->setJSON([
                'status'  => false,
                'message' => $msg,
            ]);
        }

        $parts = [];
        if ($totalProvidersSent > 0) $parts[] = "{$totalProvidersSent} provider(s)";
        if ($totalClientsSent > 0)   $parts[] = "{$totalClientsSent} client(s)";
        $sentStr = implode(' and ', $parts);

        $skippedNote = ($noTokenCount > 0 && $targetAudience === 'clients')
            ? " ({$noTokenCount} booking(s) skipped due to missing device push token)"
            : "";

        return $this->response->setJSON([
            'status'         => true,
            'message'        => "Bulk notifications successfully sent to {$sentStr} across {$processedBookingsCount} halted booking(s){$skippedNote}" . ($totalFailed > 0 ? " ({$totalFailed} failed)" : "") . ".",
            'providers_sent' => $totalProvidersSent,
            'clients_sent'   => $totalClientsSent,
            'failed'         => $totalFailed,
            'bookings_count' => $processedBookingsCount,
        ]);
    }

    public function deleteQuotation($quotation_id = null)
    {
        if (empty($quotation_id)) {
            $quotation_id = $this->request->getPost('id');
        }

        if (empty($quotation_id)) {
            return $this->response->setJSON(['status' => false, 'message' => 'Quotation ID is required.']);
        }

        $quotation = $this->quotationModel->getQuotation($quotation_id);

        if (!$quotation) {
            return $this->response->setJSON(['status' => false, 'message' => 'Quotation not found.']);
        }

        $deleted = $this->quotationModel->deleteQuotation($quotation->provider_id, $quotation_id);

        if ($deleted) {
            return $this->response->setJSON(['status' => true, 'message' => 'Quotation deleted successfully.']);
        }

        return $this->response->setJSON(['status' => false, 'message' => 'Failed to delete quotation.']);
    }
}
