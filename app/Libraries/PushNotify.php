<?php

namespace App\Libraries;

use GuzzleHttp\Client;
use Google\Auth\ApplicationDefaultCredentials;
use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Promise;

require_once APPPATH . 'ThirdParty/firebasephp-jwt/vendor/autoload.php';
class PushNotify
{
    protected $client;
    protected $accessToken;
    protected $f2sKey;

    public function __construct()
    {
        $this->f2sKey = getenv('F2S_KEY');

        $this->client = new Client([
            'base_uri' => 'https://fcm.googleapis.com/v1/projects/petsfolio-2204f/messages:send',
            'headers'  => [
                'Content-Type' => 'application/json',
            ],
        ]);

        $this->accessToken = $this->getAccessToken();
    }
    protected function getSafeCurlOptions($url)
    {
        $options = [
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_NOSIGNAL  => 1,
        ];
        try {
            $host = parse_url($url, PHP_URL_HOST);
            if ($host) {
                $ip = gethostbyname($host);
                if ($ip && $ip !== $host) {
                    $options[CURLOPT_RESOLVE] = ["$host:443:$ip", "$host:80:$ip"];
                }
            }
        } catch (\Throwable $e) {
        }
        return $options;
    }
    protected function getAccessToken()
    {
        $jsonPath = ROOTPATH . 'petsfolio-2204f-65162b859efb.json';

        $scopes      = ['https://www.googleapis.com/auth/firebase.messaging'];
        $credentials = new ServiceAccountCredentials($scopes, $jsonPath);

        $credentials->fetchAuthToken();
        return $credentials->getLastReceivedToken()['access_token'];
    }
    public function notify($token, $title, $message)
    {
        $body = [
            "message" => [
                "token"        => $token,
                "notification" => [
                    "title" => $title,
                    "body"  => $message,
                ],
                "android"      => [
                    "priority" => "HIGH"
                ],
                "apns"         => [
                    "headers" => [
                        "apns-priority" => "10"
                    ],
                    "payload" => [
                        "aps" => [
                            "sound" => "default"
                        ]
                    ]
                ]
            ]
        ];

        // Convert the payload to JSON
        $bodyJson = json_encode($body);
        return $this->sendNotification($bodyJson);
    }

    public function notifyMultiple($tokens, $title, $message)
    {
        $responses = [];

        foreach ($tokens as $token) {
            $body = [
                "message" => [
                    "token"        => $token,
                    "notification" => [
                        "title" => $title,
                        "body"  => $message,
                    ],
                    "android"      => [
                        "priority" => "HIGH"
                    ],
                    "apns"         => [
                        "headers" => [
                            "apns-priority" => "10"
                        ],
                        "payload" => [
                            "aps" => [
                                "sound" => "default"
                            ]
                        ]
                    ]
                ]
            ];

            $bodyJson    = json_encode($body);
            $responses[] = $this->sendNotification($bodyJson);
        }

        return $responses;
    }

    public function sendNotification($body)
    {

        try {
            $response     = $this->client->post('', [
                'json'    => json_decode($body, true),
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type'  => 'application/json'
                ],
            ]);
            $statusCode   = $response->getStatusCode();
            $responseData = $response->getBody()->getContents();
            return [
                'status_code' => $statusCode,
                'response'    => $responseData
            ];
        } catch (\Exception $e) {
            return [
                'status_code' => 500,
                'message'     => $e->getMessage()
            ];
        }
    }

    public function notifyMultipleParallel($tokens, $title, $message, $routeName = null, array $data = [], $batchSize = 50)
    {
        $client  = new Client();
        $results = [];

        $tokenBatches = array_chunk($tokens, $batchSize);

        foreach ($tokenBatches as $batch) {
            $promises = [];

            foreach ($batch as $token) {
                $messagePayload = [
                    "token"        => $token,
                    "notification" => [
                        "title" => $title,
                        "body"  => $message,
                        "image" => "https://staging-api.petsfolio.in/public/uploads/icons/ic_launcher.png"
                    ],
                    "android"      => [
                        "priority" => "HIGH",
                        "notification" => [
                            "sound"      => "default",
                            "icon"       => "ic_launcher",
                            "color"      => "#FF6F00",
                            "channel_id" => "custom_sound_channel",
                        ],
                    ],
                    "apns"         => [
                        "headers" => ["apns-priority" => "10"],
                        "payload" => ["aps" => ["sound" => "notification_sound"]]
                    ]
                ];

                if (!empty($routeName)) {
                    $messagePayload["android"]["data"] = [
                        "route_name" => (string) $routeName
                    ];
                }

                if (!empty($data)) {
                    $messagePayload["data"] = array_map('strval', $data);
                }

                $body = ["message" => $messagePayload];

                $promises[$token] = $client->postAsync(
                    'https://fcm.googleapis.com/v1/projects/petsfolio-2204f/messages:send',
                    [
                        'json'    => $body,
                        'headers' => [
                            'Authorization' => 'Bearer ' . $this->accessToken,
                            'Content-Type'  => 'application/json'
                        ],
                    ]
                );
            }

            $responses = Promise\Utils::settle($promises)->wait();

            foreach ($responses as $token => $response) {
                if ($response['state'] === 'fulfilled') {
                    $results[] = [
                        'token'  => $token,
                        'status' => 'sent',
                        'body'   => json_decode((string) $response['value']->getBody(), true)
                    ];
                } else {
                    $reason = $response['reason'];
                    $errorDetails = $reason->getMessage();

                    if ($reason instanceof \GuzzleHttp\Exception\RequestException && $reason->hasResponse()) {
                        $resBody = (string) $reason->getResponse()->getBody();
                        $decoded = json_decode($resBody, true);
                        if (!empty($decoded['error']['message'])) {
                            $code   = $decoded['error']['code'] ?? $reason->getResponse()->getStatusCode();
                            $fcmErr = $decoded['error']['details'][0]['errorCode'] ?? '';
                            $errorDetails = "FCM [{$code}" . ($fcmErr ? " / {$fcmErr}" : "") . "]: " . $decoded['error']['message'];
                        }
                    }

                    $results[] = [
                        'token'  => $token,
                        'status' => 'failed',
                        'error'  => $errorDetails,
                    ];
                }
            }

            unset($promises);
            gc_collect_cycles();
        }

        return $results;
    }
    public function sendMulticast(array $tokens, $title, $message, $routeName = null, array $data = [])
    {
        if (empty($tokens)) return [];
        return $this->notifyMultipleParallel($tokens, $title, $message, $routeName, $data);
    }

    /**
     * Send SMS notification via Fast2SMS DLT gateway
     *
     * @param string $phone 10-digit mobile number
     * @param string $body Variable values for DLT template 214914 (e.g. OTP)
     * @return int HTTP status code (200 on success)
     */
    public function sendSms($phone, $body)
    {
        $curl = \Config\Services::curlrequest();
        $maxRetries = 2;
        $retryCount = 0;

        // Ensure 10-digit clean phone number
        $phone = preg_replace('/[^0-9]/', '', (string)$phone);
        $phone = substr($phone, -10);

        while ($retryCount <= $maxRetries) {
            try {
                $url = 'https://www.fast2sms.com/dev/bulkV2';
                $query = [
                    'authorization'    => $this->f2sKey,
                    'sender_id'        => 'PFSIND',
                    'message'          => '214914',
                    'variables_values' => (string)$body,
                    'route'            => 'dlt',
                    'numbers'          => $phone,
                ];

                $response = $curl->request('GET', $url, [
                    'query'   => $query,
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                    'http_errors' => false,
                    'timeout'     => 15,
                    'curl'        => $this->getSafeCurlOptions($url),
                ]);

                $responseBody = $response->getBody();
                $data = json_decode($responseBody, true);

                if (isset($data['return']) && $data['return'] === true) {
                    log_message('info', "Fast2SMS OTP sent successfully to {$phone}");
                    return 200;
                }

                log_message('error', 'Fast2SMS Send Failure: ' . $responseBody);
                return $response->getStatusCode() != 200 ? $response->getStatusCode() : 500;
            } catch (\Exception $e) {
                $retryCount++;
                if ($retryCount > $maxRetries) {
                    log_message('error', 'Fast2SMS Exception after ' . $maxRetries . ' retries: ' . $e->getMessage());
                    return 500;
                }
                usleep(500000); // Wait 0.5 seconds before retry
            }
        }

        return 500;
    }
}
