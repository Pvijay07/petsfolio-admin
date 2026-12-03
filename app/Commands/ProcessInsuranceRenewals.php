<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\InsurancePolicy;
use App\Libraries\PushNotify;

class ProcessInsuranceRenewals extends BaseCommand
{
    protected $group       = 'Insurance';
    protected $name        = 'insurance:process-renewals';
    protected $description = 'Expires policies past the 30-day grace period and sends follow-up renewal notifications once every 3 days.';

    public function run(array $params)
    {
        $model = new InsurancePolicy();
        $db    = \Config\Database::connect();

        CLI::write('--- INSURANCE RENEWAL & GRACE PERIOD CHECK START ---', 'yellow');

        // 1. Mark policies past the 30-day grace period as Expired
        $expiredCount = $model->expireGraceLapsedPolicies();
        CLI::write("Marked {$expiredCount} grace-lapsed policy(ies) as Expired.", 'cyan');

        // 2. Find policies in Expiring Soon / 30-day Grace Period due for 3-day follow-up
        $duePolicies = $model->getPoliciesDueForFollowup();
        if (empty($duePolicies)) {
            CLI::write('No policies due for 3-day renewal follow-up.', 'green');
            return;
        }

        $pushNotify = null;
        try {
            $pushNotify = new PushNotify();
        } catch (\Throwable $e) {
            log_message('error', 'ProcessInsuranceRenewals PushNotify init failed: ' . $e->getMessage());
        }

        $today    = new \DateTime('today');
        $sentPush = 0;
        $sentMail = 0;

        foreach ($duePolicies as $policy) {
            $endDateObj = new \DateTime($policy->end_date);
            $diffDays   = (int)$today->diff($endDateObj)->format('%r%a');
            $petLabel   = !empty($policy->pet_name) ? $policy->pet_name : 'your pet';
            $clientName = !empty($policy->full_name) ? $policy->full_name : 'Pet Parent';
            $endFormatted = date('d M Y', strtotime($policy->end_date));

            if ($diffDays < 0) {
                $graceUsed      = abs($diffDays);
                $graceRemaining = max(0, 30 - $graceUsed);
                $title = "Policy #{$policy->policy_number} in Grace Period — Renew Now";
                $body  = "Hi {$clientName}, {$petLabel}'s pet insurance (#{$policy->policy_number}) expired on {$endFormatted}. You have {$graceRemaining} day(s) left in your 30-day grace period to renew without losing coverage.";
            } else {
                $title = "Policy #{$policy->policy_number} Expiring Soon — Renew Now";
                $body  = "Hi {$clientName}, {$petLabel}'s pet insurance (#{$policy->policy_number}) is expiring in {$diffDays} day(s) on {$endFormatted}. Renew now for uninterrupted protection.";
            }

            $notifKeyBase = 'ins_followup_' . $policy->id . '_' . date('Ymd');
            $notifiedAny  = false;

            // Send Push Notification
            if (!empty($policy->device_token) && $pushNotify) {
                $pushStatus = 'sent';
                $pushErr    = null;
                try {
                    $pushNotify->notify($policy->device_token, $title, $body);
                    $sentPush++;
                    $notifiedAny = true;
                } catch (\Throwable $e) {
                    $pushStatus = 'failed';
                    $pushErr    = $e->getMessage();
                    log_message('error', "Insurance follow-up push failed for policy {$policy->policy_number}: " . $e->getMessage());
                }

                $db->table('notification_logs')->insert([
                    'user_id'          => $policy->app_user_id ?? $policy->linked_user_id ?? null,
                    'notification_key' => $notifKeyBase . '_push',
                    'user_type'        => 'user',
                    'channel'          => 'push',
                    'title'            => $title,
                    'body'             => $body,
                    'status'           => $pushStatus,
                    'error_message'    => $pushErr,
                    'device_token'     => $policy->device_token,
                    'sent_at'          => date('Y-m-d H:i:s'),
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
            }

            // Send Email Notification
            if (!empty($policy->email)) {
                $mailStatus = 'sent';
                $mailErr    = null;
                try {
                    $emailService = \Config\Services::email();
                    $emailService->clear();
                    $emailService->setTo($policy->email);
                    $emailService->setSubject($title);
                    $emailService->setMessage($body);
                    if (@$emailService->send()) {
                        $sentMail++;
                        $notifiedAny = true;
                    } else {
                        $mailStatus = 'failed';
                        $mailErr    = 'Email transport returned false';
                    }
                } catch (\Throwable $e) {
                    $mailStatus = 'failed';
                    $mailErr    = $e->getMessage();
                    log_message('error', "Insurance follow-up email failed for policy {$policy->policy_number}: " . $e->getMessage());
                }

                $db->table('notification_logs')->insert([
                    'user_id'          => $policy->app_user_id ?? $policy->linked_user_id ?? null,
                    'notification_key' => $notifKeyBase . '_email',
                    'user_type'        => 'user',
                    'channel'          => 'email',
                    'title'            => $title,
                    'body'             => $body,
                    'status'           => $mailStatus,
                    'error_message'    => $mailErr,
                    'sent_at'          => date('Y-m-d H:i:s'),
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
            }

            // Always stamp last_followup_sent_at so we don't retry every day if user has no token/email
            $model->markFollowupSent($policy->id);
            CLI::write("-> Processed policy #{$policy->policy_number} (diff={$diffDays}d, notified=" . ($notifiedAny ? 'yes' : 'no-contact') . ")", 'white');
        }

        CLI::write("--- COMPLETED: Push={$sentPush}, Email={$sentMail} ---", 'green');
    }
}
