<?php

/**
 * Robust JSON extractor — handles all Gemini response quirks:
 * 1. Markdown fences: ```json ... ``` or ``` ... ```
 * 2. Leading garbage characters before JSON
 * 3. Truncated JSON (bài dài bị cắt ngang)
 * 4. Text after closing brace
 */
function extract_json(string $text): ?array {
    // Step 1: Strip markdown fences nếu có
    // Handles: ```json {...} ``` hoặc ``` {...} ```
    if (preg_match('/```(?:json)?\s*(\{[\s\S]*?\})\s*```/i', $text, $m)) {
        $candidate = $m[1];
        $result = json_decode($candidate, true);
        if ($result !== null) return $result;
    }

    // Step 2: Tìm JSON object bằng cách đếm ngoặc — chính xác hơn regex greedy
    $start = strpos($text, '{');
    if ($start === false) return null;

    $depth = 0;
    $in_string = false;
    $escape = false;
    $len = strlen($text);
    $end = null;

    for ($i = $start; $i < $len; $i++) {
        $ch = $text[$i];

        if ($escape) {
            $escape = false;
            continue;
        }

        if ($ch === '\\' && $in_string) {
            $escape = true;
            continue;
        }

        if ($ch === '"') {
            $in_string = !$in_string;
            continue;
        }

        if ($in_string) continue;

        if ($ch === '{') $depth++;
        elseif ($ch === '}') {
            $depth--;
            if ($depth === 0) {
                $end = $i;
                break;
            }
        }
    }

    // Step 3: Nếu tìm được JSON hoàn chỉnh
    if ($end !== null) {
        $candidate = substr($text, $start, $end - $start + 1);
        $result = json_decode($candidate, true);
        if ($result !== null) return $result;

        // json_decode fail → thử fix escaped unicode/newlines
        $candidate = fix_json_string($candidate);
        $result = json_decode($candidate, true);
        if ($result !== null) return $result;
    }

    // Step 4: JSON bị truncated (bị cắt ngang) — thử repair
    if ($end === null && $start !== false) {
        $partial = substr($text, $start);
        $repaired = repair_truncated_json($partial);
        if ($repaired !== null) return $repaired;
    }

    return null;
}

/**
 * Fix common JSON string issues từ Gemini output
 */
function fix_json_string(string $json): string {
    // Fix literal newlines bên trong string values → \n
    // Chỉ fix newlines không được escape trong string context
    return preg_replace_callback(
        '/"((?:[^"\\\\]|\\\\.)*)"/s',
        function($m) {
            $val = $m[1];
            // Replace literal newlines với \n (nếu chưa escaped)
            $val = str_replace(["\r\n", "\r", "\n"], '\n', $val);
            // Replace literal tabs
            $val = str_replace("\t", '\t', $val);
            return '"' . $val . '"';
        },
        $json
    );
}

/**
 * Cố gắng repair JSON bị truncated bằng cách đóng tất cả ngoặc còn mở.
 * Đủ để recover article_html dù bị cắt giữa chừng.
 */
function repair_truncated_json(string $partial): ?array {
    // Tìm tất cả keys đã parse được
    // Chiến lược: đóng string hiện tại nếu đang mở, rồi đóng object
    $text = rtrim($partial);

    // Đếm depth
    $depth = 0;
    $in_string = false;
    $escape = false;
    $len = strlen($text);

    for ($i = 0; $i < $len; $i++) {
        $ch = $text[$i];
        if ($escape) { $escape = false; continue; }
        if ($ch === '\\' && $in_string) { $escape = true; continue; }
        if ($ch === '"') { $in_string = !$in_string; continue; }
        if ($in_string) continue;
        if ($ch === '{') $depth++;
        elseif ($ch === '}') $depth--;
    }

    // Nếu đang trong string → đóng string trước
    $suffix = '';
    if ($in_string) {
        $suffix .= '"';
    }

    // Đóng tất cả object còn mở
    $suffix .= str_repeat('}', max(0, $depth));

    $repaired = $text . $suffix;
    $result = json_decode($repaired, true);
    if ($result !== null) return $result;

    // Thử thêm fix string issues
    $repaired = fix_json_string($repaired);
    return json_decode($repaired, true) ?: null;
}

// ─────────────────────────────────────────────────────────────────────────────

function call_openrouter(string $system_prompt, string $user_prompt, int $max_tokens = 4000): string {
    $api_key = getenv('OPENROUTER_API_KEY');
    if (!$api_key) {
        $api_key = $_ENV['OPENROUTER_API_KEY'] ?? '';
    }
    if (!$api_key) {
        throw new Exception('OPENROUTER_API_KEY not set. Check your .env file.');
    }

    // Clean invalid UTF-8 trước khi encode
    $system_prompt = mb_convert_encoding($system_prompt, 'UTF-8', 'UTF-8');
    $user_prompt   = mb_convert_encoding($user_prompt,   'UTF-8', 'UTF-8');

    $payload = json_encode([
        'model' => 'google/gemini-2.5-flash',
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_prompt],
        ],
        'temperature' => 0.7,
        'max_tokens' => $max_tokens,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        throw new Exception('Failed to encode API payload: ' . json_last_error_msg());
    }

    $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $api_key,
            'Content-Type: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curl_error) {
        throw new Exception("cURL error: $curl_error");
    }
    if ($http_code !== 200) {
        throw new Exception("API error $http_code: " . substr($response, 0, 500));
    }

    $data = json_decode($response, true);
    if (!$data || !isset($data['choices'][0]['message']['content'])) {
        throw new Exception('Invalid API response: ' . substr($response, 0, 300));
    }

    // Strip leading garbage characters (BOM, zero-width spaces, etc.)
    $content = $data['choices'][0]['message']['content'];
    $content = preg_replace('/^[\x00-\x08\x0B\x0C\x0E-\x1F\xEF\xBB\xBF]+/', '', $content);
    return trim($content);
}

// ─────────────────────────────────────────────────────────────────────────────

function call_rewrite_api(string $original_article, string $article_type = '', int $target_words = 0): array {

    // ── Step 1: Generate keywords ──────────────────────────────────────────
    $kw_system = 'You find search keywords for articles. Reply with only JSON, no markdown.';

    $article_excerpt = substr($original_article, 0, 1500);
    $kw_user = <<<EOT
What is this article about? What would someone type into Google to find it?

$article_excerpt

Reply with ONLY this JSON (no markdown fences, no extra text):
{"focus_keyword":"2-5 word search phrase","secondary_keywords":["kw1","kw2"],"keyword_reasoning":"why people search for this"}
EOT;

    $kw_text = call_openrouter($kw_system, $kw_user, 300);

    $keywords = extract_json($kw_text);
    if (!$keywords) {
        throw new Exception('Could not parse keywords from response: ' . substr($kw_text, 0, 300));
    }

    $focus_keyword      = $keywords['focus_keyword']      ?? '';
    $secondary_keywords = $keywords['secondary_keywords'] ?? [];
    $keyword_reasoning  = $keywords['keyword_reasoning']  ?? '';

    // ── Sanitize article text ────────────────────────────────────────────────
    $article_text = $original_article;
    $article_text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $article_text);
    $article_text = preg_replace('/\n{3,}/', "\n\n", $article_text);
    $article_text = preg_replace('/ {2,}/', ' ', $article_text);
    $article_text = substr(trim($article_text), 0, 4000);
    if (!mb_check_encoding($article_text, 'UTF-8')) {
        $article_text = mb_convert_encoding($article_text, 'UTF-8', 'UTF-8');
    }

    $sec_kw_str    = implode(', ', $secondary_keywords);
    $kw_first_word = explode(' ', $focus_keyword)[0];

    // ── Step 2a: Generate title, meta, slug (JSON nhỏ — không bao giờ bị cắt) ──
    $meta_system = 'You are an SEO expert. Reply with ONLY valid JSON, no markdown, no extra text.';

    $meta_user = <<<EOT
Generate SEO metadata for an article about: "$focus_keyword"
Secondary keywords: $sec_kw_str

RULES:
- title: MUST start with "$focus_keyword" + colon/dash + power word. Example: "$focus_keyword: The Ultimate Honest Review"
- meta_description: 150-160 chars, starts with "$focus_keyword"
- url_slug: focus keyword with hyphens, under 75 chars. Example: "$kw_first_word-review-guide"

Reply ONLY with this JSON (no markdown):
{"title":"...","meta_description":"...","url_slug":"..."}
EOT;

    $meta_text = call_openrouter($meta_system, $meta_user, 400);
    $meta = extract_json($meta_text);
    if (!$meta) {
        throw new Exception('Could not parse meta JSON: ' . substr($meta_text, 0, 200));
    }

    // ── Step 2b: Generate article HTML (plain HTML — không nhét vào JSON) ────
    $html_system = 'You rewrite articles as clean SEO-optimized HTML. Output ONLY the HTML content — no JSON, no markdown, no explanations, no code fences. Start directly with <h1>.';

    $html_user = <<<EOT
REWRITE THE FOLLOWING ARTICLE as clean HTML. Keep the same topic, same main points, same meaning.

FOCUS KEYWORD: "$focus_keyword"
SECONDARY KEYWORDS: $sec_kw_str
TITLE (use exactly): {$meta['title']}

SEO RULES:
1. Start with <h1>{$meta['title']}</h1>
2. Use "$focus_keyword" in the very first <p> sentence.
3. Use "$focus_keyword" naturally 5-8 times total.
4. Use <h2> and <h3> subheadings containing focus/secondary keywords.
5. Use all secondary keywords at least once: $sec_kw_str
6. Short paragraphs: 2-4 sentences each.
7. Use <ul> or <ol> lists where appropriate.
8. End with a <h2>Verdict</h2> or <h2>Conclusion</h2> section.

ARTICLE TO REWRITE:
---
$article_text
---

Output ONLY the HTML, starting with <h1>. No JSON. No markdown. No explanations.
EOT;

    $article_html = call_openrouter($html_system, $html_user, 6000);

    // Strip markdown fences nếu AI vẫn wrap HTML
    $article_html = preg_replace('/^```(?:html)?\s*/i', '', trim($article_html));
    $article_html = preg_replace('/\s*```$/', '', $article_html);
    $article_html = trim($article_html);

    if (empty($article_html) || strlen($article_html) < 100) {
        throw new Exception('Rewrite HTML too short or empty');
    }

    // ── Assemble result ───────────────────────────────────────────────────────
    $result = [
        'title'            => $meta['title']            ?? '',
        'meta_description' => $meta['meta_description'] ?? '',
        'url_slug'         => ltrim($meta['url_slug'] ?? '', '/'),
        'article_html'     => $article_html,
        'focus_keyword'    => $focus_keyword,
        'secondary_keywords' => $secondary_keywords,
        'keyword_reasoning'  => $keyword_reasoning,
    ];

    return $result;
}

// ─────────────────────────────────────────────────────────────────────────────

function get_openrouter_usage(): array {
    $api_key = getenv('OPENROUTER_API_KEY');
    if (!$api_key) {
        return ['error' => 'No API key'];
    }

    $ch = curl_init('https://openrouter.ai/api/v1/auth/key');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $api_key],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        return ['error' => "API returned $http_code"];
    }

    $raw = json_decode($response, true);
    $data = $raw['data'] ?? $raw;

    return [
        'usage'           => round($data['usage']           ?? 0, 6),
        'limit'           => round($data['limit']           ?? 0, 6),
        'limit_remaining' => round($data['limit_remaining'] ?? 0, 6),
    ];
}