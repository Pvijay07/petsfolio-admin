<?php

namespace App\Models;

use CodeIgniter\Model;

class InsurancePolicy extends Model
{

  protected $table = 'insurance_policies';
  protected $primaryKey = 'id';
  protected $allowedFields = ['policy_number', 'insurance_user_id', 'pet_id', 'coverage_type', 'duration_years', 'start_date', 'status', 'end_date', 'documents', 'remarks', 'last_followup_sent_at', 'followup_count', 'created_at', 'updated_at'];
  protected $returnType = 'object';
  protected $useTimestamps = false;
  protected $db;

  public function getBreeds()
  {
    return $this->db->table('dog_breeds')->orderBy('value', 'ASC')->get()->getResult();
  }

  public function __construct()
  {
    parent::__construct();
    $this->db = \Config\Database::connect();
  }

  public function createUser($data)
  {
    $this->db->table('users')->insert($data);
    return $this->db->insertId();
  }
  public function createInsuranceUser($data)
  {
    $this->db->table('insurance_users')->insert($data);
    return $this->db->insertId();
  }
  public function createInsurance($data)
  {
    $this->db->table('insurance_policies')->insert($data);
    return $this->db->insertId();
  }
  public function createPet($data)
  {
    $this->db->table('user_pets')->insert($data);
    return $this->db->insertId();
  }
  public function quotationExists($policyId)
  {
    return $this->db->table('insurance_policies_quotations')
      ->where('policy_id', $policyId)
      ->countAllResults() > 0;
  }

  public function createQuotation($data)
  {
    $this->db->table('insurance_policies_quotations')->insert($data);
    return $this->db->insertId();
  }
  public function getEnquiries()
  {
    return $this->db->table('insurance_policies as ip')
      ->select('ip.*, iu.full_name, iu.email, iu.phone, ipq.amount')
      ->select('up.name, up.breed, dob, gender, last_vaccination')

      ->join('insurance_users as iu', 'iu.id = ip.insurance_user_id', 'left')
      ->join('insurance_policies_quotations as ipq', 'TRIM(ip.policy_number) = TRIM(ipq.policy_id)', 'left', false)
      ->join('user_pets as up', 'up.id = ip.pet_id', 'left')

      ->where('ip.status', 'Pending')
      ->where('ipq.id', null)    // ❗ Only enquiries with NO quotation
      ->orderBy('ip.created_at', 'DESC')
      ->get()
      ->getResult();
  }

  public function getQuotations()
  {

    return $this->db->table('insurance_policies_quotations as ipq')
      ->select('ipq.amount, insurance_users.full_name, insurance_users.email, insurance_users.phone, ipq.policy_id, insurance_policies.remarks')
      ->join('insurance_policies', 'TRIM(insurance_policies.policy_number)=TRIM(ipq.policy_id)', 'left', false)
      ->join('insurance_users', 'insurance_users.id=insurance_policies.insurance_user_id', 'left')
      ->where('insurance_policies.status', 'Pending')
      ->get()
      ->getResult();
  }
  public function getActiveInsurances()
  {
    return $this->db->table('insurance_policies')
      ->select('insurance_policies.*')
      ->select('insurance_users.full_name,email,phone')
      ->select('ipq.amount')
      ->select('up.name, up.breed, dob, gender, last_vaccination')

      ->join('insurance_users', 'insurance_users.id=insurance_policies.insurance_user_id', 'left')
      ->join('insurance_policies_quotations as ipq', 'TRIM(ipq.policy_id)=TRIM(insurance_policies.policy_number)', 'left', false)
      ->join('user_pets as up', 'up.id = insurance_policies.pet_id', 'left')

      ->where('insurance_policies.status', 'Active')
      ->orderBy('insurance_policies.created_at', 'DESC')
      ->get()->getResult();
  }
  public function getExpiringInsurances()
  {
    $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));

    return $this->db->table('insurance_policies')
      ->select('insurance_policies.*')
      ->select('insurance_users.full_name, insurance_users.email, insurance_users.phone')
      ->select('ipq.amount')
      ->select('up.name as pet_name, up.breed, up.dob, up.gender, up.last_vaccination')

      ->join('insurance_users', 'insurance_users.id = insurance_policies.insurance_user_id', 'left')
      ->join('insurance_policies_quotations as ipq', 'TRIM(ipq.policy_id) = TRIM(insurance_policies.policy_number)', 'left', false)
      ->join('user_pets as up', 'up.id = insurance_policies.pet_id', 'left')

      ->groupStart()
        ->groupStart()
          ->where('insurance_policies.status', 'Active')
          ->where('insurance_policies.end_date <=', $thirtyDaysFromNow)
        ->groupEnd()
        ->orWhere('insurance_policies.status', 'Expired')
      ->groupEnd()
      ->orderBy('insurance_policies.end_date', 'ASC')

      ->get()
      ->getResult();
  }
  public function getClaims()
  {
    return $this->db->table('insurance_claims as ic')
      ->select('ic.*, ip.policy_number')
      ->select('iu.full_name as client_name,iu.phone as contact')

      ->join('insurance_policies as ip', 'ip.id = ic.policy_id', 'left')
      ->join('insurance_users as iu', 'iu.id = ip.insurance_user_id', 'left')
      ->orderBy('ic.created_at', 'DESC')
      ->get()->getResultArray();
  }
  public function updateClaim($claimId, $data)
  {
    return
      $this->db->table('insurance_claims')
      ->where('id', $claimId)
      ->update($data);
  }

  public function createClaim($data)
  {
    $this->db->table('insurance_claims')->insert($data);
    return $this->db->insertId();
  }

  public function getInsuranceStats()
  {
    $requests = $this->db->table('insurance_policies')->where('status', 'Pending')->countAllResults();
    $claims = $this->db->table('insurance_claims')->countAllResults();
    return [
      'requests' => $requests,
      'claims' => $claims,
      'total' => $requests + $claims
    ];
  }

  public function getTabCounts()
  {
    $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));
    $thirtyDaysAgo     = date('Y-m-d', strtotime('-30 days'));

    $enquiries = $this->db->table('insurance_policies as ip')
      ->join('insurance_policies_quotations as ipq', 'TRIM(ip.policy_number) = TRIM(ipq.policy_id)', 'left', false)
      ->where('ip.status', 'Pending')
      ->where('ipq.id', null)
      ->countAllResults();

    $quotations = $this->db->table('insurance_policies_quotations as ipq')
      ->join('insurance_policies', 'TRIM(insurance_policies.policy_number)=TRIM(ipq.policy_id)', 'left', false)
      ->where('insurance_policies.status', 'Pending')
      ->countAllResults();

    $active = $this->db->table('insurance_policies')
      ->where('status', 'Active')
      ->countAllResults();

    $expiring = $this->db->table('insurance_policies')
      ->groupStart()
        ->groupStart()
          ->where('status', 'Active')
          ->where('end_date <=', $thirtyDaysFromNow)
        ->groupEnd()
        ->orWhere('status', 'Expired')
      ->groupEnd()
      ->countAllResults();

    $claims = $this->db->table('insurance_claims')->countAllResults();
    $renewals = $this->db->table('insurance_policy_renewals')->countAllResults();

    return [
      'enquiries'  => $enquiries,
      'quotations' => $quotations,
      'active'     => $active,
      'expiring'   => $expiring,
      'claims'     => $claims,
      'renewals'   => $renewals,
    ];
  }

  public function getEnquiryById($id)
  {
    return $this->db->table('insurance_policies as ip')
      ->select('ip.*, iu.full_name as client_name, iu.phone as client_phone, iu.email as client_email, up.name as pet_name, up.breed as pet_breed, up.gender, up.dob')
      ->join('insurance_users as iu', 'iu.id = ip.insurance_user_id', 'left')
      ->join('user_pets as up', 'up.id = ip.pet_id', 'left')
      ->where('ip.id', $id)
      ->get()
      ->getRow();
  }

  public function deleteEnquiry($id)
  {
    return $this->db->table('insurance_policies')->where('id', $id)->delete();
  }

  public function renewPolicy($policyId, $newStartDate, $newEndDate, $durationYears, $renewalMethod = 'manual', $renewedBy = null, $remarks = '', $newAmount = null)
  {
    $policy = $this->db->table('insurance_policies')->where('id', $policyId)->get()->getRow();
    if (!$policy) {
      return false;
    }

    $now = date('Y-m-d H:i:s');
    $this->db->transStart();

    $this->db->table('insurance_policy_renewals')->insert([
      'policy_id'      => $policy->id,
      'old_start_date' => $policy->start_date,
      'old_end_date'   => $policy->end_date,
      'new_start_date' => $newStartDate,
      'new_end_date'   => $newEndDate,
      'renewed_on'     => $now,
      'renewal_status' => 'success',
      'renewal_method' => in_array($renewalMethod, ['auto', 'manual'], true) ? $renewalMethod : 'manual',
      'renewed_by'     => $renewedBy,
      'remarks'        => $remarks ?: null,
      'created_at'     => $now,
      'updated_at'     => $now,
    ]);

    $this->db->table('insurance_policies')
      ->where('id', $policy->id)
      ->update([
        'start_date'            => $newStartDate,
        'end_date'              => $newEndDate,
        'duration_years'        => (int)$durationYears,
        'status'                => 'Active',
        'last_followup_sent_at' => null,
        'followup_count'        => 0,
        'updated_at'            => $now,
      ]);

    if ($newAmount !== null && $newAmount !== '' && is_numeric($newAmount)) {
      $existingQuote = $this->db->table('insurance_policies_quotations')
        ->where('TRIM(policy_id)', trim($policy->policy_number))
        ->get()->getRow();
      if ($existingQuote) {
        $this->db->table('insurance_policies_quotations')
          ->where('id', $existingQuote->id)
          ->update(['amount' => (float)$newAmount, 'updated_at' => $now]);
      } else {
        $this->db->table('insurance_policies_quotations')->insert([
          'policy_id'  => $policy->policy_number,
          'amount'     => (float)$newAmount,
          'created_at' => $now,
        ]);
      }
    }

    $this->db->transComplete();
    return $this->db->transStatus();
  }

  public function getRenewalHistory()
  {
    return $this->db->table('insurance_policy_renewals as ipr')
      ->select('ipr.*, ip.policy_number, ip.coverage_type, ip.duration_years, ip.status as policy_status')
      ->select('iu.full_name, iu.email, iu.phone')
      ->select('up.name as pet_name, up.breed')
      ->select('ipq.amount as premium_amount')
      ->select('a.name as renewed_by_name')
      ->join('insurance_policies as ip', 'ip.id = ipr.policy_id', 'left')
      ->join('insurance_users as iu', 'iu.id = ip.insurance_user_id', 'left')
      ->join('user_pets as up', 'up.id = ip.pet_id', 'left')
      ->join('insurance_policies_quotations as ipq', 'TRIM(ipq.policy_id) = TRIM(ip.policy_number)', 'left', false)
      ->join('admin as a', 'a.id = ipr.renewed_by', 'left')
      ->orderBy('ipr.renewed_on', 'DESC')
      ->get()
      ->getResult();
  }

  public function getPoliciesDueForFollowup()
  {
    $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));
    $thirtyDaysAgo     = date('Y-m-d', strtotime('-30 days'));
    $threeDaysAgo      = date('Y-m-d H:i:s', strtotime('-3 days'));

    return $this->db->table('insurance_policies as ip')
      ->select('ip.*, iu.user_id as linked_user_id, iu.full_name, iu.email, iu.phone, ipq.amount, up.name as pet_name, u.id as app_user_id, u.device_token')
      ->join('insurance_users as iu', 'iu.id = ip.insurance_user_id', 'left')
      ->join('insurance_policies_quotations as ipq', 'TRIM(ipq.policy_id) = TRIM(ip.policy_number)', 'left', false)
      ->join('user_pets as up', 'up.id = ip.pet_id', 'left')
      ->join('users as u', '(u.id = iu.user_id OR (iu.user_id IS NULL AND u.phone = iu.phone))', 'left', false)
      ->where('ip.status', 'Active')
      ->where('ip.end_date <=', $thirtyDaysFromNow)
      ->where('ip.end_date >=', $thirtyDaysAgo)
      ->groupStart()
        ->where('ip.last_followup_sent_at', null)
        ->orWhere('ip.last_followup_sent_at <=', $threeDaysAgo)
      ->groupEnd()
      ->groupBy('ip.id')
      ->get()
      ->getResult();
  }

  public function markFollowupSent($policyId)
  {
    return $this->db->table('insurance_policies')
      ->where('id', $policyId)
      ->set('last_followup_sent_at', date('Y-m-d H:i:s'))
      ->set('followup_count', 'followup_count + 1', false)
      ->update();
  }

  public function expireGraceLapsedPolicies()
  {
    $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
    $this->db->table('insurance_policies')
      ->where('status', 'Active')
      ->where('end_date <', $thirtyDaysAgo)
      ->update([
        'status'     => 'Expired',
        'updated_at' => date('Y-m-d H:i:s'),
      ]);
    return $this->db->affectedRows();
  }
}
