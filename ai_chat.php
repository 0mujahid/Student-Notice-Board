<?php
include __DIR__ . '/db.php';
require_once __DIR__ . '/config_helpers.php';

header('Content-Type: application/json');

function respondJson($reply) {
    echo json_encode(['reply' => $reply]);
    exit;
}

function normalizeForMatch($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s]+/', ' ', $text);
    $text = preg_replace('/\s+/', ' ', $text);
    return trim($text);
}

function extractKeywords($question) {
    $stopWords = [
        'a', 'an', 'and', 'are', 'about', 'any', 'be', 'board', 'date', 'for', 'from',
        'give', 'have', 'how', 'i', 'in', 'is', 'latest', 'me', 'notice', 'notices',
        'of', 'on', 'or', 'please', 'show', 'tell', 'the', 'this', 'to', 'was', 'what',
        'when', 'where', 'which', 'who', 'will', 'with'
    ];

    $parts = preg_split('/\s+/', normalizeForMatch($question));
    $keywords = [];

    foreach ($parts as $part) {
        if ($part === '' || strlen($part) < 3 || in_array($part, $stopWords, true)) {
            continue;
        }

        $keywords[] = $part;
    }

    return array_values(array_unique($keywords));
}

function containsDateLikeText($text) {
    return preg_match('/\b\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}\b|\b\d{1,2}\s+[a-z]+\s+\d{4}\b/i', $text) === 1;
}

function splitIntoSegments($text) {
    $normalized = preg_replace("/\r\n|\r/", "\n", trim($text));
    if ($normalized === '') {
        return [];
    }

    $segments = preg_split('/\n+|(?<=[.!?])\s+/', $normalized);
    return array_values(array_filter(array_map('trim', $segments)));
}

function summarizeNotice(array $notice, array $keywords, $preferDates = false) {
    $segments = splitIntoSegments($notice['message']);
    $picked = [];

    foreach ($segments as $segment) {
        $segmentMatch = normalizeForMatch($segment);
        $matchesKeyword = false;

        foreach ($keywords as $keyword) {
            if ($keyword !== '' && strpos($segmentMatch, $keyword) !== false) {
                $matchesKeyword = true;
                break;
            }
        }

        if ($preferDates && containsDateLikeText($segment)) {
            $picked[] = $segment;
            continue;
        }

        if ($matchesKeyword) {
            $picked[] = $segment;
        }

        if (count($picked) >= 2) {
            break;
        }
    }

    if (count($picked) === 0) {
        foreach ($segments as $segment) {
            if ($preferDates && containsDateLikeText($segment)) {
                $picked[] = $segment;
            }

            if (count($picked) >= 2) {
                break;
            }
        }
    }

    if (count($picked) === 0) {
        $picked = array_slice($segments, 0, 2);
    }

    $reply = 'Based on the notice "' . $notice['title'] . '", ' . implode(' ', $picked);

    if (!empty($notice['expiry_date'])) {
        $reply .= ' Expiry date: ' . date('d M Y', strtotime($notice['expiry_date'])) . '.';
    }

    $reply .= ' Category: ' . $notice['category'] . '.';
    $reply .= ' Posted: ' . date('d M Y h:i A', strtotime($notice['created_at'])) . '.';

    return $reply;
}

function buildLocalReply($question, array $noticeRows) {
    if (count($noticeRows) === 0) {
        return 'There are no notices on the board yet.';
    }

    $normalizedQuestion = normalizeForMatch($question);
    $keywords = extractKeywords($question);
    $preferDates = preg_match('/\b(date|when|start|starting|schedule|deadline|exam)\b/i', $question) === 1;
    $asksForLatest = preg_match('/\b(latest|newest|recent)\b/i', $question) === 1;

    if ($asksForLatest) {
        return summarizeNotice($noticeRows[0], $keywords, $preferDates);
    }

    $bestNotice = null;
    $bestScore = -1;

    foreach ($noticeRows as $notice) {
        $title = normalizeForMatch($notice['title']);
        $message = normalizeForMatch($notice['message']);
        $category = normalizeForMatch($notice['category']);
        $combined = trim($title . ' ' . $message . ' ' . $category);
        $score = 0;

        if ($normalizedQuestion !== '' && strpos($combined, $normalizedQuestion) !== false) {
            $score += 12;
        }

        foreach ($keywords as $keyword) {
            if (strpos($title, $keyword) !== false) {
                $score += 5;
            }
            if (strpos($category, $keyword) !== false) {
                $score += 3;
            }
            if (strpos($message, $keyword) !== false) {
                $score += 2;
            }
        }

        if ($preferDates && containsDateLikeText($notice['message'])) {
            $score += 3;
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $bestNotice = $notice;
        }
    }

    if ($bestNotice === null || $bestScore <= 0) {
        return 'I could not find relevant information in the current notices.';
    }

    return summarizeNotice($bestNotice, $keywords, $preferDates);
}

function askGroq($apiKey, $prompt) {
    $payload = [
        'model' => 'llama-3.3-70b-versatile',
        'messages' => [
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ]
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlError !== '' || $httpCode >= 400) {
        return null;
    }

    $responseData = json_decode($response, true);
    if (!isset($responseData['choices'][0]['message']['content'])) {
        return null;
    }

    return trim((string) $responseData['choices'][0]['message']['content']);
}

$data = json_decode(file_get_contents('php://input'), true);
$question = isset($data['question']) ? trim((string) $data['question']) : '';

if ($question === '') {
    respondJson('Please ask a question.');
}

$result = mysqli_query(
    $conn,
    "SELECT title, message, category, created_at, expiry_date FROM notices ORDER BY created_at DESC"
);

if ($result === false) {
    respondJson('Could not read notices right now. Please try again.');
}

$noticeRows = [];
$notices = [];

while ($row = mysqli_fetch_assoc($result)) {
    $noticeRows[] = $row;
    $notices[] = "Title: " . $row['title'] .
        "\nMessage: " . $row['message'] .
        "\nCategory: " . $row['category'] .
        "\nPosted: " . $row['created_at'];
}

if (count($noticeRows) === 0) {
    respondJson('There are no notices on the board yet.');
}

$config = loadAppConfig();
$apiKey = trim((string) $config['GROQ_API_KEY']);

if ($apiKey === '') {
    $envApiKey = getenv('GROQ_API_KEY');
    if ($envApiKey !== false) {
        $apiKey = trim((string) $envApiKey);
    }
}

if ($apiKey === '') {
    respondJson(buildLocalReply($question, $noticeRows));
}

$noticesText = implode("\n\n", $notices);
$prompt = "You are a helpful assistant for a university noticeboard. Answer the student's question based only on the notices below. If the answer is not in the notices, say you could not find relevant information.\n\nNotices:\n$noticesText\n\nStudent question: $question";

$groqReply = askGroq($apiKey, $prompt);

if ($groqReply === null || $groqReply === '') {
    respondJson(buildLocalReply($question, $noticeRows));
}

respondJson($groqReply);
?>
