<?php

namespace App\Models;

use CodeIgniter\Model;

class User extends Model
{
  protected $table      = 'users';
  protected $primaryKey = 'id';
  protected $db;
  protected $admin;
  protected $user_service_wallet;

  public function __construct()
  {
    $this->db                  = \Config\Database::connect();
    $this->admin               = 'employees';
    $this->user_service_wallet = 'user_service_wallet';
  }
  protected $protectFields = false;
  protected $allowedFields = [
    'name',
    'email',
    'password',
    'gender'
  ];
  public function getUserByUsername($email)
  {
    return $this->db->table($this->admin)
      ->select('employees.id, employees.name, employees.email, employees.password, employees.role_id, roles.name as role_name, roles.slug as role_slug')
      ->join('roles', 'roles.id = employees.role_id', 'left')
      ->where('employees.email', $email)
      ->get()
      ->getRow();
  }
  public function getClient($phone)
  {
    return $this->db->table('users')
      ->select('*')
      ->where('phone', $phone)
      ->get()
      ->getRow();
  }
  public function getUserPets($user_id)
  {
    $query = $this->db->table('user_pets')
      ->select('*')
      ->where('user_id', $user_id)
      ->orderBy('id', 'DESC')
      ->get();
    return $query->getResult();
  }
  public function getUser($id)
  {
    return $this->db->table($this->admin)
      ->select('employees.*, roles.name as role_name, roles.slug as role_slug')
      ->join('roles', 'roles.id = employees.role_id', 'left')
      ->where('employees.id', $id)
      ->get()
      ->getRow();
  }
  public function getAll($status = 'active', $from_date = null, $to_date = null)
  {
    $builder = $this->db->table('users')
      ->select('users.*')
      ->select('user_withdrawal_wallet.amount as wallet_amount')
      ->join('user_withdrawal_wallet', 'users.id = user_withdrawal_wallet.user_id', 'left');

    if ($status === 'incomplete') {
      $builder->groupStart()
        ->where('users.name', '')
        ->orWhere('users.name IS NULL', null, false)
        ->orWhere('users.email', '')
        ->orWhere('users.email IS NULL', null, false)
        ->orWhere('users.gender', '')
        ->orWhere('users.gender IS NULL', null, false)
        ->groupEnd();
    } elseif ($status === 'all') {
      // Return all users
    } elseif (!empty($status)) {
      $builder->where('users.status', $status)
        ->where('users.name!=', '')
        ->where('users.name IS NOT NULL', null, false)
        ->where('users.email!=', '')
        ->where('users.email IS NOT NULL', null, false)
        ->where('users.gender!=', '')
        ->where('users.gender IS NOT NULL', null, false);
    } else {
      $builder->where('users.status', 'active')
        ->where('users.name!=', '')
        ->where('users.name IS NOT NULL', null, false)
        ->where('users.email!=', '')
        ->where('users.email IS NOT NULL', null, false)
        ->where('users.gender!=', '')
        ->where('users.gender IS NOT NULL', null, false);
    }

    if (!empty($from_date)) {
      $builder->where('users.created_at >=', $from_date . ' 00:00:00');
    }
    if (!empty($to_date)) {
      $builder->where('users.created_at <=', $to_date . ' 23:59:59');
    }

    $users = $builder
      ->orderBy('users.id', 'DESC')
      ->get()
      ->getResult();
    foreach ($users as $user) {
      $user->pets      = $this->db->table('user_pets')
        ->select('*')
        ->where('user_id', $user->id)
        ->get()
        ->getResult();
      $user->addresses = $this->db->table('user_addresses')
        ->select('state,address')
        ->where('user_id', $user->id)
        ->get()
        ->getResult();
      $user->devices   = $this->db->table('user_devices')
        ->where('user_id', $user->id)
        ->where('user_type', 'client')
        ->orderBy('last_active_at', 'DESC')
        ->get()
        ->getResult();
      $user->latest_device = !empty($user->devices) ? $user->devices[0] : null;
    }
    return $users;
  }

  public function getClientCounts($from_date = null, $to_date = null)
  {
    $builderTotal = $this->db->table('users');
    if (!empty($from_date)) {
      $builderTotal->where('created_at >=', $from_date . ' 00:00:00');
    }
    if (!empty($to_date)) {
      $builderTotal->where('created_at <=', $to_date . ' 23:59:59');
    }
    $total = $builderTotal->countAllResults();

    $builderActive = $this->db->table('users')
      ->where('status', 'active')
      ->where('name!=', '')
      ->where('name IS NOT NULL', null, false)
      ->where('email!=', '')
      ->where('email IS NOT NULL', null, false)
      ->where('gender!=', '')
      ->where('gender IS NOT NULL', null, false);
    if (!empty($from_date)) {
      $builderActive->where('created_at >=', $from_date . ' 00:00:00');
    }
    if (!empty($to_date)) {
      $builderActive->where('created_at <=', $to_date . ' 23:59:59');
    }
    $active = $builderActive->countAllResults();

    $builderInactive = $this->db->table('users')
      ->where('status', 'inactive')
      ->where('name!=', '')
      ->where('name IS NOT NULL', null, false)
      ->where('email!=', '')
      ->where('email IS NOT NULL', null, false)
      ->where('gender!=', '')
      ->where('gender IS NOT NULL', null, false);
    if (!empty($from_date)) {
      $builderInactive->where('created_at >=', $from_date . ' 00:00:00');
    }
    if (!empty($to_date)) {
      $builderInactive->where('created_at <=', $to_date . ' 23:59:59');
    }
    $inactive = $builderInactive->countAllResults();

    $builderIncomplete = $this->db->table('users')
      ->groupStart()
        ->where('name', '')
        ->orWhere('name IS NULL', null, false)
        ->orWhere('email', '')
        ->orWhere('email IS NULL', null, false)
        ->orWhere('gender', '')
        ->orWhere('gender IS NULL', null, false)
      ->groupEnd();
    if (!empty($from_date)) {
      $builderIncomplete->where('created_at >=', $from_date . ' 00:00:00');
    }
    if (!empty($to_date)) {
      $builderIncomplete->where('created_at <=', $to_date . ' 23:59:59');
    }
    $incomplete = $builderIncomplete->countAllResults();

    return [
      'total'      => $total,
      'active'     => $active,
      'inactive'   => $inactive,
      'incomplete' => $incomplete,
    ];
  }

  public function addTax($data)
  {
    return $this->db->table('taxes')->insert($data);
  }
  public function insertEmployee($data)
  {
    return $this->db->table('employees')->insert($data);
  }
  public function deleteEmployee($userId)
  {

    return $this->db->table('employees')->delete(['id' => $userId]);
  }
  public function updateEmployee($data)
  {
    return $this->db->table('employees')->where('id', $data['id'])->update($data);
  }
  public function getTaxes()
  {
    return $this->db->table('taxes')->get()->getResult();
  }
  public function getRoles()
  {
    return $this->db->table('roles')->orderBy('id', 'ASC')->get()->getResult();
  }
  public function getUsers()
  {
    return $this->db->table('employees')
      ->select('employees.id, employees.name, employees.email, employees.password, employees.role_id, employees.status, roles.name as role_name, roles.slug as role_slug')
      ->join('roles', 'roles.id = employees.role_id', 'left')
      ->orderBy('employees.id', 'DESC')
      ->where('employees.role_id!=', 1)->get()->getResult();
  }
  public function getPermissionsByUserId($userId)
  {
    // Get the user's role
    $query = $this->db->table('employees')
      ->select('roles.id as role_id')
      ->join('roles', 'roles.id = employees.role_id', 'left')
      ->where('employees.id', $userId)
      ->get()
      ->getRow();

    if (!$query) {
      return []; // No role found
    }

    $roleId      = $query->role_id;
    $permissions = $this->db->table('role_permissions')
      ->select('permissions.id,permissions.module,permissions.name')
      ->join('permissions', 'permissions.id = role_permissions.permission_id', 'left')
      ->where('role_permissions.role_id', $roleId)
      ->get()
      ->getResultArray();

    return $permissions;
  }
  public function getPermissions()
  {
    $query = $this->db->table('permissions')->get()->getResultArray();
    return $query;
  }
  public function insertPermission($data)
  {
    $this->db->table('permissions')->insert($data);
  }
  public function assignPermissions($roleId, $permissions)
  {
    // Delete existing permissions for this role
    $this->db->table('role_permissions')
      ->where('role_id', $roleId)
      ->delete();

    if (!empty($permissions)) {
      foreach ($permissions as $permissionId) {
        $this->db->table('role_permissions')->insert([
          'role_id'       => $roleId,
          'permission_id' => $permissionId
        ]);
      }
    }
  }
  public function getPets()
  {
    $query = $this->db->table('pet_types')
      ->select('pet_types.id, pet_types.name, pet_types.status')
      ->selectCount('dog_breeds.id', 'totalBreeds')
      ->join('dog_breeds', 'dog_breeds.pet_type = pet_types.id', 'left')
      ->groupBy('pet_types.id')
      ->get()
      ->getResult();
    return $query;
  }
  public function insertPetType($data)
  {
    return $this->db->table('pet_types')->insert($data);
  }
  public function getUserByEmail($email)
  {
    $query = $this->db->table('employees')->select('id, name, email,otp,role_id')->where('email', $email)->get()->getRow();
    return $query;
  }
  public function updateUserToken($id, $token)
  {
    $this->db->table('employees')->update(['token' => $token], ['id ' => $id]);
  }
  public function getBreeds($type)
  {
    $query = $this->db->table('dog_breeds')
      ->select('dog_breeds.id, dog_breeds.label, dog_breeds.value,dog_breeds.status')
      ->select('pet_types.name')
      ->join('pet_types', 'pet_types.id=dog_breeds.pet_type', 'left')
      ->where('dog_breeds.pet_type', $type)->get()->getResult();
    return $query;
  }
  public function deletePetType($id)
  {
    $this->db->table('pet_types')->delete(['id' => $id]);
  }
  public function insertBreed($data)
  {
    $this->db->table('dog_breeds')->insert($data);
  }
  public function getPetType($id)
  {
    $query = $this->db->table('pet_types')->select('id, name, status')->where('id', $id)->get()->getRow();
    return $query;
  }
  public function updatePetType($data)
  {
    return $this->db->table('pet_types')->update($data, ['id' => $data['id']]);
  }
  public function getNotificationByTitleAndType($title, $type)
  {
    return $this->db->table('notification_templates')
      ->where('title', $title)
      ->where('type', $type)
      ->get()
      ->getRowArray();
  }

  public function addNotification($data)
  {
    $this->db->table('notification_templates')->insert($data);
  }

  public function updateNotification($id, $data)
  {
    $this->db->table('notification_templates')->where('id', $id)->update($data);
  }

  public function getNotifications()
  {
    $query = $this->db->table('notification_templates')->get()->getResult();
    return $query;
  }
  public function getNotification($id)
  {
    $query = $this->db->table('notification_templates')->where('id', $id)->get()->getRow();
    return $query;
  }
  public function deleteNotification($id)
  {
    $this->db->table('notification_templates')->delete(['id' => $id]);
  }
  public function updateProfile($data, $id)
  {
    $this->db->table('employees')->update($data, ['id' => $id]);
  }
  public function updatePassword($data, $id)
  {
    $this->db->table('employees')->update($data, ['id' => $id]);
  }
  public function updateUserOtp($email, $otp)
  {
    $this->db->table('employees')
      ->set('otp', $otp)
      ->where('email', $email)
      ->update();
  }
  public function removeUserOtp($email, $fcm_token)
  {
    $this->db->table('employees')
      ->set('otp', '')
      ->set('fcm_token', $fcm_token)
      ->where('email', $email)
      ->update();
  }

  public function refundAmount($id, $refundAmount)
  {
    return $this->db->table('user_withdrawal_wallet')->where('user_id', $id)->where('amount', $refundAmount)->update(['amount' => 0]);
  }
  public function getAllAddresses()
  {
    return $this->db->table('user_addresses')
      ->select('id,address')
      ->get()
      ->getResultArray();
  }
  public function updateArea($id, $area)
  {
    return $this->db->table('user_addresses')
      ->set('area', $area)
      ->where('id', $id)
      ->update();
  }
  public function addRefundHistory($id, $refundAmount, $newName)
  {
    return $this->db->table('user_refunds')

      ->set('user_id', $id)
      ->set('amount', $refundAmount)
      ->set('receipt', $newName)
      ->set('status', 'completed')
      ->insert();
  }

  public function getDownloadedOnly($start = null, $end = null, $filter = false)
  {
    $dateCondition = "";
    if ($filter) {
      $dateCondition = " AND DATE(u.created_at) BETWEEN '$start' AND '$end'";
    }

    return $this->db->query("
        SELECT 
            u.id, u.name, u.sales_comment AS comment, u.phone, u.created_at AS download_date
        FROM users u
        LEFT JOIN walking_service_bookings w ON w.user_id = u.id
        LEFT JOIN training_service_bookings t ON t.user_id = u.id
        LEFT JOIN grooming_service_bookings g ON g.user_id = u.id
        WHERE w.id IS NULL
          AND t.id IS NULL
          AND g.id IS NULL
          $dateCondition
        ORDER BY u.id DESC
    ")->getResult();
  }



  // 2️⃣ Jobs Posted (Not Assigned)
  public function getPostedButNotAssigned($start, $end, $filter = false)
  {
    $dateCondition = "";

    if ($filter) {
      $dateCondition = " AND DATE(u.created_at) BETWEEN '$start' AND '$end'";
    }
    return $this->db->query("
        SELECT 
            u.id, 
            u.name, 
            u.phone,
            u.sales_comment as comment,
            COUNT(*) AS jobs_count,
            MAX(j.created_at) AS last_post_date
        FROM users u
        
        JOIN (
            SELECT id, user_id, status, created_at 
            FROM walking_service_bookings
            WHERE status = 'New'
            
            UNION ALL
            
            SELECT id, user_id, status, created_at 
            FROM training_service_bookings
            WHERE status = 'New'
            
            UNION ALL
            
            SELECT id, user_id, status, created_at 
            FROM grooming_service_bookings
            WHERE status = 'New'
        ) j ON j.user_id = u.id
        
        LEFT JOIN quotations q
            ON q.booking_id = j.id
            AND q.status != 'Accepted'
        $dateCondition
        
        GROUP BY u.id
    ")->getResult();
  }



  // 3️⃣ Jobs Assigned
  public function getAssignedClients($start, $end, $filter = false)
  {
    $dateCondition = "";

    if ($filter) {
      $dateCondition = " AND DATE(u.created_at) BETWEEN '$start' AND '$end'";
    }
    return $this->db->query("
        SELECT 
            u.id,
            u.name,
            u.phone,
            u.sales_comment as comment,
            COUNT(*) AS assigned_count,
            MAX(j.created_at) AS last_assigned_date
        FROM users u
        
        JOIN (
            SELECT id, user_id, created_at
            FROM walking_service_bookings
            WHERE status = 'Confirmed'
            
            UNION ALL
            
            SELECT id, user_id, created_at
            FROM training_service_bookings
            WHERE status = 'Confirmed'
            
            UNION ALL
            
            SELECT id, user_id, created_at
            FROM grooming_service_bookings
            WHERE status = 'Confirmed'
        ) j ON j.user_id = u.id

        LEFT JOIN quotations q
            ON q.booking_id = j.id
            AND q.status = 'Accepted'  $dateCondition

        GROUP BY u.id
    ")->getResult();
  }
  public function logTransaction($user_id, $serviceType, $booking_id, $type, $amount, $balanceAfter, $refundAmount, $category, $desc, $table)
  {
    $idField = ($table == 'user_wallet_histories') ? 'user_id' : 'provider_id';
    $walletField = ($table == 'user_wallet_histories') ? 'refund_balance' : 'earned_balance';

    // Fetch previous checksum for this user
    $prev = $this->db->table($table)
      ->select('checksum')
      ->where($idField, $user_id)
      ->orderBy('id', 'DESC')
      ->get()
      ->getRow('checksum');

    // Prepare the core data string
    $dataString = implode('|', [
      $user_id,
      $serviceType,
      $booking_id,
      $type,
      number_format($amount, 2, '.', ''),
      number_format($balanceAfter, 2, '.', ''),
      number_format($refundAmount, 2, '.', ''),
      $category,
      $desc,
      $prev ?? ''
    ]);

    // Generate new checksum using SHA256
    $checksum = hash('sha256', $dataString);

    // Insert with checksum chain
    return $this->db->table($table)->insert([
      $idField        => $user_id,
      'booking_id'    => $booking_id,
      'service_id'    => $serviceType,
      'transaction_type' => $type,
      'amount'        => $amount,
      'balance_after' => $balanceAfter,
      $walletField => $refundAmount,
      'category'      => $category,
      'description'   => $desc,
      'prev_checksum' => $prev,
      'checksum'      => $checksum
    ]);
  }
  public function getServiceWalletSum($user_id)
  {
    $tableName = !empty($this->user_service_wallet) ? $this->user_service_wallet : 'user_service_wallet';
    $serviceAmountResult = $this->db->table($tableName)
      ->selectSum('walking_amount', 'walking_amount')
      ->selectSum('training_amount', 'training_amount')
      ->selectSum('boarding_amount', 'boarding_amount')
      ->selectSum('grooming_amount', 'grooming_amount')
      ->where('user_id', $user_id)
      ->get()
      ->getRow();

    $totalServiceAmount = [
      'service_amount'  => ($serviceAmountResult->walking_amount ?? 0) +
        ($serviceAmountResult->training_amount ?? 0) +
        ($serviceAmountResult->boarding_amount ?? 0) +
        ($serviceAmountResult->grooming_amount ?? 0),
      'walking_amount'  => $serviceAmountResult->walking_amount ?? 0,
      'training_amount' => $serviceAmountResult->training_amount ?? 0,
      'boarding_amount' => $serviceAmountResult->boarding_amount ?? 0,
      'grooming_amount' => $serviceAmountResult->grooming_amount ?? 0
    ];

    return $totalServiceAmount;
  }


  // Function to get withdrawal wallet sum
  public function getWithdrawalWalletSum($user_id)
  {
    $withdrawalAmountResult = $this->db->table('user_withdrawal_wallet')
      ->selectSum('amount', 'withdrawal_amount')
      ->where('user_id', $user_id)
      ->get()
      ->getRow();

    return $withdrawalAmountResult->withdrawal_amount ?? 0;
  }
  public function getUserById($id)
  {
    return $this->db->table('users')
      ->select('*')
      ->where('id', $id)
      ->get()
      ->getRow();
  }

  /**
   * Fetch repeated clients (clients with >= 2 bookings across walking, grooming, training, sitting)
   */
  public function getRepeatedClients($limit = null, $offset = null, $search = null, $minBookings = 2, $from_date = null, $to_date = null)
  {
    $minBookings = (int)$minBookings > 0 ? (int)$minBookings : 2;
    $searchCondition = "";
    if (!empty($search)) {
      $escapedSearch = $this->db->escapeLikeString(trim($search));
      $searchCondition = " AND (u.name LIKE '%{$escapedSearch}%' OR u.email LIKE '%{$escapedSearch}%' OR u.phone LIKE '%{$escapedSearch}%')";
    }

    $bookingDateClause = "";
    if (!empty($from_date)) {
      $escapedFrom = $this->db->escapeString($from_date . ' 00:00:00');
      $bookingDateClause .= " AND created_at >= '{$escapedFrom}'";
    }
    if (!empty($to_date)) {
      $escapedTo = $this->db->escapeString($to_date . ' 23:59:59');
      $bookingDateClause .= " AND created_at <= '{$escapedTo}'";
    }

    $limitClause = "";
    if ($limit !== null && (int)$limit > 0) {
      $limitInt = (int)$limit;
      $offsetInt = (int)($offset ?? 0);
      $limitClause = " LIMIT {$offsetInt}, {$limitInt}";
    }

    $sql = "
      SELECT 
        u.id,
        u.name,
        u.email,
        u.phone,
        u.gender,
        u.status,
        u.created_at,
        b_summary.total_bookings,
        b_summary.total_spent,
        b_summary.last_booking_date,
        b_summary.first_booking_date,
        b_summary.walking_count,
        b_summary.grooming_count,
        b_summary.training_count,
        b_summary.sitting_count
      FROM users u
      INNER JOIN (
        SELECT 
          b.user_id,
          COUNT(b.id) AS total_bookings,
          ROUND(SUM(COALESCE(b.amount, 0)), 2) AS total_spent,
          MAX(b.created_at) AS last_booking_date,
          MIN(b.created_at) AS first_booking_date,
          SUM(CASE WHEN b.service_type = 'walking' THEN 1 ELSE 0 END) AS walking_count,
          SUM(CASE WHEN b.service_type = 'grooming' THEN 1 ELSE 0 END) AS grooming_count,
          SUM(CASE WHEN b.service_type = 'training' THEN 1 ELSE 0 END) AS training_count,
          SUM(CASE WHEN b.service_type = 'sitting' THEN 1 ELSE 0 END) AS sitting_count
        FROM (
          SELECT user_id, id, 'walking' AS service_type, COALESCE(final_payable, total_price, 0) AS amount, created_at
          FROM walking_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}

          UNION ALL

          SELECT user_id, id, 'grooming' AS service_type, COALESCE(final_payable, total_price, 0) AS amount, created_at
          FROM grooming_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}

          UNION ALL

          SELECT user_id, id, 'training' AS service_type, COALESCE(final_payable, total_price, 0) AS amount, created_at
          FROM training_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}

          UNION ALL

          SELECT user_id, id, 'sitting' AS service_type, COALESCE(final_payable, total_price, 0) AS amount, created_at
          FROM sitting_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}
        ) b
        GROUP BY b.user_id
        HAVING COUNT(b.id) >= {$minBookings}
      ) b_summary ON b_summary.user_id = u.id
      WHERE 1=1 {$searchCondition}
      ORDER BY b_summary.total_bookings DESC, b_summary.total_spent DESC
      {$limitClause}
    ";

    $results = $this->db->query($sql)->getResult();

    if (!empty($results)) {
      foreach ($results as $client) {
        // Attach pets
        $client->pets = $this->getUserPets($client->id);

        // Attach primary address safely
        $client->address = $this->db->table('user_addresses')
          ->select('*')
          ->where('user_id', $client->id)
          ->orderBy('id', 'DESC')
          ->limit(1)
          ->get()
          ->getRow();

        // Attach wallet summary
        $client->service_wallet = $this->getServiceWalletSum($client->id);
      }
    }

    return $results;
  }

  /**
   * Aggregate high-level statistics for repeated clients
   */
  public function getRepeatedClientsStats($minBookings = 2, $from_date = null, $to_date = null)
  {
    $minBookings = (int)$minBookings > 0 ? (int)$minBookings : 2;

    $bookingDateClause = "";
    if (!empty($from_date)) {
      $escapedFrom = $this->db->escapeString($from_date . ' 00:00:00');
      $bookingDateClause .= " AND created_at >= '{$escapedFrom}'";
    }
    if (!empty($to_date)) {
      $escapedTo = $this->db->escapeString($to_date . ' 23:59:59');
      $bookingDateClause .= " AND created_at <= '{$escapedTo}'";
    }

    $sql = "
      SELECT 
        COUNT(b_summary.user_id) AS total_clients,
        COALESCE(SUM(b_summary.total_bookings), 0) AS total_bookings,
        COALESCE(ROUND(SUM(b_summary.total_spent), 2), 0) AS total_revenue,
        COALESCE(ROUND(AVG(b_summary.total_bookings), 1), 0) AS avg_bookings,
        COALESCE(SUM(b_summary.walking_count), 0) AS total_walking,
        COALESCE(SUM(b_summary.grooming_count), 0) AS total_grooming,
        COALESCE(SUM(b_summary.training_count), 0) AS total_training,
        COALESCE(SUM(b_summary.sitting_count), 0) AS total_sitting
      FROM (
        SELECT 
          b.user_id,
          COUNT(b.id) AS total_bookings,
          SUM(COALESCE(b.amount, 0)) AS total_spent,
          SUM(CASE WHEN b.service_type = 'walking' THEN 1 ELSE 0 END) AS walking_count,
          SUM(CASE WHEN b.service_type = 'grooming' THEN 1 ELSE 0 END) AS grooming_count,
          SUM(CASE WHEN b.service_type = 'training' THEN 1 ELSE 0 END) AS training_count,
          SUM(CASE WHEN b.service_type = 'sitting' THEN 1 ELSE 0 END) AS sitting_count
        FROM (
          SELECT user_id, id, 'walking' AS service_type, COALESCE(final_payable, total_price, 0) AS amount
          FROM walking_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}

          UNION ALL

          SELECT user_id, id, 'grooming' AS service_type, COALESCE(final_payable, total_price, 0) AS amount
          FROM grooming_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}

          UNION ALL

          SELECT user_id, id, 'training' AS service_type, COALESCE(final_payable, total_price, 0) AS amount
          FROM training_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}

          UNION ALL

          SELECT user_id, id, 'sitting' AS service_type, COALESCE(final_payable, total_price, 0) AS amount
          FROM sitting_service_bookings
          WHERE user_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) {$bookingDateClause}
        ) b
        GROUP BY b.user_id
        HAVING COUNT(b.id) >= {$minBookings}
      ) b_summary
    ";

    $stats = $this->db->query($sql)->getRowArray();

    return $stats ?? [
      'total_clients'  => 0,
      'total_bookings' => 0,
      'total_revenue'  => 0,
      'avg_bookings'   => 0,
      'total_walking'  => 0,
      'total_grooming' => 0,
      'total_training' => 0,
      'total_sitting'  => 0,
    ];
  }
}
