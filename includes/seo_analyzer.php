<?php

$POWER_WORDS = [
    'ultimate', 'essential', 'proven', 'best', 'top', 'complete', 'comprehensive',
    'exclusive', 'powerful', 'amazing', 'incredible', 'secret', 'revealed',
    'guaranteed', 'simple', 'easy', 'fast', 'quick', 'instant', 'free',
    'new', 'revolutionary', 'breakthrough', 'expert', 'advanced', 'perfect',
    'stunning', 'brilliant', 'genius', 'epic', 'unstoppable', 'unforgettable',
    'critical', 'crucial', 'vital', 'must-have', 'game-changing', 'life-changing',
    'unleash', 'dominate', 'master', 'transform', 'boost', 'supercharge',
    'skyrocket', 'explode', 'crush', 'destroy', 'unlock', 'discover',
    'hack', 'trick', 'hidden', 'little-known', 'surprising',
    'shocking', 'unbelievable', 'remarkable', 'extraordinary', 'phenomenal',
];

function strip_html_tags($html) {
    return trim(strip_tags($html));
}

function count_keyword_occurrences($text, $keyword) {
    return preg_match_all('/' . preg_quote($keyword, '/') . '/i', $text);
}

function get_keyword_density($text, $keyword) {
    $words = str_word_count($text);
    if ($words === 0) return 0.0;
    $kw_count = count_keyword_occurrences($text, $keyword);
    $kw_words = str_word_count($keyword);
    return round(($kw_count * $kw_words / $words) * 100, 2);
}

function extract_headings($html) {
    preg_match_all('/<h1[^>]*>(.*?)<\/h1>/is', $html, $h1);
    preg_match_all('/<h2[^>]*>(.*?)<\/h2>/is', $html, $h2);
    preg_match_all('/<h3[^>]*>(.*?)<\/h3>/is', $html, $h3);
    return [$h1[1] ?? [], $h2[1] ?? [], $h3[1] ?? []];
}

function extract_paragraphs($html) {
    preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $html, $matches);
    return $matches[1] ?? [];
}

function extract_images($html) {
    preg_match_all('/<img[^>]*>/i', $html, $matches);
    return $matches[0] ?? [];
}

function check_keyword_in_alt_text($images, $keyword) {
    $kw_lower = strtolower($keyword);
    foreach ($images as $img) {
        if (preg_match('/alt=["\']([^"\']*)["\']/i', $img, $alt)) {
            $alt_lower = strtolower($alt[1]);
            // Check full keyword or first word of keyword
            if (stripos($alt_lower, $kw_lower) !== false) return true;
            $first_word = explode(' ', $kw_lower)[0];
            if (strlen($first_word) >= 3 && strpos($alt_lower, $first_word) !== false) return true;
        }
    }
    return false;
}

function check_power_words($text) {
    global $POWER_WORDS;
    $text_lower = strtolower($text);
    $found = [];
    foreach ($POWER_WORDS as $w) {
        if (strpos($text_lower, $w) !== false) $found[] = $w;
    }
    return $found;
}

function analyze_seo($article_html, $focus_keyword, $secondary_keywords = [], $meta_description = '', $url_slug = '') {
    $plain_text = strip_html_tags($article_html);
    $word_count = str_word_count($plain_text);
    [$h1, $h2, $h3] = extract_headings($article_html);
    $paragraphs = extract_paragraphs($article_html);
    $images = extract_images($article_html);

    $seo_title = !empty($h1) ? strip_tags($h1[0]) : '';
    $checks = [];

    // 1. Focus Keyword in SEO Title
    $kw_in_title = stripos($seo_title, $focus_keyword) !== false;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Focus Keyword in SEO Title',
        'passed' => $kw_in_title,
        'message' => $kw_in_title ? 'Focus keyword found in SEO title.' : "Add \"$focus_keyword\" to the SEO title.",
    ];

    // 2. Focus Keyword in Meta Description
    $kw_in_meta = $meta_description && stripos($meta_description, $focus_keyword) !== false;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Focus Keyword in Meta Description',
        'passed' => $kw_in_meta,
        'message' => $kw_in_meta ? 'Focus keyword found in meta description.' : "Add \"$focus_keyword\" to your SEO meta description.",
    ];

    // 3. Focus Keyword in URL
    $kw_in_url = $url_slug && stripos($url_slug, str_replace(' ', '-', $focus_keyword)) !== false;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Focus Keyword in URL',
        'passed' => $kw_in_url,
        'message' => $kw_in_url ? 'Focus keyword found in URL slug.' : "Add \"$focus_keyword\" to the URL slug.",
    ];

    // 4. Focus Keyword at Beginning of Content
    $first_100 = strtolower(implode(' ', array_slice(str_word_count($plain_text, 1), 0, 100)));
    $kw_at_beginning = stripos($first_100, $focus_keyword) !== false;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Focus Keyword at Beginning of Content',
        'passed' => $kw_at_beginning,
        'message' => $kw_at_beginning ? 'Focus keyword appears near the beginning.' : "Use \"$focus_keyword\" at the beginning of your content.",
    ];

    // 5. Focus Keyword in Content
    $kw_in_content = stripos($plain_text, $focus_keyword) !== false;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Focus Keyword in Content',
        'passed' => $kw_in_content,
        'message' => $kw_in_content ? 'Focus keyword found in content.' : "Use \"$focus_keyword\" in the content.",
    ];

    // 6. Content Length
    $min_words = 150;
    $content_ok = $word_count >= $min_words;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Content Length',
        'passed' => $content_ok,
        'message' => $content_ok ? "Content is $word_count words long. Good!" : "Content is $word_count words long. Consider using at least $min_words words.",
    ];

    // 7. Keyword Density
    $density = get_keyword_density($plain_text, $focus_keyword);
    $density_ok = $density >= 0.2 && $density <= 8.0;
    $checks[] = [
        'category' => 'Basic SEO',
        'name' => 'Keyword Density',
        'passed' => $density_ok,
        'message' => $density_ok ? "Keyword density is $density%. Good!" : "Keyword density is $density%. Aim for around 1% keyword density.",
    ];

    // 8. Image Alt Text
    $has_alt_kw = check_keyword_in_alt_text($images, $focus_keyword);
    $checks[] = [
        'category' => 'Additional',
        'name' => 'Image with Focus Keyword as Alt Text',
        'passed' => $has_alt_kw,
        'message' => $has_alt_kw ? 'Image with focus keyword alt text found.' : "Add an image with \"$focus_keyword\" as alt text.",
    ];

    // 9. URL Length
    $url_ok = $url_slug && strlen($url_slug) <= 100;
    $checks[] = [
        'category' => 'Additional',
        'name' => 'URL Length',
        'passed' => $url_ok,
        'message' => $url_ok ? 'URL is ' . strlen($url_slug) . ' characters. Good!' : ($url_slug ? 'URL is ' . strlen($url_slug) . ' characters. Consider shortening it.' : 'No URL slug provided.'),
    ];

    // 10. Secondary Keywords (check if at least one word from each keyword exists)
    $sec_kw_results = [];
    $sec_kw_found_count = 0;
    $sec_kw_total = 0;
    foreach ($secondary_keywords as $skw) {
        $skw = trim($skw);
        if (!$skw) continue;
        $sec_kw_total++;
        $found = stripos($plain_text, $skw) !== false;
        // If exact match fails, check if any individual word (3+ chars) from the keyword exists
        if (!$found) {
            $words = explode(' ', strtolower($skw));
            foreach ($words as $w) {
                if (strlen($w) >= 3 && stripos($plain_text, $w) !== false) {
                    $found = true;
                    break;
                }
            }
        }
        $sec_kw_results[] = ['keyword' => $skw, 'found' => $found];
        if ($found) $sec_kw_found_count++;
    }
    // Pass if at least half of secondary keywords are found
    $sec_kw_all = $sec_kw_total > 0 ? ($sec_kw_found_count >= ceil($sec_kw_total / 2)) : true;
    $checks[] = [
        'category' => 'Additional',
        'name' => 'Secondary Keywords in Content',
        'passed' => $sec_kw_all,
        'message' => $sec_kw_all ? "All secondary keywords found in content ($sec_kw_found_count/$sec_kw_total)." : "Some secondary keywords are missing ($sec_kw_found_count/$sec_kw_total found).",
    ];

    // 11. Keyword Near Beginning of Title (check first 5 words for more flexibility)
    $title_lower = strtolower($seo_title);
    $kw_lower = strtolower($focus_keyword);
    $kw_near_start = strpos($title_lower, $kw_lower) !== false && strpos($title_lower, $kw_lower) < strlen($seo_title) * 0.4;
    // Also check if first word of keyword matches first word of title
    $kw_first_word = explode(' ', $kw_lower)[0];
    $title_first_word = strtolower(str_word_count($seo_title, 1)[0] ?? '');
    if (!$kw_near_start && $kw_first_word === $title_first_word) {
        $kw_near_start = true;
    }
    $checks[] = [
        'category' => 'Title Readability',
        'name' => 'Keyword Near Beginning of Title',
        'passed' => $kw_near_start,
        'message' => $kw_near_start ? 'Focus keyword is near the beginning of the title.' : 'Use the focus keyword near the beginning of the SEO title.',
    ];

    // 12. Power Words in Title
    $power_found = check_power_words($seo_title);
    $has_power = !empty($power_found);
    $checks[] = [
        'category' => 'Title Readability',
        'name' => 'Power Words in Title',
        'passed' => $has_power,
        'message' => $has_power ? 'Title contains power word(s): ' . implode(', ', $power_found) : "Your title doesn't contain a power word. Add at least one.",
    ];

    // 13. Short Paragraphs
    $long_paras = [];
    foreach ($paragraphs as $i => $p) {
        if (str_word_count(strip_tags($p)) > 150) $long_paras[] = $i + 1;
    }
    $short_paras = empty($long_paras);
    $checks[] = [
        'category' => 'Content Readability',
        'name' => 'Short Paragraphs',
        'passed' => $short_paras,
        'message' => $short_paras ? 'You are using short paragraphs. Good!' : 'Paragraph(s) ' . implode(', ', $long_paras) . ' are too long. Keep under 150 words.',
    ];

    // 14. Has Images/Video
    $has_media = !empty($images) || stripos($article_html, 'youtube') !== false || stripos($article_html, 'video') !== false;
    $checks[] = [
        'category' => 'Content Readability',
        'name' => 'Contains Images or Video',
        'passed' => $has_media,
        'message' => $has_media ? 'Content contains images and/or video(s).' : 'Add images or video to your content.',
    ];

    // 15. Proper Heading Structure
    $has_headings = !empty($h2) || !empty($h3);
    $checks[] = [
        'category' => 'Content Readability',
        'name' => 'Uses Headings (H2/H3)',
        'passed' => $has_headings,
        'message' => $has_headings ? 'Content uses ' . count($h2) . ' H2 and ' . count($h3) . ' H3 headings.' : 'Add H2/H3 headings to structure your content.',
    ];

    // Calculate score
    $passed = 0;
    foreach ($checks as $c) { if ($c['passed']) $passed++; }
    $total = count($checks);
    $score = $total > 0 ? round(($passed / $total) * 100) : 0;

    return [
        'score' => $score,
        'passed' => $passed,
        'total' => $total,
        'word_count' => $word_count,
        'keyword_density' => $density,
        'checks' => $checks,
    ];
}
