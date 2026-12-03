<?php

namespace App\Controllers\admin;

use App\Controllers\BaseController;
use App\Libraries\PushNotify;
use App\Models\ServiceModel;
use Exception;
use Throwable;

class ServiceController extends BaseController
{
  protected $serviceModel;
  public function __construct()
  {
    $this->serviceModel = new ServiceModel();
  }
  public function index()
  {
    $data['title']    = 'Services';
    $data['services'] = $this->serviceModel->getServices();
    return $this->loadView('admin/services/services', $data);
  }
  public function packages()
  {
    $data['title']    = 'Packages';
    $data['packages'] = $this->serviceModel->getPackages();
    return $this->loadView('admin/services/packages', $data);
  }
  public function walkingAddons()
  {
    $type = $this->request->getGet('type');

    if ($type == 'grooming') {
      $data['service_id'] = '2';
    } else if ($type == 'walking') {
      $data['service_id'] = '4';
    } else if ($type == 'boarding') {
      $data['service_id'] = '1';
    } else {
      $data['service_id'] = '3';
    }

    $data['type']   = $type;
    $data['title']  = '';
    $data['addons'] = $this->serviceModel->getServiceAddons($data['service_id']);
    return $this->loadView('admin/services/walking-addons', $data);
  }
  public function walkingPackages()
  {
    $type = $this->request->getGet('type');

    if ($type == 'grooming') {
      $data['service_id'] = '2';
    } else if ($type == 'walking') {
      $data['service_id'] = '4';
    } else if ($type == 'boarding') {
      $data['service_id'] = '1';
    } else {
      $data['service_id'] = '3';
    }

    $data['type'] = $type;

    $data['title']    = '';
    $data['packages'] = $this->serviceModel->getServicePackages($data['service_id']);
    return $this->loadView('admin/services/walking-packages', $data);
  }
  public function updateAddon()
  {

    $id     = $this->request->getPost('addonId');
    $name   = $this->request->getPost('addonName');
    $price  = $this->request->getPost('addonPrice');
    $status = $this->request->getPost('status');
    $result = $this->serviceModel->updateAddon($id, $name, $price, $status);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => 'Addon updated successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to update addon']);
    }
  }
  public function updatePackage()
  {

    $id       = $this->request->getPost('packageId');
    $name     = $this->request->getPost('packageName');
    $price    = $this->request->getPost('price');
    $duration = $this->request->getPost('duration');
    $status   = $this->request->getPost('status');
    $addons   = ($this->request->getPost('addons[]'));
    $addons   = !empty($addons) ? implode(',', $addons) : "[]";
    $result   = $this->serviceModel->updatePackage($id, $name, $price, $status, $addons);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => 'Addon updated successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to update addon']);
    }
  }
  public function addAddon()
  {

    $data = [
      'service_id'              => $this->request->getPost('service_id'),
      'name'                    => $this->request->getPost('addonName'),
      'price'                   => $this->request->getPost('addonPrice'),
      'status'                  => $this->request->getPost('status'),
      'is_included_in_packages' => $this->request->getPost('is_included') ?? 0,
    ];

    $addonId = $this->serviceModel->addAddon($data);

    if ($addonId) {
      $addon = [
        'addon_id'    => $addonId,
        'package_id'  => $this->request->getPost('package_id'),
        'is_included' => $this->request->getPost('is_included') ?? 0,
      ];
      $this->serviceModel->addPackageAddons($addon);
      return $this->response->setJSON(['status' => true, 'message' => 'Addon created successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to create addon']);
    }
  }
  public function addPackage()
  {
    $service_id = $this->request->getPost('service_id');
    $name       = $this->request->getPost('packageName');
    $price      = $this->request->getPost('price');
    $duration   = $this->request->getPost('duration');
    $addons     = ($this->request->getPost('addons[]'));
    $addons     = !empty($addons) ? implode(',', $addons) : "[]";
    $status     = $this->request->getPost('status');
    $result     = $this->serviceModel->addPackage($service_id, $name, $price, $duration, $status, $addons);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => 'Package created successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to create Package']);
    }
  }
  public function updateStatus()
  {
    $id      = $this->request->getPost('id');
    $status  = $this->request->getPost('status');
    $module  = $this->request->getPost('module');
    $queryId = $this->request->getPost('queryId');
    if ($module == 'service_providers') {
      $check = $this->serviceModel->checkProviderJobStatus($id);
      if ($check && $status == 'inactive') {
        return $this->response->setJSON(['status' => false, 'message' => 'This service provider is currently assigned to an active job']);
      }
    }
    $result = $this->serviceModel->updateStatus($id, $status, $module);
    if ($queryId) {
      $this->serviceModel->updateQueryStatus($queryId);
    }
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => ' Status updated successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => ' Failed to update status']);
    }
  }
  public function updateQueryStatus($queryId)
  {
    if ($queryId) {
      $this->serviceModel->updateQueryStatus($queryId);
      return $this->response->setJSON(['status' => true, 'message' => ' Status updated successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => ' Failed to update status']);
    }
  }
  public function deleteAddon()
  {
    $id     = $this->request->getPost('id');
    $result = $this->serviceModel->deleteAddon($id);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => 'Addon deleted successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to delete addon']);
    }
  }
  public function deletePackage()
  {
    $id     = $this->request->getPost('id');
    $result = $this->serviceModel->deletePackage($id);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => 'Package deleted successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to delete package']);
    }
  }
  public function sendNotification()
  {
    $ids        = $this->request->getPost('id');
    $title      = trim((string)($this->request->getPost('title') ?? ''));
    $message    = trim((string)($this->request->getPost('message') ?? ''));
    $module     = trim((string)($this->request->getPost('module') ?? ''));
    $queueOnly  = $this->request->getPost('queue_only');
    $routeName  = $this->request->getPost('route_name');
    $bookingId  = $this->request->getPost('booking_id');

    if (empty($ids) || $title === '' || $message === '') {
      return $this->response->setJSON([
        'status'  => false,
        'message' => 'Please provide valid recipients, title, and message.'
      ]);
    }

    // Determine target recipient type and table
    $moduleLower = strtolower($module);
    $isProvider  = in_array($moduleLower, ['service_providers', 'service_provider', 'provider', 'providers', 'sp'], true);
    $userType    = $isProvider ? 'provider' : 'user';
    $targetTable = $isProvider ? 'service_providers' : 'users';

    // Normalize IDs to an array of integers/strings
    if (is_string($ids)) {
      $decoded = json_decode($ids, true);
      if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $ids = $decoded;
      } else {
        $ids = is_numeric($ids) ? [(int)$ids] : explode(',', $ids);
      }
    }
    if (!is_array($ids)) {
      $ids = [$ids];
    }
    $ids = array_values(array_unique(array_filter(array_map('trim', $ids))));

    if (empty($ids)) {
      return $this->response->setJSON([
        'status'  => false,
        'message' => 'No valid recipient IDs selected.'
      ]);
    }

    $db         = \Config\Database::connect();
    $logModel   = new \App\Models\NotificationLogModel();
    $pushNotify = new PushNotify();

    // Query recipient records in batch
    $recipientMap = [];
    $foundRows = $db->table($targetTable)
      ->select('id, name, phone, device_token')
      ->whereIn('id', $ids)
      ->get()->getResult();

    foreach ($foundRows as $row) {
      $recipientMap[(string)$row->id] = $row;
    }

    $validTokensMap = []; // token => array of recipient objects
    $logsToInsert   = [];
    $errors         = [];
    $noTokenCount   = 0;
    $notFoundCount  = 0;
    $now            = date('Y-m-d H:i:s');

    foreach ($ids as $rawId) {
      $idStr = (string)$rawId;
      $recipId = is_numeric($rawId) ? (int)$rawId : $rawId;

      if (!isset($recipientMap[$idStr])) {
        $notFoundCount++;
        $errors[] = ($isProvider ? "Provider" : "Client") . " #{$rawId} was not found in database.";
        $logsToInsert[] = [
          'user_id'       => ($userType === 'user' ? $recipId : null),
          'provider_id'   => ($userType === 'provider' ? $recipId : null),
          'user_type'     => $userType,
          'booking_id'    => !empty($bookingId) ? (int)$bookingId : null,
          'channel'       => 'push',
          'title'         => $title,
          'body'          => $message,
          'status'        => 'failed',
          'error_message' => 'Recipient record not found in database',
          'device_token'  => null,
          'sent_at'       => null,
          'created_at'    => $now,
        ];
        continue;
      }

      $recipient = $recipientMap[$idStr];
      $token = trim($recipient->device_token ?? '');

      if (!empty($token) && $token !== 'default_token') {
        $validTokensMap[$token][] = $recipient;
      } else {
        $noTokenCount++;
        $dispName = !empty($recipient->name) ? $recipient->name : ($isProvider ? "Provider #{$rawId}" : "Client #{$rawId}");
        $errors[] = "{$dispName}: Missing or inactive device push token";

        $logsToInsert[] = [
          'user_id'       => ($userType === 'user' ? $recipId : null),
          'provider_id'   => ($userType === 'provider' ? $recipId : null),
          'user_type'     => $userType,
          'booking_id'    => !empty($bookingId) ? (int)$bookingId : null,
          'channel'       => 'push',
          'title'         => $title,
          'body'          => $message,
          'status'        => 'failed',
          'error_message' => 'Missing or inactive device push token',
          'device_token'  => (!empty($token) ? $token : null),
          'sent_at'       => null,
          'created_at'    => $now,
        ];
      }
    }

    $isQueue = ($queueOnly === '1' || $queueOnly === 1 || $queueOnly === true || $queueOnly === 'true' || $queueOnly === 'on');
    $tokensList = array_keys($validTokensMap);

    $sentCount   = 0;
    $queuedCount = 0;

    if (!empty($tokensList)) {
      if ($isQueue) {
        // 1. Insert into notification_queue
        $queueData = [
          'tokens'       => json_encode(array_values($tokensList)),
          'title'        => $title,
          'message'      => $message,
          'priority'     => 'high',
          'status'       => 'pending',
          'scheduled_at' => $now,
          'attempts'     => 0,
          'route_name'   => $routeName ?? null,
          'created_at'   => $now,
          'updated_at'   => $now,
        ];

        if ($isProvider && $db->fieldExists('provider_id', 'notification_queue') && count($ids) === 1) {
          $queueData['provider_id'] = reset($ids);
        }
        if (!empty($bookingId) && $db->fieldExists('booking_id', 'notification_queue')) {
          $queueData['booking_id'] = (int)$bookingId;
        }

        $db->table('notification_queue')->insert($queueData);

        // 2. Log queued notification for every recipient with active token
        foreach ($validTokensMap as $tok => $recipGroup) {
          foreach ($recipGroup as $recip) {
            $queuedCount++;
            $logsToInsert[] = [
              'user_id'       => ($userType === 'user' ? (int)$recip->id : null),
              'provider_id'   => ($userType === 'provider' ? (int)$recip->id : null),
              'user_type'     => $userType,
              'booking_id'    => !empty($bookingId) ? (int)$bookingId : null,
              'channel'       => 'push',
              'title'         => $title,
              'body'          => $message,
              'status'        => 'queued',
              'error_message' => null,
              'device_token'  => $tok,
              'sent_at'       => null,
              'created_at'    => $now,
            ];
          }
        }
      } else {
        // Direct Push Dispatch via PushNotify
        if (count($tokensList) === 1) {
          $singleTok = $tokensList[0];
          $res       = $pushNotify->notify($singleTok, $title, $message, $routeName);
          $isSent    = (($res['status_code'] ?? 0) === 200);
          $errMsg    = $isSent ? null : ($res['message'] ?? 'Push notification dispatch failed');

          foreach ($validTokensMap[$singleTok] as $recip) {
            if ($isSent) {
              $sentCount++;
            }
            $logsToInsert[] = [
              'user_id'       => ($userType === 'user' ? (int)$recip->id : null),
              'provider_id'   => ($userType === 'provider' ? (int)$recip->id : null),
              'user_type'     => $userType,
              'booking_id'    => !empty($bookingId) ? (int)$bookingId : null,
              'channel'       => 'push',
              'title'         => $title,
              'body'          => $message,
              'status'        => $isSent ? 'sent' : 'failed',
              'error_message' => $errMsg,
              'device_token'  => $singleTok,
              'sent_at'       => $isSent ? $now : null,
              'created_at'    => $now,
            ];
          }
        } else {
          // Multicast parallel dispatch
          $results = $pushNotify->notifyMultipleParallel($tokensList, $title, $message, $routeName);

          foreach ($results as $res) {
            $tok    = $res['token'] ?? '';
            $isSent = (($res['status'] ?? '') === 'sent');
            $errMsg = $isSent ? null : ($res['error'] ?? 'Push notification dispatch failed');

            if (!empty($tok) && isset($validTokensMap[$tok])) {
              foreach ($validTokensMap[$tok] as $recip) {
                if ($isSent) {
                  $sentCount++;
                }
                $logsToInsert[] = [
                  'user_id'       => ($userType === 'user' ? (int)$recip->id : null),
                  'provider_id'   => ($userType === 'provider' ? (int)$recip->id : null),
                  'user_type'     => $userType,
                  'booking_id'    => !empty($bookingId) ? (int)$bookingId : null,
                  'channel'       => 'push',
                  'title'         => $title,
                  'body'          => $message,
                  'status'        => $isSent ? 'sent' : 'failed',
                  'error_message' => $errMsg,
                  'device_token'  => $tok,
                  'sent_at'       => $isSent ? $now : null,
                  'created_at'    => $now,
                ];
              }
            }
          }
        }
      }
    }

    // Save all logs into notification_logs table (both successes and failures)
    if (!empty($logsToInsert)) {
      $logModel->createBatchLogs($logsToInsert);
    }

    // Also insert into in-app notifications table if available
    if ($db->tableExists('notifications') && !empty($recipientMap)) {
      $inAppRows = [];
      $hasTypeCol     = $db->fieldExists('type', 'notifications');
      $hasUserTypeCol = $db->fieldExists('user_type', 'notifications');
      $hasTitleCol    = $db->fieldExists('title', 'notifications');

      foreach ($recipientMap as $recip) {
        $row = [
          'user_id'    => $recip->id,
          'message'    => $message,
          'created_at' => $now,
        ];
        if ($hasUserTypeCol) {
          $row['user_type'] = $userType;
        }
        if ($hasTitleCol) {
          $row['title'] = $title;
        }
        if ($hasTypeCol) {
          $row['type'] = 'broadcast';
        }
        $inAppRows[] = $row;
      }

      if (!empty($inAppRows)) {
        try {
          $db->table('notifications')->insertBatch($inAppRows);
        } catch (\Throwable $e) {
          log_message('error', 'In-app notifications insert error: ' . $e->getMessage());
        }
      }
    }

    $failedCount = count(array_filter($logsToInsert, fn($l) => ($l['status'] ?? '') === 'failed'));
    $totalCount  = count($ids);
    $logsUrl     = base_url('notification-manager/logs?user_type=' . $userType);

    if ($isQueue && $queuedCount > 0) {
      $msg = "{$queuedCount} of {$totalCount} notification(s) queued for background delivery.";
      if ($failedCount > 0) {
        $msg .= " ({$failedCount} failed due to missing device tokens).";
      }
      return $this->response->setJSON([
        'status'         => true,
        'is_queue'       => true,
        'message'        => $msg,
        'total'          => $totalCount,
        'sent_count'     => $queuedCount,
        'queued_count'   => $queuedCount,
        'delivered_count'=> $queuedCount,
        'failed_count'   => $failedCount,
        'no_token_count' => $noTokenCount,
        'logs_url'       => $logsUrl,
        'errors'         => $errors,
      ]);
    }

    if ($sentCount > 0) {
      $msg = "{$sentCount} of {$totalCount} notification(s) sent successfully.";
      if ($failedCount > 0) {
        $msg .= " ({$failedCount} failed due to missing device tokens or delivery error).";
      }
      return $this->response->setJSON([
        'status'         => true,
        'is_queue'       => false,
        'message'        => $msg,
        'total'          => $totalCount,
        'sent_count'     => $sentCount,
        'queued_count'   => 0,
        'failed_count'   => $failedCount,
        'no_token_count' => $noTokenCount,
        'logs_url'       => $logsUrl,
        'errors'         => $errors,
      ]);
    }

    return $this->response->setJSON([
      'status'         => false,
      'is_queue'       => $isQueue,
      'message'        => "No notifications delivered. All {$totalCount} selected recipient(s) failed or lack active device tokens. Logged in Notification Center.",
      'total'          => $totalCount,
      'sent_count'     => 0,
      'queued_count'   => 0,
      'failed_count'   => $failedCount,
      'no_token_count' => $noTokenCount,
      'logs_url'       => $logsUrl,
      'errors'         => $errors,
    ]);
  }



  public function getUser()
  {
    $id     = $this->request->getPost('id');
    $module = $this->request->getPost('module');
    $result = $this->serviceModel->getUser($id, $module);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'data' => $result]);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'User not found']);
    }
  }

  public function updateUser()
  {
    $id     = $this->request->getPost('id');
    $module = $this->request->getPost('module');

    $data = [
      'name'   => $this->request->getPost('name'),
      'email'  => $this->request->getPost('email'),
      'phone'  => $this->request->getPost('phone'),
      'gender' => $this->request->getPost('gender'),
      'dob'    => $this->request->getPost('dob'),
      'module' => $this->request->getPost('module')
    ];

    if ($module === 'service_providers') {
      $status = $this->request->getPost('status') === 'on' ? 'active' : 'inactive';
    } elseif ($module === 'users') {
      $status = $this->request->getPost('status') === 'on' ? 'active' : 'inactive';
    } else {
      return $this->response->setJSON([
        'status'  => false,
        'message' => 'Invalid module type.'
      ]);
    }
    $data['status'] = $status;
    $result         = $this->serviceModel->updateUser($id, $data);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'data' => $data]);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'User not found']);
    }
  }
  public function deleteUser()
  {
    $id     = $this->request->getPost('id');
    $module = $this->request->getPost('module');
    $result = $this->serviceModel->getUser($id, $module);
    if ($result) {
      $this->serviceModel->deleteUser($id, $module);
      return $this->response->setJSON(['status' => true, 'data' => $result]);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'User not found']);
    }
  }
  public function download()
  {
    $selectedIds = json_decode($this->request->getVar('ids')) ?? [];
    $status = $this->request->getVar('status');

    $date_preset = $this->request->getVar('date_preset');
    $from_date   = $this->request->getVar('from_date');
    $to_date     = $this->request->getVar('to_date');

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
    }

    if (!empty($selectedIds)) {
      $data = $this->serviceModel->getAllUsers($selectedIds, $status, $from_date, $to_date);
    } else {
      $data = $this->serviceModel->getUsers($status, $from_date, $to_date);
    }

    $header = ['id', 'name', 'number', 'email', 'location', 'pets'];

    $this->response->setHeader('Content-Type', 'text/csv');
    $this->response->setHeader('Content-Disposition', 'attachment; filename="clients.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, $header);

    foreach ($data as $row) {
      $row['location'] = $row['addresses'];

      $row['pets'] = $row['pets'] ?? '';

      fputcsv($output, [
        $row['id'],
        $row['name'],
        $row['phone'],
        $row['email'],
        $row['location'],
        $row['pets']
      ]);
    }
    fclose($output);
  }

  public function downloadQuotes()
  {
    $booking_id = $this->request->getGet('id');
    $data       = $this->serviceModel->getWalkingQuotes($booking_id);

    // Define CSV file header
    $header = ['id', 'name', 'number', 'area', 'service'];
    // Set headers for the CSV download
    $this->response->setHeader('Content-Type', 'text/csv');
    $this->response->setHeader('Content-Disposition', 'attachment; filename="bookingQuotations.csv"');

    // Open output stream for writing the CSV data
    $output = fopen('php://output', 'w');

    // Write the CSV header
    fputcsv($output, $header);

    // Write the data to the CSV
    foreach ($data as $row) {
      // Modify the location field to include addresses with new lines
      $row['service'] = 'walking';


      // Write the row to the CSV
      fputcsv($output, $row);
    }

    // Close the output stream
    fclose($output);
  }

  public function downloadProviders()
  {
    $selectedIds = json_decode($this->request->getVar('ids')) ?? [];
    $status = $this->request->getVar('status');

    if (!empty($selectedIds)) {
      $data = $this->serviceModel->getAllProviders($selectedIds, $status);
    } else {
      $data = $this->serviceModel->getProviders();
    }

    // Define CSV file header
    $header = ['name', 'number', 'area', 'city', 'service'];

    // Set headers for the CSV download
    $this->response->setHeader('Content-Type', 'text/csv');
    $this->response->setHeader('Content-Disposition', 'attachment; filename="sp.csv"');
    $this->response->setHeader('Pragma', 'no-cache');
    $this->response->setHeader('Expires', '0');

    // Disable CI output buffering
    ob_end_clean();

    // Open output stream for writing the CSV data
    $output = fopen('php://output', 'w');

    // Write the CSV header
    fputcsv($output, $header);

    // Write the data to the CSV
    foreach ($data as $row) {
      // Add/modify fields as needed
      $row['service'] = 'walking';

      // Ensure order matches header
      // $csvRow = [
      //     $row['name'] ?? '',
      //     $row['number'] ?? '',
      //     $row['area'] ?? '',
      //     $row['city'] ?? '',
      //     $row['service'] ?? ''
      // ];

      fputcsv($output, $row);
    }

    fclose($output);

    // Tell CI that this is the complete response
    return $this->response;
  }

  public function banners()
  {
    $data['title'] = 'Banners';
    $data['banners'] = $this->serviceModel->getBanners();
    $data['services'] = $this->serviceModel->getServices();

    // Standard core app screens
    $data['standardScreens'] = [
      'all'        => ['label' => 'All Screens', 'badge' => 'primary'],
      'home'       => ['label' => 'Home Screen', 'badge' => 'info'],
      'community'  => ['label' => 'Community',   'badge' => 'warning'],
      'bookings'   => ['label' => 'Bookings',    'badge' => 'secondary'],
      'profile'    => ['label' => 'Profile',     'badge' => 'dark'],
    ];

    return $this->loadView('admin/banners', $data);
  }

  public function addBanner()
  {
    if (!$this->request->isAJAX()) {
      return $this->response->setJSON([
        'status' => false,
        'message' => 'Invalid request'
      ]);
    }

    $id = $this->request->getPost('id');
    $uploadPath = ROOTPATH . 'public/uploads/banners/';

    // Create folder if not exists
    if (!is_dir($uploadPath)) {
      mkdir($uploadPath, 0777, true);
    }

    $mediaType = strtolower(trim((string)$this->request->getPost('media_type')));
    if ($mediaType !== 'video') {
      $mediaType = 'image';
    }

    // Process screens selection
    $screensInput = $this->request->getPost('screens');
    if (is_array($screensInput)) {
      $screensClean = array_values(array_filter(array_unique(array_map('trim', $screensInput))));
      if (in_array('all', $screensClean) || empty($screensClean)) {
        $screenStr = 'all';
      } else {
        $screenStr = implode(',', $screensClean);
      }
    } else {
      $screenStr = trim((string)($this->request->getPost('screen') ?: 'all'));
    }
    if (empty($screenStr)) {
      $screenStr = 'all';
    }

    $showPopup = $this->request->getPost('show_popup');
    $showPopupVal = ($showPopup === '1' || $showPopup === 1 || $showPopup === 'yes') ? '1' : '0';

    $data = [
      'media_type' => $mediaType,
      'screen'     => $screenStr,
      'video_url'  => trim((string)$this->request->getPost('video_url')),
      'show_popup' => $showPopupVal,
      'popup_link' => trim((string)$this->request->getPost('popup_link')),
    ];

    $db = \Config\Database::connect();
    $existingBanner = null;
    if ($id) {
      $existingBanner = $db->table('banners')->where('id', $id)->get()->getRow();
    }

    // Handle Banner Image / Video Poster
    $bannerImage = $this->request->getFile('banner_image');
    if ($bannerImage && $bannerImage->isValid() && !$bannerImage->hasMoved()) {
      $bannerImageName = $bannerImage->getRandomName();
      $bannerImage->move($uploadPath, $bannerImageName);
      $data['banner_image'] = $bannerImageName;

      // Clean old image on replace
      if ($existingBanner && !empty($existingBanner->banner_image) && file_exists($uploadPath . $existingBanner->banner_image)) {
        @unlink($uploadPath . $existingBanner->banner_image);
      }
    }

    // Handle Banner Video file
    $bannerVideo = $this->request->getFile('banner_video');
    if ($bannerVideo && $bannerVideo->isValid() && !$bannerVideo->hasMoved()) {
      $ext = strtolower($bannerVideo->getClientExtension());
      $allowedVideoExts = ['mp4', 'webm', 'ogg', 'mov', 'mkv'];
      if (!in_array($ext, $allowedVideoExts)) {
        return $this->response->setJSON([
          'status' => false,
          'message' => 'Invalid video format. Allowed formats: ' . implode(', ', $allowedVideoExts)
        ]);
      }

      $bannerVideoName = $bannerVideo->getRandomName();
      $bannerVideo->move($uploadPath, $bannerVideoName);
      $data['banner_video'] = $bannerVideoName;

      // Clean old video on replace
      if ($existingBanner && !empty($existingBanner->banner_video) && file_exists($uploadPath . $existingBanner->banner_video)) {
        @unlink($uploadPath . $existingBanner->banner_video);
      }
    }

    // Handle Popup Image
    $popupImage = $this->request->getFile('popup_image');
    if ($popupImage && $popupImage->isValid() && !$popupImage->hasMoved()) {
      $popupImageName = $popupImage->getRandomName();
      $popupImage->move($uploadPath, $popupImageName);
      $data['popup_image'] = $popupImageName;

      if ($existingBanner && !empty($existingBanner->popup_image) && file_exists($uploadPath . $existingBanner->popup_image)) {
        @unlink($uploadPath . $existingBanner->popup_image);
      }
    }

    // Validation for new banners
    if (!$id) {
      if ($mediaType === 'image' && empty($data['banner_image'])) {
        return $this->response->setJSON([
          'status' => false,
          'message' => 'Please upload a banner image.'
        ]);
      }
      if ($mediaType === 'video' && empty($data['banner_video']) && empty($data['video_url'])) {
        return $this->response->setJSON([
          'status' => false,
          'message' => 'Please upload a video file or provide a video URL.'
        ]);
      }

      $data['is_active']  = 1;
      $data['created_at'] = date('Y-m-d H:i:s');
      $db->table('banners')->insert($data);
      $status = $db->affectedRows() > 0;
      $message = $status ? 'Banner created successfully' : 'Failed to create banner';
    } else {
      $data['updated_at'] = date('Y-m-d H:i:s');
      $db->table('banners')->where('id', $id)->update($data);
      $status = true;
      $message = 'Banner updated successfully';
    }

    return $this->response->setJSON([
      'status' => $status,
      'message' => $message
    ]);
  }

  public function deleteBanner()
  {
    $id = $this->request->getPost('id') ?: $this->request->getVar('id');
    if (!$id) {
      return $this->response->setJSON(['status' => false, 'message' => 'Banner ID is required']);
    }

    $banner = $this->serviceModel->getBannerById($id);
    $result = $this->serviceModel->deleteBanner($id);

    if ($result) {
      // Clean up files from storage
      $uploadPath = ROOTPATH . 'public/uploads/banners/';
      if ($banner) {
        if (!empty($banner->banner_image) && file_exists($uploadPath . $banner->banner_image)) {
          @unlink($uploadPath . $banner->banner_image);
        }
        if (!empty($banner->banner_video) && file_exists($uploadPath . $banner->banner_video)) {
          @unlink($uploadPath . $banner->banner_video);
        }
        if (!empty($banner->popup_image) && file_exists($uploadPath . $banner->popup_image)) {
          @unlink($uploadPath . $banner->popup_image);
        }
      }

      return $this->response->setJSON(['status' => true, 'message' => 'Banner deleted successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to delete banner']);
    }
  }

  public function updateBannerStatus()
  {
    $id = $this->request->getPost('id');
    $status = $this->request->getPost('status');
    $result = $this->serviceModel->updateBannerStatus($id, $status);
    if ($result) {
      return $this->response->setJSON(['status' => true, 'message' => 'Status updated successfully']);
    } else {
      return $this->response->setJSON(['status' => false, 'message' => 'Failed to update status']);
    }
  }
  public function events()
  {
    try {
      $url = 'https://www.petsfolio.com/in/test.php';
      $ch  = curl_init($url);

      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

      $response = curl_exec($ch);

      if (curl_errno($ch)) {
        throw new Exception('cURL error: ' . curl_error($ch));
      }

      curl_close($ch);

      $data = json_decode($response);
      if ($data === null) {
        throw new Exception("Failed to decode JSON response.");
      }
      foreach ($data as $post) {

        $post->post_content = strip_tags($post->post_content);

        $post->post_url = 'https://www.petsfolio.com/in/events/' . $post->post_name;
        $content        = preg_replace(['/(\xC2\xA0)/', '/&amp;/'], [' ', ' & '], $post->post_content);

        preg_match('/Address\s*:-\s*(.*?)\r\n/', $content, $addressMatch);
        $post->address = isset($addressMatch[1]) ? trim($addressMatch[1]) : '';

        if (preg_match('/Date(?:\s*&\s*time)?\s*:-\s*(.*?)(?:\r\n|\n|$)/i', $content, $dateMatch)) {
          $post->dateTime = isset($dateMatch[1]) ? trim($dateMatch[1]) : '';
        } else {
          $post->dateTime = '';
        }

        preg_match('/website\s*:-\s*(https?:\/\/[^\s\r\n]+)/i', $content, $websiteMatch);
        $post->website = isset($websiteMatch[1]) ? trim($websiteMatch[1]) : '';
      }
      $data['events'] = array_values($data);
      // $data['users'] = [];

      return $this->loadView('admin/events', $data);
    } catch (Exception $e) {
      return $this->response->setStatusCode(500)->setJSON('Error fetching events: ' . $e->getMessage());
    }
  }
}
