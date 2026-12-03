<?php

namespace App\Libraries\AIAnalyst;

/**
 * SQLGlotValidator
 * 
 * PHP Bridge to Python SQLGlot AST validation engine (Phase 3).
 * Enforces AST safety, read-only guarantees, table whitelist, sensitive column blocking,
 * and safe LIMIT bounding for any ad-hoc SQL query before database execution.
 */
class SQLGlotValidator
{
    private static string $sidecarUrl = 'http://127.0.0.1:8085/validate';

    private static function getPythonBin(): string
    {
        $appPath = defined('APPPATH') ? APPPATH : dirname(__DIR__, 2) . '/';
        return $appPath . 'Python/venv/bin/python3';
    }

    private static function getValidatorScript(): string
    {
        $appPath = defined('APPPATH') ? APPPATH : dirname(__DIR__, 2) . '/';
        return $appPath . 'Python/bi_sqlglot_validator.py';
    }

    /**
     * Validate and sanitize an ad-hoc SQL statement.
     * 
     * @param string $sql
     * @param int $maxLimit
     * @param int $defaultLimit
     * @return array ['valid' => bool, 'sanitized_sql' => ?string, 'error' => ?string, 'tables' => array, 'columns' => array]
     */
    public static function validate(string $sql, int $maxLimit = 500, int $defaultLimit = 100): array
    {
        $cleanSql = trim($sql);
        if (empty($cleanSql)) {
            return [
                'valid'         => false,
                'error'         => 'Empty SQL query',
                'sanitized_sql' => null,
                'tables'        => [],
                'columns'       => [],
            ];
        }

        // 1. Try fast HTTP daemon if available
        $httpRes = self::callHttpDaemon($cleanSql, $maxLimit, $defaultLimit);
        if ($httpRes !== null) {
            return $httpRes;
        }

        // 2. Fallback to CLI execution
        return self::callCli($cleanSql);
    }

    /**
     * Query FastAPI HTTP Sidecar if active
     */
    private static function callHttpDaemon(string $sql, int $maxLimit, int $defaultLimit): ?array
    {
        $ch = curl_init(self::$sidecarUrl);
        if (!$ch) {
            return null;
        }

        $payload = json_encode([
            'sql'           => $sql,
            'max_limit'     => $maxLimit,
            'default_limit' => $defaultLimit
        ]);

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => 300, // fast failover to CLI if not running
            CURLOPT_CONNECTTIMEOUT_MS => 150
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($response)) {
            $data = json_decode($response, true);
            if (is_array($data) && isset($data['valid'])) {
                return $data;
            }
        }

        return null;
    }

    /**
     * CLI Subprocess fallback
     */
    private static function callCli(string $sql): array
    {
        $pythonBin = self::getPythonBin();
        $python = file_exists($pythonBin) ? $pythonBin : 'python3';
        $script = self::getValidatorScript();

        if (!file_exists($script)) {
            return [
                'valid'         => false,
                'error'         => "Validator script not found at {$script}",
                'sanitized_sql' => null,
                'tables'        => [],
                'columns'       => [],
            ];
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];

        $process = proc_open("{$python} " . escapeshellarg($script), $descriptors, $pipes);
        if (!is_resource($process)) {
            return [
                'valid'         => false,
                'error'         => 'Failed to spawn SQLGlot validator process',
                'sanitized_sql' => null,
                'tables'        => [],
                'columns'       => [],
            ];
        }

        fwrite($pipes[0], $sql);
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        proc_close($process);

        $data = json_decode($stdout, true);
        if (is_array($data) && isset($data['valid'])) {
            return $data;
        }

        return [
            'valid'         => false,
            'error'         => !empty($stderr) ? trim($stderr) : 'Failed to parse validator output',
            'sanitized_sql' => null,
            'tables'        => [],
            'columns'       => [],
        ];
    }
}
