<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTrackingPaymentReleasesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'transaction_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'unique'     => true,
            ],
            'service_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'service_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Walking',
            ],
            'booking_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'tracking_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'client_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'provider_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'pet_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'session_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'service_time' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'client_debit_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'sp_credit_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'platform_fee' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'client_wallet_type' => [
                'type'       => 'ENUM',
                'constraint' => ['withdrawal', 'service'],
                'default'    => 'withdrawal',
            ],
            'client_balance_before' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'client_balance_after' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'sp_balance_before' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'sp_balance_after' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'client_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'otp_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
            ],
            'otp_verified_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'admin_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'admin_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'admin_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'released', 'failed'],
                'default'    => 'released',
            ],
            'failure_reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['service_id', 'tracking_id']);
        $this->forge->addKey('booking_id');
        $this->forge->addKey('client_id');
        $this->forge->addKey('provider_id');
        $this->forge->createTable('tracking_payment_releases', true);
    }

    public function down()
    {
        $this->forge->dropTable('tracking_payment_releases', true);
    }
}
