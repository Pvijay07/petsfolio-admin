<?php

namespace App\Controllers\admin;

use App\Controllers\BaseController;

class UserController extends BaseController
{
  protected $userModel;
  protected $db;
  public function __construct()
  {
    $this->userModel = model('User');
    helper('Common_helper');
  }
  public function index()
  {
    $status = $this->request->getGet('status');
    if ($status === null || $status === '') {
      $status = 'active';
    }

    // Date filters (Presets & Custom range)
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
          // Keep explicit $from_date and $to_date from query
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

    $data['clients']        = $this->userModel->getAll($status, $from_date, $to_date);
    $data['current_status'] = $status;
    $counts                 = $this->userModel->getClientCounts($from_date, $to_date);
    $data['total_count']      = $counts['total'];
    $data['active_count']     = $counts['active'];
    $data['inactive_count']   = $counts['inactive'];
    $data['incomplete_count'] = $counts['incomplete'];
    $data['date_preset']      = $date_preset;
    $data['from_date']        = $from_date;
    $data['to_date']          = $to_date;
    $data['title']            = '';
    $data['page']             = 'client';
    if (!empty($data['clients'])) {
      foreach ($data['clients'] as $clients) {
        if (!empty($clients->pets)) {
          array_walk($clients->pets, function ($pet) {
            $pet->age = ageCalculator($pet->dob);
          });
        }
      }
    }

    return $this->loadView('admin/user/index', $data);
  }
  public function refundAmount()
  {
    $id           = $this->request->getPost('id');
    $refundAmount = $this->request->getPost('refundAmount');
    $receipt      = $this->request->getFile('receipt');

    if (!$receipt->isValid()) {
      return $this->response->setJSON([
        'status'  => false,
        'message' => $receipt->getErrorString()
      ]);
    }

    $newName = $receipt->getRandomName();
    if ($receipt->move(ROOTPATH . 'public/uploads/receipts/', $newName)) {
      // Update wallet & add refund history
      $status = $this->userModel->refundAmount($id, $refundAmount);
      $this->userModel->addRefundHistory($id, $refundAmount, $newName);
      $balanceAfter = $this->userModel->getServiceWalletSum($id)['service_amount'];
      $refundAmount = $this->userModel->getWithdrawalWalletSum($id);
      $this->userModel->logTransaction(
        $id,
        0,
        0,
        'debit',
        $refundAmount,
        $balanceAfter ?? 0,
        $refundAmount ?? 0,
        'withdrawal_amount',
        "Withdrawal amount",
        'user_wallet_histories'
      );
      return $this->response->setJSON([
        'status'  => $status,
        'message' => 'Refund processed successfully.'
      ]);
    }

    return $this->response->setJSON([
      'status'  => false,
      'message' => 'Failed to upload receipt.'
    ]);
  }
  public function clientList()
  {
    $start = $this->request->getGet('start_date');
    $end   = $this->request->getGet('end_date');

    $applyFilter                = ($start && $end);
    $data['start']              = $start;
    $data['end']                = $end;
    $data['downloaded_clients'] = $this->userModel->getDownloadedOnly($start, $end, $applyFilter);
    $data['posted_clients']     = $this->userModel->getPostedButNotAssigned($start, $end, $applyFilter);
    $data['assigned_clients']   = $this->userModel->getAssignedClients($start, $end, $applyFilter);

    return $this->loadView('admin/user/client_list', $data);
  }


  public function saveClientComment()
  {
    $client_id = $this->request->getPost('client_id');
    $comment   = $this->request->getPost('comment');

    $this->db = \Config\Database::connect();

    $this->db->table('users')->where('id', $client_id)->update([
      'sales_comment' => $comment
    ]);

    return $this->response->setJSON(['status' => 'success']);
  }

  public function repeatedClients()
  {
    $search      = $this->request->getGet('search');
    $minBookings = $this->request->getGet('min_bookings') ?? 2;

    // Date filters (Presets & Custom range)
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

    $data['clients'] = $this->userModel->getRepeatedClients(null, null, $search, $minBookings, $from_date, $to_date);
    $data['stats']   = $this->userModel->getRepeatedClientsStats($minBookings, $from_date, $to_date);
    $counts          = $this->userModel->getClientCounts($from_date, $to_date);

    $data['total_count']      = $counts['total'];
    $data['active_count']     = $counts['active'];
    $data['inactive_count']   = $counts['inactive'];
    $data['incomplete_count'] = $counts['incomplete'];
    $data['min_bookings']     = (int)$minBookings;
    $data['search']           = $search ?? '';
    $data['date_preset']      = $date_preset;
    $data['from_date']        = $from_date;
    $data['to_date']          = $to_date;
    $data['title']            = 'Repeated Clients';
    $data['page']             = 'repeated_clients';

    if (!empty($data['clients'])) {
      foreach ($data['clients'] as $client) {
        if (!empty($client->pets)) {
          array_walk($client->pets, function ($pet) {
            $pet->age = ageCalculator($pet->dob);
          });
        }
      }
    }

    return $this->loadView('admin/user/repeated_clients', $data);
  }
}
