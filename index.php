<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEO Article Rewriter</title>
    <link rel="stylesheet" href="./static/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>SEO Article Rewriter</h1>
            <p class="subtitle">Paste your article, AI will auto-generate keywords and rewrite it as SEO-optimized content</p>
        </header>

        <!-- API USAGE BAR -->
        <div class="usage-bar" id="usageBar">
            <div class="usage-item">
                <span class="usage-label">Spent</span>
                <span class="usage-value" id="usageSpent">--</span>
            </div>
            <div class="usage-item">
                <span class="usage-label">Remaining</span>
                <span class="usage-value" id="usageRemaining">--</span>
            </div>
            <div class="usage-item">
                <span class="usage-label">Limit</span>
                <span class="usage-value" id="usageLimit">--</span>
            </div>
            <button class="btn-refresh" onclick="fetchUsage()" title="Refresh">&#8635;</button>
        </div>

        <!-- INPUT SECTION -->
        <section class="input-section">
            <div class="form-grid">
                <div class="form-group">
                    <label for="articleType">Article Type</label>
                    <select id="articleType">
                        <option value="Blog Post">Blog Post</option>
                        <option value="Product">Product</option>
                        <option value="How-To">How-To</option>
                        <option value="Listicle">Listicle</option>
                        <option value="Review">Review</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="targetWords">Target Word Count: <span id="wordCountDisplay">1000</span></label>
                    <input type="range" id="targetWords" min="300" max="3000" step="100" value="1000">
                </div>
            </div>

            <div class="form-group full-width">
                <label>Original Article <span class="required">*</span></label>
                <div class="editor-toolbar">
                    <span class="toolbar-hint">Paste article with images here (Ctrl+V from website or Word)</span>
                    <button type="button" class="btn-clear" onclick="clearEditor()">Clear</button>
                </div>
                <div id="originalArticle" class="rich-editor" contenteditable="true" data-placeholder="Paste your existing article here... You can include images and formatted text."></div>
            </div>

            <button id="rewriteBtn" class="btn-primary" onclick="rewriteArticle()">
                <span class="btn-text">Rewrite Article with AI</span>
                <span class="btn-loading" style="display:none;">
                    <span class="spinner"></span> Rewriting...
                </span>
            </button>
        </section>

        <!-- ERROR DISPLAY -->
        <div id="errorBox" class="error-box" style="display:none;"></div>

        <!-- OUTPUT SECTION -->
        <section id="outputSection" class="output-section" style="display:none;">

            <!-- SEO SCORE OVERVIEW -->
            <div class="score-overview">
                <div class="score-circle" id="scoreCircle">
                    <span id="scoreNumber">0</span>
                    <small>/ 100</small>
                </div>
                <div class="score-meta">
                    <p><strong id="scorePassed">0</strong> / <span id="scoreTotal">0</span> checks passed</p>
                    <p>Word count: <strong id="resultWordCount">0</strong></p>
                    <p>Keyword density: <strong id="resultDensity">0%</strong></p>
                </div>
            </div>

            <!-- OUTPUT TABS -->
            <div class="tabs">
                <button class="tab active" data-tab="keywords">Keywords</button>
                <button class="tab" data-tab="preview">Preview</button>
                <button class="tab" data-tab="html">HTML</button>
                <button class="tab" data-tab="markdown">Markdown</button>
                <button class="tab" data-tab="seo-checklist">SEO Checklist</button>
                <button class="tab" data-tab="images">Image Alt Text</button>
                <button class="tab" data-tab="meta">Meta & URL</button>
            </div>

            <!-- TAB: KEYWORDS -->
            <div class="tab-content active" id="tab-keywords">
                <div class="keywords-section">
                    <div class="keyword-group">
                        <label>Focus Keyword</label>
                        <div class="keyword-tag focus" id="genFocusKeyword"></div>
                    </div>
                    <div class="keyword-group">
                        <label>Secondary Keywords</label>
                        <div class="keyword-tags" id="genSecondaryKeywords"></div>
                    </div>
                    <div class="keyword-group">
                        <label>Why These Keywords?</label>
                        <div class="keyword-reasoning" id="genKeywordReasoning"></div>
                    </div>
                </div>
            </div>

            <!-- TAB: PREVIEW -->
            <div class="tab-content" id="tab-preview">
                <div class="preview-actions">
                    <button class="btn-secondary" onclick="copyContent('preview')">Copy as HTML</button>
                    <button class="btn-secondary" onclick="copyContent('text')">Copy Text</button>
                </div>
                <div id="articlePreview" class="article-preview"></div>
            </div>

            <!-- TAB: HTML -->
            <div class="tab-content" id="tab-html">
                <div class="preview-actions">
                    <button class="btn-secondary" onclick="copyContent('html')">Copy HTML</button>
                </div>
                <pre class="code-block"><code id="htmlOutput"></code></pre>
            </div>

            <!-- TAB: MARKDOWN -->
            <div class="tab-content" id="tab-markdown">
                <div class="preview-actions">
                    <button class="btn-secondary" onclick="copyContent('markdown')">Copy Markdown</button>
                </div>
                <pre class="code-block"><code id="markdownOutput"></code></pre>
            </div>

            <!-- TAB: SEO CHECKLIST -->
            <div class="tab-content" id="tab-seo-checklist">
                <div id="seoChecklist"></div>
            </div>

            <!-- TAB: IMAGE ALT TEXT -->
            <div class="tab-content" id="tab-images">
                <div class="preview-actions">
                    <button class="btn-secondary" onclick="copyContent('alttext')">Copy All Alt Text</button>
                </div>
                <div id="imageAltTextList" class="image-alt-list"></div>
            </div>

            <!-- TAB: META & URL -->
            <div class="tab-content" id="tab-meta">
                <div class="meta-section">
                    <div class="meta-item">
                        <label>SEO Title</label>
                        <div class="meta-value" id="metaTitle"></div>
                        <button class="btn-copy-small" onclick="copyToClipboard('metaTitle')">Copy</button>
                    </div>
                    <div class="meta-item">
                        <label>Meta Description <span id="metaDescLength"></span></label>
                        <div class="meta-value" id="metaDescription"></div>
                        <button class="btn-copy-small" onclick="copyToClipboard('metaDescription')">Copy</button>
                    </div>
                    <div class="meta-item">
                        <label>URL Slug</label>
                        <div class="meta-value url-slug" id="urlSlug"></div>
                        <button class="btn-copy-small" onclick="copyToClipboard('urlSlug')">Copy</button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        window.API_BASE_URL = <?php echo json_encode(getenv('APP_API_BASE_URL') ?: ''); ?>;
    </script>
    <script src="./static/app.js"></script>
</body>
</html>
