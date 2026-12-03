<?php

namespace App\Models;

use CodeIgniter\Model;

class RefundModel extends Model
{
    protected $table = 'user_refunds';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id',
        'amount',
        'reason',
        'attachment', 
        'receipt',
        'transaction_id',
        'admin_comments',
        'status',
        'requested_by',
        'processed_by',
        'created_at',
        'updated_at'
    ];
    
    protected $useTimestamps = false;

    public function pendingRefunds($from_date = null, $to_date = null)
    {
        $builder = $this->db->table('user_refunds')
            ->select('user_refunds.*, users.name, users.phone, users.id as user_id, user_withdrawal_wallet.amount as wallet_balance, employees.name as requested_by_name, pt.transfer_id as cf_transfer_reference, pt.status as payout_status')
            ->join('users', 'users.id = user_refunds.user_id')
            ->join('user_withdrawal_wallet', 'user_withdrawal_wallet.user_id = users.id', 'left')
            ->join('employees', 'employees.id = user_refunds.requested_by', 'left')
            ->join('payout_transactions pt', 'pt.refund_id = user_refunds.id', 'left')
            ->where('user_refunds.status', 'pending');

        if (!empty($from_date)) {
            $builder->where('user_refunds.created_at >=', $from_date . ' 00:00:00');
        }
        if (!empty($to_date)) {
            $builder->where('user_refunds.created_at <=', $to_date . ' 23:59:59');
        }

        return $builder->orderBy('user_refunds.created_at', 'DESC')
            ->get()->getResult();
    }

    public function completedRefunds($from_date = null, $to_date = null)
    {
        $builder = $this->db->table('user_refunds')
            ->select('user_refunds.*, users.name, users.phone, employees.name as processed_by_name')
            ->join('users', 'users.id = user_refunds.user_id')
            ->join('employees', 'employees.id = user_refunds.processed_by', 'left')
            ->where('user_refunds.status', 'completed');

        if (!empty($from_date)) {
            $builder->where('user_refunds.updated_at >=', $from_date . ' 00:00:00');
        }
        if (!empty($to_date)) {
            $builder->where('user_refunds.updated_at <=', $to_date . ' 23:59:59');
        }

        return $builder->orderBy('user_refunds.updated_at', 'DESC')
            ->get()->getResult();
    }
}