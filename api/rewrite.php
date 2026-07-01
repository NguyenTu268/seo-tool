<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/api_client.php';
require_once __DIR__ . '/../includes/seo_analyzer.php';

load_env();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'No data provided']);
    exit;
}

$original_article   = trim($input['article'] ?? '');
$article_html_input = trim($input['article_html_input'] ?? '');
$article_type       = $input['article_type'] ?? 'Blog Post';
$target_words       = intval($input['target_words'] ?? 1000);

if (!$original_article) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide an article to rewrite.']);
    exit;
}

// Extract images from HTML input
$original_images = [];
if ($article_html_input) {
    preg_match_all('/<img[^>]*>/i', $article_html_input, $img_matches);
    foreach (($img_matches[0] ?? []) as $img_tag) {
        $src = $alt = '';
        if (preg_match('/src=["\']([^"\']*)["\']/', $img_tag, $m)) $src = $m[1];
        if (preg_match('/alt=["\']([^"\']*)["\']/', $img_tag, $m)) $alt = $m[1];
        $original_images[] = ['tag' => $img_tag, 'src' => $src, 'alt' => $alt];
    }
}

try {
    $result = call_rewrite_api($original_article, $article_type, $target_words);

    $focus_keyword      = $result['focus_keyword'] ?? '';
    $secondary_keywords = $result['secondary_keywords'] ?? [];
    $keyword_reasoning  = $result['keyword_reasoning'] ?? '';
    $title              = $result['title'] ?? '';
    $meta_description   = $result['meta_description'] ?? '';
    $url_slug           = ltrim($result['url_slug'] ?? '', '/');
    $article_html       = $result['article_html'] ?? '';

    // Xóa toàn bộ thẻ <a> nhưng giữ lại text bên trong
    $article_html = preg_replace('/<a\s[^>]*>(.*?)<\/a>/is', '$1', $article_html);

    // Xóa <img> và <figure> mà AI tự tạo trong output
    $article_html = preg_replace('/<figure[^>]*>\s*<img[^>]*>\s*<\/figure>/is', '', $article_html);
    $article_html = preg_replace('/<img[^>]*>/i', '', $article_html);

    // Insert original images back
    if (!empty($original_images)) {
        // Lọc bỏ ảnh lỗi/base64
        $valid_images = array_values(array_filter($original_images, function($img) {
            return !empty($img['src']) && strpos($img['src'], 'data:') !== 0;
        }));

        if (!empty($valid_images)) {
            // Generate alt text cho tất cả ảnh qua AI
            $alt_texts = [];
            $img_count = count($valid_images);
            $alt_system = 'You write SEO alt text for images. Reply with only a JSON array of strings.';
            $alt_user   = "Write $img_count different alt text descriptions for images in an article about \"$focus_keyword\". Each must be unique, descriptive, 5-10 words, naturally include the topic. Reply ONLY with JSON array: [\"alt 1\",\"alt 2\"]";
            try {
                $alt_response = call_openrouter($alt_system, $alt_user, 300);
                preg_match('/\[.*\]/s', $alt_response, $alt_match);
                $alt_texts = json_decode($alt_match[0] ?? '[]', true) ?: [];
            } catch (Exception $e) {}

            // Ảnh đầu tiên — alt text có keyword
            $first_alt       = !empty($alt_texts[0]) ? $alt_texts[0] : $focus_keyword . ' review guide';
            $first_img_block = '<figure style="text-align:center;margin:20px auto;"><img src="' . htmlspecialchars($valid_images[0]['src']) . '" alt="' . htmlspecialchars($first_alt) . '" style="display:block;margin:0 auto;max-width:100%;"></figure>';

            // Các ảnh còn lại — alt text riêng
            $other_blocks = [];
            for ($i = 1; $i < count($valid_images); $i++) {
                $alt = !empty($alt_texts[$i]) ? $alt_texts[$i] : $focus_keyword . ' image ' . $i;
                $other_blocks[] = '<figure style="text-align:center;margin:20px auto;"><img src="' . htmlspecialchars($valid_images[$i]['src']) . '" alt="' . htmlspecialchars($alt) . '" style="display:block;margin:0 auto;max-width:100%;"></figure>';
            }

            // Insert ảnh đầu tiên sau </h2> đầu tiên hoặc </h1>
            if (preg_match('/<\/h2>/i', $article_html)) {
                $article_html = preg_replace('/<\/h2>/i', '</h2>' . $first_img_block, $article_html, 1);
            } elseif (preg_match('/<\/h1>/i', $article_html)) {
                $article_html = preg_replace('/<\/h1>/i', '</h1>' . $first_img_block, $article_html, 1);
            } else {
                $article_html = $first_img_block . $article_html;
            }

            // Insert các ảnh còn lại sau mỗi </h2> tiếp theo
            if (!empty($other_blocks)) {
                preg_match_all('/<\/h2>/i', $article_html, $h2m, PREG_OFFSET_CAPTURE);
                $h2_positions = array_column($h2m[0], 1);
                for ($i = 0; $i < count($other_blocks); $i++) {
                    $pos_idx = $i + 1;
                    if (isset($h2_positions[$pos_idx])) {
                        $pos = $h2_positions[$pos_idx] + strlen('</h2>');
                        $article_html = substr($article_html, 0, $pos) . $other_blocks[$i] . substr($article_html, $pos);
                        $offset = strlen($other_blocks[$i]);
                        for ($j = $pos_idx + 1; $j < count($h2_positions); $j++) {
                            $h2_positions[$j] += $offset;
                        }
                    } else {
                        $article_html .= $other_blocks[$i];
                    }
                }
            }
        }
    }

    // SEO Analysis
    $seo_analysis = analyze_seo($article_html, $focus_keyword, $secondary_keywords, $meta_description, $url_slug);

    // HTML to Markdown
    $markdown = $article_html;
    $markdown = preg_replace('/<h1[^>]*>(.*?)<\/h1>/is', "# $1\n", $markdown);
    $markdown = preg_replace('/<h2[^>]*>(.*?)<\/h2>/is', "## $1\n", $markdown);
    $markdown = preg_replace('/<h3[^>]*>(.*?)<\/h3>/is', "### $1\n", $markdown);
    $markdown = preg_replace('/<strong>(.*?)<\/strong>/is', '**$1**', $markdown);
    $markdown = preg_replace('/<b>(.*?)<\/b>/is', '**$1**', $markdown);
    $markdown = preg_replace('/<em>(.*?)<\/em>/is', '*$1*', $markdown);
    $markdown = preg_replace('/<img[^>]*src=["\']([^"\']*)["\'][^>]*alt=["\']([^"\']*)["\'][^>]*\/?>/i', '![$2]($1)', $markdown);
    $markdown = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "- $1\n", $markdown);
    $markdown = preg_replace('/<\/?[uo]l[^>]*>/i', '', $markdown);
    $markdown = preg_replace('/<p[^>]*>(.*?)<\/p>/is', "$1\n\n", $markdown);
    $markdown = preg_replace('/<br\s*\/?>/i', "\n", $markdown);
    $markdown = preg_replace('/<[^>]+>/', '', $markdown);
    $markdown = preg_replace('/\n{3,}/', "\n\n", $markdown);
    $markdown = html_entity_decode($markdown);
    $markdown = trim($markdown);

    echo json_encode([
        'focus_keyword'      => $focus_keyword,
        'secondary_keywords' => $secondary_keywords,
        'keyword_reasoning'  => $keyword_reasoning,
        'title'              => $title,
        'meta_description'   => $meta_description,
        'url_slug'           => $url_slug,
        'article_html'       => $article_html,
        'markdown'           => $markdown,
        'seo_analysis'       => $seo_analysis,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
