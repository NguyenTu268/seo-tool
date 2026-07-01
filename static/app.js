// --- Tab switching ---
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        tab.classList.add('active');
        document.getElementById('tab-' + tab.dataset.tab).classList.add('active');
    });
});

// --- Word count slider ---
const targetWordsSlider = document.getElementById('targetWords');
const wordCountDisplay = document.getElementById('wordCountDisplay');
targetWordsSlider.addEventListener('input', () => {
    wordCountDisplay.textContent = targetWordsSlider.value;
});

// --- Rich editor helpers ---
function getEditorContent() {
    const editor = document.getElementById('originalArticle');
    return editor.innerHTML.trim();
}

function getEditorText() {
    const editor = document.getElementById('originalArticle');
    return editor.innerText.trim();
}

function clearEditor() {
    document.getElementById('originalArticle').innerHTML = '';
}

// Convert all images in editor to base64 so they survive the round-trip
async function convertEditorImagesToBase64() {
    const editor = document.getElementById('originalArticle');
    const images = editor.querySelectorAll('img');
    for (const img of images) {
        if (img.src.startsWith('data:')) continue; // already base64
        try {
            const canvas = document.createElement('canvas');
            canvas.width = img.naturalWidth || img.width;
            canvas.height = img.naturalHeight || img.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0);
            img.src = canvas.toDataURL('image/jpeg', 0.8);
        } catch (e) {
            // CORS blocked - keep original src
            console.log('Could not convert image to base64:', e);
        }
    }
}

// --- Main rewrite function ---
async function rewriteArticle() {
    const articleType = document.getElementById('articleType').value;
    const targetWords = document.getElementById('targetWords').value;
    const editorText = getEditorText();

    if (!editorText || editorText.length < 20) {
        showError('Please paste your original article (at least 20 characters).');
        return;
    }

    const btn = document.getElementById('rewriteBtn');
    const btnText = btn.querySelector('.btn-text');
    const btnLoading = btn.querySelector('.btn-loading');
    btn.disabled = true;
    btnText.style.display = 'none';
    btnLoading.style.display = 'inline-flex';
    hideError();
    document.getElementById('outputSection').style.display = 'none';

    // Convert images to base64 before sending
    await convertEditorImagesToBase64();
    const editorHTML = getEditorContent();

    try {
        const apiBaseUrl = window.API_BASE_URL || '';
        const rewriteUrl = apiBaseUrl ? `${apiBaseUrl}/api/rewrite.php` : './api/rewrite.php';

        const response = await fetch(rewriteUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                article: editorText,
                article_html_input: editorHTML,
                article_type: articleType,
                target_words: parseInt(targetWords),
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            showError(data.error || 'Something went wrong.');
            return;
        }

        displayResults(data);
        fetchUsage();

    } catch (err) {
        showError('Network error: ' + err.message);
    } finally {
        btn.disabled = false;
        btnText.style.display = 'inline';
        btnLoading.style.display = 'none';
    }
}

// --- Display results ---
function displayResults(data) {
    const outputSection = document.getElementById('outputSection');
    outputSection.style.display = 'block';
    outputSection.scrollIntoView({ behavior: 'smooth' });

    // Generated Keywords
    document.getElementById('genFocusKeyword').textContent = data.focus_keyword;
    const secKwContainer = document.getElementById('genSecondaryKeywords');
    secKwContainer.innerHTML = '';
    (data.secondary_keywords || []).forEach(kw => {
        const tag = document.createElement('span');
        tag.className = 'keyword-tag secondary';
        tag.textContent = kw;
        secKwContainer.appendChild(tag);
    });
    document.getElementById('genKeywordReasoning').textContent = data.keyword_reasoning || '';

    // Score
    const seo = data.seo_analysis;
    const scoreCircle = document.getElementById('scoreCircle');
    const scoreNumber = document.getElementById('scoreNumber');
    scoreNumber.textContent = seo.score;
    scoreCircle.className = 'score-circle';
    if (seo.score < 50) scoreCircle.classList.add('low');
    else if (seo.score < 80) scoreCircle.classList.add('medium');

    document.getElementById('scorePassed').textContent = seo.passed;
    document.getElementById('scoreTotal').textContent = seo.total;
    document.getElementById('resultWordCount').textContent = seo.word_count;
    document.getElementById('resultDensity').textContent = seo.keyword_density + '%';

    // Preview
    document.getElementById('articlePreview').innerHTML = data.article_html;

    // HTML
    document.getElementById('htmlOutput').textContent = formatHTML(data.article_html);

    // Markdown
    document.getElementById('markdownOutput').textContent = data.markdown;

    // SEO Checklist
    renderChecklist(seo.checks);

    // Image Alt Text suggestions
    renderImageAltText(data);

    // Meta & URL
    document.getElementById('metaTitle').textContent = data.title;
    document.getElementById('metaDescription').textContent = data.meta_description;
    document.getElementById('metaDescLength').textContent = `(${data.meta_description.length} chars)`;
    document.getElementById('urlSlug').textContent = data.url_slug;

    // Switch to keywords tab
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelector('.tab[data-tab="keywords"]').classList.add('active');
    document.getElementById('tab-keywords').classList.add('active');
}

// --- Render Image Alt Text ---
function renderImageAltText(data) {
    const container = document.getElementById('imageAltTextList');
    const focusKeyword = data.focus_keyword || '';

    // Extract images from the rewritten article HTML
    const rewrittenImages = [];
    const imgRegex = /<img[^>]*>/gi;
    let match;
    while ((match = imgRegex.exec(data.article_html)) !== null) {
        const srcMatch = match[0].match(/src=["']([^"']*)["']/i);
        const altMatch = match[0].match(/alt=["']([^"']*)["']/i);
        rewrittenImages.push({
            src: srcMatch ? srcMatch[1] : '',
            alt: altMatch ? altMatch[1] : '',
        });
    }

    let html = '';

    if (rewrittenImages.length > 0) {
        html += '<h3 style="font-size:0.85rem;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:0.5px;">Images in Article</h3>';
        rewrittenImages.forEach((img, i) => {
            html += `
                <div class="image-alt-item">
                    <img src="${img.src}" alt="${img.alt}" onerror="this.src='data:image/svg+xml,<svg xmlns=\\'http://www.w3.org/2000/svg\\' width=\\'200\\' height=\\'100\\'><rect width=\\'200\\' height=\\'100\\' fill=\\'%23eee\\'/><text x=\\'50%\\' y=\\'50%\\' text-anchor=\\'middle\\' fill=\\'%23999\\'>Image unavailable</text></svg>'">
                    <div class="image-alt-info">
                        <label>Alt Text</label>
                        <div class="image-alt-value" id="rwAlt${i}">${img.alt || '(no alt text)'}</div>
                    </div>
                    <button class="btn-copy-small" onclick="copyToClipboard('rwAlt${i}')">Copy</button>
                </div>`;
        });
    } else {
        html = '<p style="color:var(--text-muted);">No images found in the rewritten article. Add images with alt text containing your focus keyword for better SEO.</p>';
    }

    container.innerHTML = html;
}

// --- Render SEO Checklist ---
function renderChecklist(checks) {
    const container = document.getElementById('seoChecklist');
    const categories = {};

    checks.forEach(check => {
        if (!categories[check.category]) {
            categories[check.category] = [];
        }
        categories[check.category].push(check);
    });

    let html = '';
    for (const [category, items] of Object.entries(categories)) {
        html += `<div class="seo-category"><h3>${category}</h3>`;
        items.forEach(item => {
            const iconClass = item.passed ? 'pass' : 'fail';
            const icon = item.passed ? '&#10003;' : '&#10007;';
            const msgClass = item.passed ? 'pass' : 'fail';
            html += `
                <div class="check-item">
                    <div class="check-icon ${iconClass}">${icon}</div>
                    <div>
                        <div class="check-name">${item.name}</div>
                        <div class="check-message ${msgClass}">${item.message}</div>
                    </div>
                </div>`;
        });
        html += '</div>';
    }

    container.innerHTML = html;
}

// --- Format HTML for display ---
function formatHTML(html) {
    let formatted = '';
    let indent = 0;
    const tags = html.replace(/>\s*</g, '>\n<').split('\n');

    tags.forEach(tag => {
        if (tag.match(/^<\/\w/)) indent--;
        formatted += '  '.repeat(Math.max(indent, 0)) + tag.trim() + '\n';
        if (tag.match(/^<\w[^>]*[^\/]>$/) && !tag.match(/^<(img|br|hr|input|meta|link)/i)) indent++;
    });

    return formatted.trim();
}

// --- Copy functions ---
// function copyContent(type) {
//     let text = '';
//     if (type === 'preview') {
//         text = document.getElementById('articlePreview').innerHTML;
//     } else if (type === 'text') {
//         text = document.getElementById('articlePreview').innerText;
//     } else if (type === 'html') {
//         text = document.getElementById('htmlOutput').textContent;
//     } else if (type === 'markdown') {
//         text = document.getElementById('markdownOutput').textContent;
//     } else if (type === 'alttext') {
//         const items = document.querySelectorAll('.image-alt-value');
//         text = Array.from(items).map(el => el.textContent).join('\n');
//     }
//     copyTextToClipboard(text);
// }

async function copyContent(type) {
    if (type === 'text') {
    const preview = document.getElementById('articlePreview');
    
    // Wrap HTML với inline style cho figure/img căn giữa
    let html = preview.innerHTML;
// Bọc figure trong <p align="center"> để Word/Google Docs hiểu căn giữa
html = html.replace(/<figure[^>]*>([\s\S]*?)<\/figure>/gi, 
    '<p align="center">$1</p>'
);
html = html.replace(/<img/g, '<img align="center" style="display:block;margin:0 auto;max-width:100%;"');
    
    try {
        // Dùng ClipboardItem để copy rich HTML
        const blob = new Blob([html], { type: 'text/html' });
        const textBlob = new Blob([preview.innerText], { type: 'text/plain' });
        await navigator.clipboard.write([
            new ClipboardItem({
                'text/html': blob,
                'text/plain': textBlob,
            })
        ]);
        showToast('Copied with formatting!');
    } catch (e) {
        // Fallback nếu browser không hỗ trợ ClipboardItem
        const selection = window.getSelection();
        const range = document.createRange();
        range.selectNodeContents(preview);
        selection.removeAllRanges();
        selection.addRange(range);
        document.execCommand('copy');
        selection.removeAllRanges();
        showToast('Copied!');
    }
    return;
}
    copyTextToClipboard(text);
}

function copyToClipboard(elementId) {
    const text = document.getElementById(elementId).textContent;
    copyTextToClipboard(text);
}

function copyTextToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!');
    }).catch(() => {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showToast('Copied to clipboard!');
    });
}

// --- Toast ---
function showToast(message) {
    const existing = document.querySelector('.toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 2500);
}

// --- Error ---
function showError(message) {
    const box = document.getElementById('errorBox');
    box.textContent = message;
    box.style.display = 'block';
}

function hideError() {
    document.getElementById('errorBox').style.display = 'none';
}

// --- Fetch API Usage ---
async function fetchUsage() {
    try {
        const resp = await fetch('/api/usage.php');
        const data = await resp.json();
        if (data.error) {
            document.getElementById('usageSpent').textContent = 'N/A';
            return;
        }

        document.getElementById('usageSpent').textContent = '$' + data.usage.toFixed(5);
        document.getElementById('usageRemaining').textContent = data.limit > 0 ? '$' + data.limit_remaining.toFixed(5) : 'Unlimited';
        document.getElementById('usageLimit').textContent = data.limit > 0 ? '$' + data.limit.toFixed(5) : 'Unlimited';
    } catch (e) {
        document.getElementById('usageSpent').textContent = 'Error';
    }
}

// Fetch usage on page load
fetchUsage();
