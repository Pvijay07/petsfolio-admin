<?php

namespace App\Services;

class ClientCallRatingService
{
    /**
     * Normalize raw AI client-provider call analysis payload for DB storage.
     *
     * @param array $rawAnalysis Output from analyze_client_call.py
     * @param string $defaultService Default booked service (walking, grooming, training, sitting)
     * @return array Formatted array matching call_analysis table schema
     */
    public function formatAnalysisPayload(array $rawAnalysis, string $defaultService = 'walking'): array
    {
        $transcript        = $rawAnalysis['transcript'] ?? '';
        $summary           = $rawAnalysis['summary'] ?? '';
        $serviceType       = strtolower($rawAnalysis['service_type'] ?? $defaultService);

        // Policy violation flags
        $offPlatformPayment    = (!empty($rawAnalysis['off_platform_payment']) || !empty($rawAnalysis['platform_bypass']) || !empty($rawAnalysis['gst_bypass'])) ? 1 : 0;
        $contactSharing        = !empty($rawAnalysis['contact_sharing']) ? 1 : 0;
        if (!$contactSharing && $this->detectContactSharingFromTranscript($transcript)) {
            $contactSharing = 1;
        }
        $outsideServiceRequest = !empty($rawAnalysis['outside_service_request']) ? 1 : 0;
        $refundRequested       = !empty($rawAnalysis['refund_requested']) ? 1 : 0;
        $hasComplaint          = !empty($rawAnalysis['has_complaint']) ? 1 : 0;
        $hasAbuse              = (!empty($rawAnalysis['inappropriate_language']) || !empty($rawAnalysis['has_abuse'])) ? 1 : 0;

        // Sentiments (preserve Non-Compliant for provider)
        $rawCustSent = $rawAnalysis['customer_sentiment'] ?? '';
        $rawProvSent = $rawAnalysis['provider_sentiment'] ?? '';

        if (!empty($rawCustSent)) {
            $customerSentiment = ucfirst(strtolower($rawCustSent));
        } else {
            $customerSentiment = ($hasComplaint || $hasAbuse || $refundRequested) ? 'Negative' : 'Positive';
        }

        if ($offPlatformPayment || $contactSharing) {
            $providerSentiment = 'Non-Compliant';
        } elseif (!empty($rawProvSent)) {
            if (strtolower($rawProvSent) === 'non-compliant' || strtolower($rawProvSent) === 'non_compliant') {
                $providerSentiment = 'Non-Compliant';
            } else {
                $providerSentiment = ucfirst(strtolower($rawProvSent));
            }
        } else {
            if ($hasAbuse) {
                $providerSentiment = 'Negative';
            } else {
                $providerSentiment = 'Positive';
            }
        }

        // Service relevance metrics
        $serviceRelevanceScore = isset($rawAnalysis['service_relevance_score']) ? (float)$rawAnalysis['service_relevance_score'] : 9.0;
        $serviceRelatedPct     = isset($rawAnalysis['service_related_pct']) ? (float)$rawAnalysis['service_related_pct'] : 90.0;
        $unrelatedPct          = isset($rawAnalysis['unrelated_pct']) ? (float)$rawAnalysis['unrelated_pct'] : max(0.0, 100.0 - $serviceRelatedPct);

        // Policy violations (Contact Sharing, Off-Platform Pay) must NEVER be 100% relevant / clean!
        if ($offPlatformPayment || $contactSharing) {
            $serviceRelatedPct = min($serviceRelatedPct, 80.0);
            $unrelatedPct = max($unrelatedPct, 20.0);
            $serviceRelevanceScore = min($serviceRelevanceScore, 8.0);
        }

        // Overall rating calculation & category
        if (isset($rawAnalysis['ai_rating_score'])) {
            $overallRating = (float)$rawAnalysis['ai_rating_score'];
        } elseif (isset($rawAnalysis['overall_rating'])) {
            $overallRating = (float)$rawAnalysis['overall_rating'];
        } else {
            $overallRating = max(1.0, min(10.0, round($serviceRelevanceScore, 1)));
        }

        // Determine AI Rating Category (good, review_recommended, critical)
        $rawCategory = strtolower((string)($rawAnalysis['ai_rating_category'] ?? $rawAnalysis['overall_ai_rating'] ?? ''));
        if (str_contains($rawCategory, 'critical') || str_contains($rawCategory, '🔴')) {
            $aiRatingCategory = 'critical';
        } elseif (str_contains($rawCategory, 'review') || str_contains($rawCategory, '🟡') || str_contains($rawCategory, 'warning')) {
            $aiRatingCategory = 'review_recommended';
        } elseif (str_contains($rawCategory, 'good') || str_contains($rawCategory, '🟢') || str_contains($rawCategory, 'success')) {
            $aiRatingCategory = 'good';
        } else {
            $aiRatingCategory = 'good';
        }

        $isDropped = str_starts_with($transcript, '[CALL_TOO_SHORT]');

        // Level 4 Critical Policy Violations strictly force Critical category and low score
        if ($isDropped) {
            $aiRatingCategory   = 'review_recommended';
            $overallRating      = 0.0;
            $adminAlertRequired = 0;
            $riskScore          = 0;
            $communication      = 0;
            $professionalism    = 0;
            $empathy            = 0;
            $compliance         = 0;
        } elseif ($offPlatformPayment || $contactSharing || $hasAbuse || ($hasComplaint && $refundRequested) || str_contains($rawCategory, 'critical')) {
            $aiRatingCategory = 'critical';
            $overallRating = min($overallRating, 3.5);
            $adminAlertRequired = 1;
            $riskScore = 9;
            $communication   = $hasAbuse ? 2 : ($hasComplaint ? 5 : (int)($rawAnalysis['communication'] ?? 8));
            $professionalism = ($offPlatformPayment || $contactSharing) ? 2 : ($hasAbuse ? 2 : (int)($rawAnalysis['professionalism'] ?? 8));
            $empathy         = $hasComplaint ? 4 : (int)($rawAnalysis['empathy'] ?? 8);
            $compliance      = ($offPlatformPayment || $contactSharing) ? 1 : (int)($rawAnalysis['compliance'] ?? 9);
        } elseif ($hasComplaint || $refundRequested || $outsideServiceRequest || $unrelatedPct > 15.0 || str_contains($rawCategory, 'review') || $overallRating < 8.0) {
            $aiRatingCategory = 'review_recommended';
            $overallRating = max(4.0, min($overallRating, 6.8));
            $adminAlertRequired = 1;
            $riskScore = 5;
            $communication   = $hasAbuse ? 2 : ($hasComplaint ? 5 : (int)($rawAnalysis['communication'] ?? 8));
            $professionalism = ($offPlatformPayment || $contactSharing) ? 2 : ($hasAbuse ? 2 : (int)($rawAnalysis['professionalism'] ?? 8));
            $empathy         = $hasComplaint ? 4 : (int)($rawAnalysis['empathy'] ?? 8);
            $compliance      = ($offPlatformPayment || $contactSharing) ? 1 : (int)($rawAnalysis['compliance'] ?? 9);
        } else {
            $aiRatingCategory = 'good';
            $overallRating = max(8.0, $overallRating);
            $adminAlertRequired = !empty($rawAnalysis['admin_alert_required']) ? 1 : 0;
            $riskScore = 1;
            $communication   = (int)($rawAnalysis['communication'] ?? 8);
            $professionalism = (int)($rawAnalysis['professionalism'] ?? 8);
            $empathy         = (int)($rawAnalysis['empathy'] ?? 8);
            $compliance      = (int)($rawAnalysis['compliance'] ?? 9);
        }

        // Lists & JSON fields
        $serviceTopics           = is_array($rawAnalysis['service_topics'] ?? null) ? $rawAnalysis['service_topics'] : [];
        $importantStatements     = is_array($rawAnalysis['important_statements'] ?? null) ? $rawAnalysis['important_statements'] : [];
        $unrelatedStatements     = is_array($rawAnalysis['unrelated_statements'] ?? null) ? $rawAnalysis['unrelated_statements'] : [];
        $complaintStatements     = is_array($rawAnalysis['complaint_statements'] ?? null) ? $rawAnalysis['complaint_statements'] : [];
        $policyViolations        = is_array($rawAnalysis['policy_violations'] ?? null) ? $rawAnalysis['policy_violations'] : [];
        $alerts                  = is_array($rawAnalysis['alerts'] ?? null) ? $rawAnalysis['alerts'] : [];
        $highlightedConversations= is_array($rawAnalysis['highlighted_conversations'] ?? null) ? $rawAnalysis['highlighted_conversations'] : [];
        $conversationSegments    = is_array($rawAnalysis['conversation_segments'] ?? null) ? $rawAnalysis['conversation_segments'] : [];
        $aiRecommendations       = is_array($rawAnalysis['ai_recommendations'] ?? null) ? $rawAnalysis['ai_recommendations'] : ($rawAnalysis['recommendations'] ?? []);
        $strengths               = is_array($rawAnalysis['strengths'] ?? null) ? $rawAnalysis['strengths'] : [];
        $weaknesses              = is_array($rawAnalysis['weaknesses'] ?? null) ? $rawAnalysis['weaknesses'] : [];

        if ($contactSharing) {
            if (!in_array('Contact Sharing', $policyViolations)) {
                $policyViolations[] = 'Contact Sharing';
            }
            $hasCsAlert = false;
            foreach ($alerts as $al) {
                if (($al['category'] ?? '') === 'Contact Sharing' || ($al['type'] ?? '') === 'Contact Sharing') {
                    $hasCsAlert = true;
                    break;
                }
            }
            if (!$hasCsAlert) {
                $alerts[] = [
                    'type'     => 'Critical Alert',
                    'category' => 'Contact Sharing',
                    'message'  => 'Client and Provider exchanged personal mobile numbers / contact details.',
                    'icon'     => '🔴'
                ];
            }
            if (str_contains($summary, 'No critical compliance concerns') || str_contains($summary, 'highly focused and relevant')) {
                $summary = str_replace(
                    'No critical compliance concerns, policy violations, or unresolved disputes were identified.',
                    'Admin Attention Required: 🚨 Personal phone / direct contact details exchanged off-platform.',
                    $summary
                );
            }
        }

        $tags = ['Client-SP Call', ucfirst($serviceType), ucfirst($aiRatingCategory)];
        if ($offPlatformPayment) $tags[] = 'Off-Platform Payment';
        if ($contactSharing) $tags[] = 'Contact Sharing';
        if ($hasComplaint) $tags[] = 'Complaint';
        if ($refundRequested) $tags[] = 'Refund Request';

        // Extract keywords
        $keywords = $this->extractKeywordsFromText($transcript . ' ' . $summary);

        return [
            'analysis' => [
                'service_type'              => $serviceType,
                'transcript'                => $transcript,
                'summary'                   => $summary,
                'overall_rating'            => min(10.0, max(0.0, $overallRating)),
                'service_relevance_score'   => min(10.0, max(0.0, $serviceRelevanceScore)),
                'service_related_pct'       => min(100.0, max(0.0, $serviceRelatedPct)),
                'unrelated_pct'             => min(100.0, max(0.0, $unrelatedPct)),
                'communication'             => $communication,
                'professionalism'           => $professionalism,
                'empathy'                   => $empathy,
                'compliance'                => $compliance,
                'customer_sentiment'        => $customerSentiment,
                'provider_sentiment'        => $providerSentiment,
                'resolution'                => $hasComplaint ? 'Follow-up Required' : 'Resolved',
                'risk_score'                => $riskScore,
                'ai_rating_category'        => $aiRatingCategory,
                'off_platform_payment'      => $offPlatformPayment,
                'contact_sharing'           => $contactSharing,
                'outside_service_request'   => $outsideServiceRequest,
                'refund_requested'          => $refundRequested,
                'has_complaint'             => $hasComplaint,
                'has_abuse'                 => $hasAbuse,
                'admin_alert_required'      => $adminAlertRequired,
                'admin_review_status'       => 'pending',
                'strengths'                 => json_encode($strengths),
                'weaknesses'                => json_encode($weaknesses),
                'service_topics'            => json_encode($serviceTopics),
                'important_statements'      => json_encode($importantStatements),
                'unrelated_statements'      => json_encode($unrelatedStatements),
                'complaint_statements'      => json_encode($complaintStatements),
                'policy_violations'         => json_encode($policyViolations),
                'highlighted_conversations' => json_encode($highlightedConversations),
                'conversation_segments'     => json_encode($conversationSegments),
                'alerts'                    => json_encode($alerts),
                'recommendations'           => json_encode($aiRecommendations),
                'tags'                      => json_encode($tags),
            ],
            'keywords'       => $keywords,
            'audio_duration' => $rawAnalysis['audio_duration'] ?? 0,
        ];
    }

    /**
     * Keyword extractor for client calls.
     */
    protected function extractKeywordsFromText(string $text): array
    {
        $text = strtolower(strip_tags($text));
        $words = preg_split('/\W+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        $stopWords = [
            'the', 'be', 'to', 'of', 'and', 'a', 'in', 'that', 'have', 'i', 'it', 'for',
            'not', 'on', 'with', 'he', 'as', 'you', 'do', 'at', 'this', 'but', 'his', 'by',
            'from', 'they', 'we', 'say', 'her', 'she', 'or', 'an', 'will', 'my', 'one',
            'all', 'would', 'there', 'their', 'what', 'so', 'up', 'out', 'if', 'about',
            'who', 'get', 'which', 'go', 'me', 'when', 'make', 'can', 'like', 'time', 'no',
            'just', 'him', 'know', 'take', 'people', 'into', 'year', 'your', 'good', 'some',
            'could', 'them', 'see', 'other', 'than', 'then', 'now', 'look', 'only', 'come',
            'its', 'over', 'think', 'also', 'back', 'after', 'use', 'two', 'how', 'our',
            'work', 'first', 'well', 'way', 'even', 'new', 'want', 'because', 'any', 'these',
            'give', 'day', 'most', 'us', 'is', 'are', 'was', 'were', 'been', 'being', 'am',
            'petsfolio', 'hello', 'okay', 'sir', 'yes', 'yeah', 'please', 'thanks', 'thank'
        ];

        $wordCounts = [];
        foreach ($words as $word) {
            if (strlen($word) < 4 || in_array($word, $stopWords)) {
                continue;
            }
            $wordCounts[$word] = ($wordCounts[$word] ?? 0) + 1;
        }

        arsort($wordCounts);
        return array_slice($wordCounts, 0, 10, true);
    }

    /**
     * Deterministic contact sharing detector from transcript (Defense-in-depth safety net).
     */
    public function detectContactSharingFromTranscript(string $transcript): bool
    {
        if (empty(trim($transcript))) {
            return false;
        }

        $norm = str_replace(['\r', '\n'], ["\r", "\n"], $transcript);
        $textLower = strtolower($norm);

        // 1. Check phrase triggers
        $triggers = [
            'personal phone number', 'personal mobile number', 'give me your number', 'take my number',
            'call my personal', 'save my number', 'whatsapp me', 'share your whatsapp', 'my whatsapp number',
            'send on whatsapp', 'message me on whatsapp', 'can i whatsapp you', 'personal email', 'my personal contact',
            'tell me your number', 'what is your number', "what's your number", 'whats your number', 'my number is',
            'my phone number', 'call you directly', 'call me directly', 'share your number', 'give your number',
            'note down my number', 'tell your number', 'your number please', 'share contact', 'share mobile number',
            'note down the number', 'whats your mobile', 'what is your mobile', 'called you', 'calling you directly',
            // Hindi / Hinglish / Urdu
            'aapka number', 'apka number', 'apna number', 'mera number', 'meri number',
            'number boliye', 'number boliyena', 'number bolo', 'number bolna', 'number batao', 'number bataiye',
            'number do', 'number dijiye', 'number de do', 'number de dijiye', 'number le lo', 'number le lijiye',
            'number likho', 'number likhiye', 'number note karo', 'number note kijiye', 'number save karo',
            'number share karo', 'number send karo', 'number bhejo', 'number bhej do', 'number bhej dena',
            'call kiya hu', 'call kiya tha', 'call karta hu', 'call karunga', 'call karungi', 'call karo', 'call kijiye',
            'direct call', 'normal call',
            'location bhejta hu', 'location bhej dunga', 'location bhej do', 'location bhej dena', 'location send karo',
            'location share karo', 'location dal do', 'location daal dena',
            'whatsapp pe bhej do', 'whatsapp pe bhejo', 'whatsapp pe', 'whatsapp karta hu', 'whatsapp kar do', 'whatsapp karo', 'whatsapp number',
            // Telugu
            'నెంబర్', 'నెంబరు', 'నెంబర్ చెప్పండి', 'నెంబర్ ఇవ్వండి', 'నెంబర్ తీసుకోండి', 'కాల్ చేస్తాను', 'నెంబర్ టెక్స్ట్', 'మ్యాప్ టెక్స్ట్',
            'number cheppandi', 'number ivvandi', 'number teesukondi', 'call chestanu', 'call cheyandi'
        ];

        foreach ($triggers as $trig) {
            if (str_contains($textLower, $trig)) {
                return true;
            }
        }

        // 2. Regex for asking/giving phone/number/whatsapp
        $intentPatterns = [
            '/\b(?:aapka|apka|apna|mera|meri|give|share|tell|note|send)\b.*?\b(?:number|no\.?|contact|mobile|phone|whatsapp)\b/i',
            '/\b(?:number|no\.?|contact|mobile|phone|whatsapp)\b.*?\b(?:boliye|boliyena|bolo|batao|bataiye|dijiye|do|likho|likhiye|note|share|send|bhejo|bhej|save|le\s*lo|le\s*lijiye)\b/i',
            '/\b(?:call|phone)\s+(?:kiya|karunga|karungi|karta|karenge|karo|kijiye|cheyandi|chestanu)\b/i',
            '/\b(?:location|map)\b.*?\b(?:bhejta|bhejo|bhej|send|share|text|dal\s*do|daal)\b/i',
            '/\bwhatsapp\b.*?\b(?:pe|me|par|karo|bhejo|send|share|message)\b/i',
            '/\b(?:(?:\+?91[\s-]?)?[6-9]\d{9,12}|\d{10,13}|\d{5}\s*\d{5})\b/'
        ];

        foreach ($intentPatterns as $pat) {
            if (preg_match($pat, $norm)) {
                return true;
            }
        }

        // 3. Chunked digits check across lines
        $lines = preg_split('/\r\n|\r|\n/', $norm);
        $digitLinesCount = 0;
        $allDigits = '';

        foreach ($lines as $l) {
            $cleanLine = trim(preg_replace('/^(?:\[\d+:\d+(?:\s*-\s*\d+:\d+)?\])?\s*(?:Client|Service Provider|SP|Caller|Receiver|Agent)?\s*:\s*/i', '', $l));
            $cleanLine = trim(preg_replace('/\(.*?\)/', '', $cleanLine));
            if (empty($cleanLine)) continue;

            preg_match_all('/\b\d{2,10}\b/', $cleanLine, $matches);
            if (!empty($matches[0])) {
                $numDigits = strlen(implode('', $matches[0]));
                $charLen = strlen(preg_replace('/[\s\.,\-_]+/', '', $cleanLine));
                if ($charLen > 0 && ($numDigits / $charLen) >= 0.5) {
                    $digitLinesCount++;
                    $allDigits .= implode('', $matches[0]);
                }
            }
        }

        if ($digitLinesCount >= 3 && strlen($allDigits) >= 10) {
            return true;
        }

        return false;
    }
}
