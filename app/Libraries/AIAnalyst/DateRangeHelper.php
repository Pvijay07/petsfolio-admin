<?php

namespace App\Libraries\AIAnalyst;

/**
 * DateRangeHelper
 * 
 * Provides flexible date range resolution for AI Business Analyst queries across MySQL & MongoDB.
 */
class DateRangeHelper
{
    /**
     * Resolves a date_range string, start_date, and end_date into start/end datetime strings ('Y-m-d H:i:s').
     *
     * @param string $dateRange E.g. '30_days', 'this_month', 'last_month', 'today', 'yesterday', 'this_week', 'last_week', 'this_quarter', 'last_quarter', 'this_year', 'last_year', 'all_time', 'custom'
     * @param string|null $startDate E.g. '2026-06-01'
     * @param string|null $endDate E.g. '2026-06-30'
     * @return array [?string $startDateTime, ?string $endDateTime]
     */
    public static function resolve(string $dateRange = '30_days', ?string $startDate = null, ?string $endDate = null): array
    {
        date_default_timezone_set('Asia/Kolkata');

        // 1. Direct start_date and end_date arguments override dateRange if provided
        if (!empty($startDate) || !empty($endDate)) {
            $s = !empty($startDate) ? self::formatStart($startDate) : null;
            $e = !empty($endDate) ? self::formatEnd($endDate) : null;
            return [$s, $e];
        }

        $clean = strtolower(trim($dateRange));
        $cleanNormalized = str_replace(['-', ' '], '_', $clean);

        // 2. Check for explicit date range inside string e.g. "2026-06-01 to 2026-06-30" or "custom:2026-06-01:2026-06-30"
        if (preg_match('/(\d{4}[-_\.]\d{2}[-_\.]\d{2}).*?(\d{4}[-_\.]\d{2}[-_\.]\d{2})/', $clean, $m)) {
            $sDate = preg_replace('/[-_\.]/', '-', $m[1]);
            $eDate = preg_replace('/[-_\.]/', '-', $m[2]);
            return [self::formatStart($sDate), self::formatEnd($eDate)];
        }

        // Single date string e.g. "2026-06-15"
        if (preg_match('/^\d{4}[-_\.]\d{2}[-_\.]\d{2}$/', $clean)) {
            $single = preg_replace('/[-_\.]/', '-', $clean);
            return [self::formatStart($single), self::formatEnd($single)];
        }

        // 2b. Check for natural language custom date ranges (e.g. "sep 25 till date", "june, july, august", "sep 25 to oct 27")
        $customResolved = self::resolveCustomRange($clean);
        if ($customResolved !== null) {
            return $customResolved;
        }

        // Named single month and optional year e.g. "september 2026", "september_2026", "september month 2026"
        if (preg_match('/^(?:for\s+|in\s+)?(january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)(?:[_\s]+month)?[_\s]*(\d{4})?$/i', $clean, $m) ||
            preg_match('/^(january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)_(\d{4})$/i', $cleanNormalized, $m)) {
            $monthStr = $m[1];
            $yearStr  = !empty($m[2]) ? $m[2] : date('Y');
            $timestamp = strtotime("first day of {$monthStr} {$yearStr}");
            if ($timestamp !== false) {
                return [
                    date('Y-m-01 00:00:00', $timestamp),
                    date('Y-m-t 23:59:59', $timestamp)
                ];
            }
        }

        // 3. Named date range presets
        switch ($cleanNormalized) {
            case 'today':
                return [
                    date('Y-m-d 00:00:00'),
                    date('Y-m-d 23:59:59')
                ];

            case 'yesterday':
                $y = date('Y-m-d', strtotime('-1 day'));
                return [
                    "{$y} 00:00:00",
                    "{$y} 23:59:59"
                ];

            case 'this_week':
            case 'week':
            case 'current_week':
                $startOfWeek = date('Y-m-d', strtotime('monday this week'));
                return [
                    "{$startOfWeek} 00:00:00",
                    date('Y-m-d 23:59:59')
                ];

            case 'last_week':
            case 'previous_week':
                $startOfLastWeek = date('Y-m-d', strtotime('monday last week'));
                $endOfLastWeek   = date('Y-m-d', strtotime('sunday last week'));
                return [
                    "{$startOfLastWeek} 00:00:00",
                    "{$endOfLastWeek} 23:59:59"
                ];

            case 'this_month':
            case 'month':
            case 'current_month':
                return [
                    date('Y-m-01 00:00:00'),
                    date('Y-m-t 23:59:59')
                ];

            case 'last_month':
            case 'previous_month':
                $firstDayLastMonth = date('Y-m-01 00:00:00', strtotime('first day of last month'));
                $lastDayLastMonth  = date('Y-m-t 23:59:59', strtotime('last day of last month'));
                return [
                    $firstDayLastMonth,
                    $lastDayLastMonth
                ];

            case '7_days':
            case 'last_7_days':
            case '7days':
            case '7':
                return [
                    date('Y-m-d 00:00:00', strtotime('-7 days')),
                    date('Y-m-d 23:59:59')
                ];

            case '30_days':
            case 'last_30_days':
            case '30days':
            case '30':
                return [
                    date('Y-m-d 00:00:00', strtotime('-30 days')),
                    date('Y-m-d 23:59:59')
                ];

            case '90_days':
            case 'last_90_days':
            case '90days':
            case '90':
                return [
                    date('Y-m-d 00:00:00', strtotime('-90 days')),
                    date('Y-m-d 23:59:59')
                ];

            case 'this_quarter':
            case 'quarter':
            case 'current_quarter':
                $curMonth = (int) date('n');
                $curYear  = date('Y');
                if ($curMonth <= 3) {
                    return ["{$curYear}-01-01 00:00:00", "{$curYear}-03-31 23:59:59"];
                } elseif ($curMonth <= 6) {
                    return ["{$curYear}-04-01 00:00:00", "{$curYear}-06-30 23:59:59"];
                } elseif ($curMonth <= 9) {
                    return ["{$curYear}-07-01 00:00:00", "{$curYear}-09-30 23:59:59"];
                } else {
                    return ["{$curYear}-10-01 00:00:00", "{$curYear}-12-31 23:59:59"];
                }

            case 'last_quarter':
            case 'previous_quarter':
                $curMonth = (int) date('n');
                $curYear  = (int) date('Y');
                if ($curMonth <= 3) {
                    $prevYear = $curYear - 1;
                    return ["{$prevYear}-10-01 00:00:00", "{$prevYear}-12-31 23:59:59"];
                } elseif ($curMonth <= 6) {
                    return ["{$curYear}-01-01 00:00:00", "{$curYear}-03-31 23:59:59"];
                } elseif ($curMonth <= 9) {
                    return ["{$curYear}-04-01 00:00:00", "{$curYear}-06-30 23:59:59"];
                } else {
                    return ["{$curYear}-07-01 00:00:00", "{$curYear}-09-30 23:59:59"];
                }

            case 'this_year':
            case 'year':
            case 'current_year':
            case '365':
            case '365_days':
                $curYear = date('Y');
                return [
                    "{$curYear}-01-01 00:00:00",
                    "{$curYear}-12-31 23:59:59"
                ];

            case 'last_year':
            case 'previous_year':
                $prevYear = (int) date('Y') - 1;
                return [
                    "{$prevYear}-01-01 00:00:00",
                    "{$prevYear}-12-31 23:59:59"
                ];

            case 'all':
            case 'all_time':
            case 'lifetime':
            case 'overall':
            case 'till_today':
            case 'until_today':
            case 'to_date':
            case 'as_of_today':
                return [null, null];
        }

        // 3b. 4-Digit Calendar Year (e.g. "2024", "2025", "2026", "2027", "year_2026")
        if (preg_match('/^(?:year_?)?(19\d{2}|20\d{2})$/', $cleanNormalized, $yMatch)) {
            $yr = $yMatch[1];
            return [
                "{$yr}-01-01 00:00:00",
                "{$yr}-12-31 23:59:59"
            ];
        }

        // 4. Fallback for relative numeric day count e.g. "60_days" or "14"
        if (preg_match('/^(?:last_|past_)?(\d+)(?:_?days?)?$/', $cleanNormalized, $matches)) {
            $days = (int) $matches[1];
            if ($days > 1000) {
                return [null, null];
            }
            return [
                date('Y-m-d 00:00:00', strtotime("-{$days} days")),
                date('Y-m-d 23:59:59')
            ];
        }

        // Default to last 30 days
        return [
            date('Y-m-d 00:00:00', strtotime('-30 days')),
            date('Y-m-d 23:59:59')
        ];
    }

    /**
     * Resolves natural language custom date ranges such as:
     * - "june, july, august", "june to august", "june, july and august"
     * - "sep 25 till date", "from sep 25 till date", "from 25 sep till now"
     * - "sep 25 to oct 27", "25 sep to 27 oct"
     * - "from sep 25", "since 25th september"
     *
     * @param string $text
     * @return array|null [?string $startDateTime, ?string $endDateTime]
     */
    public static function resolveCustomRange(string $text): ?array
    {
        date_default_timezone_set('Asia/Kolkata');
        $clean = strtolower(trim($text));
        $clean = str_replace(['_', ','], ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);

        $monthsRegex = 'january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec';

        // 1. Explicit multi-month lists e.g. "june july august", "june to august", "june july and august"
        if (preg_match_all("/\b($monthsRegex)\b/i", $clean, $monthMatches)) {
            $foundMonths = $monthMatches[1];
            if (count($foundMonths) >= 2 && !preg_match('/\b\d{1,2}(?:st|nd|rd|th)?\b/', $clean)) {
                $firstMonth = $foundMonths[0];
                $lastMonth  = end($foundMonths);
                $year = date('Y');
                if (preg_match('/\b(20\d\d)\b/', $clean, $ym)) {
                    $year = $ym[1];
                }
                $tStart = strtotime("first day of {$firstMonth} {$year}");
                $tEnd   = strtotime("last day of {$lastMonth} {$year}");
                if ($tStart !== false && $tEnd !== false) {
                    if ($tStart > $tEnd) {
                        $tmp = $tStart; $tStart = $tEnd; $tEnd = $tmp;
                    }
                    return [date('Y-m-01 00:00:00', $tStart), date('Y-m-t 23:59:59', $tEnd)];
                }
            }
        }

        // 2. Month Day to Date / Today / Now e.g. "sep 25 till date", "from sep 25 till date", "25 sep to date"
        if (preg_match("/(?:from|since)?\s*($monthsRegex)\s+(\d{1,2})(?:st|nd|rd|th)?(?:\s+(20\d\d))?\s*(?:to|till|until|-)\s*(?:date|today|now)/i", $clean, $m)) {
            $mName = $m[1];
            $day   = $m[2];
            $yr    = !empty($m[3]) ? $m[3] : date('Y');
            $ts    = strtotime("{$day} {$mName} {$yr}");
            if ($ts !== false) {
                return [date('Y-m-d 00:00:00', $ts), date('Y-m-d 23:59:59')];
            }
        }
        if (preg_match("/(?:from|since)?\s*(\d{1,2})(?:st|nd|rd|th)?\s+($monthsRegex)(?:\s+(20\d\d))?\s*(?:to|till|until|-)\s*(?:date|today|now)/i", $clean, $m)) {
            $day   = $m[1];
            $mName = $m[2];
            $yr    = !empty($m[3]) ? $m[3] : date('Y');
            $ts    = strtotime("{$day} {$mName} {$yr}");
            if ($ts !== false) {
                return [date('Y-m-d 00:00:00', $ts), date('Y-m-d 23:59:59')];
            }
        }

        // 3. Month Day to Month Day e.g. "sep 25 to oct 27", "25 sep to 27 oct"
        if (preg_match("/(?:from)?\s*($monthsRegex)\s+(\d{1,2})(?:st|nd|rd|th)?(?:\s+(20\d\d))?\s*(?:to|till|until|-)\s*($monthsRegex)\s+(\d{1,2})(?:st|nd|rd|th)?(?:\s+(20\d\d))?/i", $clean, $m)) {
            $m1 = $m[1]; $d1 = $m[2]; $y1 = !empty($m[3]) ? $m[3] : date('Y');
            $m2 = $m[4]; $d2 = $m[5]; $y2 = !empty($m[6]) ? $m[6] : $y1;
            $ts1 = strtotime("{$d1} {$m1} {$y1}");
            $ts2 = strtotime("{$d2} {$m2} {$y2}");
            if ($ts1 !== false && $ts2 !== false) {
                return [date('Y-m-d 00:00:00', $ts1), date('Y-m-d 23:59:59', $ts2)];
            }
        }
        if (preg_match("/(?:from)?\s*(\d{1,2})(?:st|nd|rd|th)?\s+($monthsRegex)(?:\s+(20\d\d))?\s*(?:to|till|until|-)\s*(\d{1,2})(?:st|nd|rd|th)?\s+($monthsRegex)(?:\s+(20\d\d))?/i", $clean, $m)) {
            $d1 = $m[1]; $m1 = $m[2]; $y1 = !empty($m[3]) ? $m[3] : date('Y');
            $d2 = $m[4]; $m2 = $m[5]; $y2 = !empty($m[6]) ? $m[6] : $y1;
            $ts1 = strtotime("{$d1} {$m1} {$y1}");
            $ts2 = strtotime("{$d2} {$m2} {$y2}");
            if ($ts1 !== false && $ts2 !== false) {
                return [date('Y-m-d 00:00:00', $ts1), date('Y-m-d 23:59:59', $ts2)];
            }
        }

        // 4. "from <month> <day>" without end date (defaults to till today)
        if (preg_match("/\b(?:from|since)\s+($monthsRegex)\s+(\d{1,2})(?:st|nd|rd|th)?(?:\s+(20\d\d))?\b/i", $clean, $m)) {
            $mName = $m[1];
            $day   = $m[2];
            $yr    = !empty($m[3]) ? $m[3] : date('Y');
            $ts    = strtotime("{$day} {$mName} {$yr}");
            if ($ts !== false) {
                return [date('Y-m-d 00:00:00', $ts), date('Y-m-d 23:59:59')];
            }
        }
        if (preg_match("/\b(?:from|since)\s+(\d{1,2})(?:st|nd|rd|th)?\s+($monthsRegex)(?:\s+(20\d\d))?\b/i", $clean, $m)) {
            $day   = $m[1];
            $mName = $m[2];
            $yr    = !empty($m[3]) ? $m[3] : date('Y');
            $ts    = strtotime("{$day} {$mName} {$yr}");
            if ($ts !== false) {
                return [date('Y-m-d 00:00:00', $ts), date('Y-m-d 23:59:59')];
            }
        }

        return null;
    }

    private static function formatStart(string $d): string
    {
        $d = trim($d);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return "{$d} 00:00:00";
        }
        return date('Y-m-d H:i:s', strtotime($d));
    }

    private static function formatEnd(string $d): string
    {
        $d = trim($d);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return "{$d} 23:59:59";
        }
        return date('Y-m-d H:i:s', strtotime($d));
    }
}
