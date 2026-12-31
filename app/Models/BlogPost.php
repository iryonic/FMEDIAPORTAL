<?php

namespace App\Models;

use App\Services\SiteContentManager;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use HasFactory, SoftDeletes;

    public const FORMAT_LABELS = [
        'Feature Article',
        'News Dispatch',
        'Field Report',
        'Explainer Guide',
        'Opinion & Analysis',
        'Photo Essay',
        'Video Story',
    ];

    public const LAYOUT_STYLES = [
        'standard' => 'Classic Split Editorial',
        'magazine' => 'Full-Bleed Magazine',
        'briefing' => 'Compact News Briefing',
        'video_lead' => 'Multimedia Video Lead',
    ];

    public const HEADER_ALIGNS = [
        'left' => 'Left Editorial Alignment',
        'center' => 'Centered Feature Masthead',
    ];

    public const CANVAS_WIDTHS = [
        'focused' => 'Focused Column (65ch)',
        'standard' => 'Balanced Editorial (74ch)',
        'wide' => 'Wide Magazine Showcase',
    ];

    public const SECTION_TYPES = [
        'key_takeaways' => 'Key Takeaways / TL;DR',
        'rich_text' => 'Story Chapter (Rich Text)',
        'quote' => 'Highlighted Pull Quote',
        'metrics_grid' => 'Stats & Fact Cards',
        'timeline' => 'News Chronology / Timeline',
        'callout' => 'Fact-Check / Advisory Callout',
        'faq' => 'Reader FAQ Accordion',
        'cta_banner' => 'Story Action Banner',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'format_label',
        'location_tag',
        'layout_style',
        'accent_color',
        'media_asset_id',
        'video_asset_id',
        'video_url',
        'gallery_media_ids',
        'tags',
        'cover_image_url',
        'cover_caption',
        'title',
        'subtitle',
        'slug',
        'excerpt',
        'body',
        'content_sections',
        'article_settings',
        'read_time_minutes',
        'views_count',
        'status',
        'is_featured',
        'is_breaking',
        'show_toc',
        'show_author_box',
        'seo_title',
        'seo_description',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'show_toc' => 'boolean',
            'show_author_box' => 'boolean',
            'gallery_media_ids' => 'array',
            'tags' => 'array',
            'content_sections' => 'array',
            'article_settings' => 'array',
            'published_at' => 'datetime',
            'read_time_minutes' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ContentCategory::class, 'category_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function videoAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'video_asset_id');
    }

    public function getResolvedCoverUrlAttribute(): ?string
    {
        if ($this->mediaAsset && $this->mediaAsset->path && ! str_starts_with((string) $this->mediaAsset->path, 'http')) {
            return $this->mediaAsset->url;
        }
        if ($this->cover_image_url) {
            return SiteContentManager::normalizeLocalMediaUrl($this->cover_image_url);
        }

        return $this->mediaAsset?->url;
    }

    public function getResolvedVideoUrlAttribute(): ?string
    {
        if ($this->videoAsset && $this->videoAsset->path && ! str_starts_with((string) $this->videoAsset->path, 'http')) {
            return $this->videoAsset->url;
        }
        if ($this->video_url) {
            return SiteContentManager::normalizeLocalMediaUrl($this->video_url);
        }

        return $this->videoAsset?->url;
    }

    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        return SiteContentManager::parseYoutubeEmbedUrl($this->resolved_video_url);
    }

    public function galleryAssets(): Collection
    {
        $ids = collect($this->gallery_media_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $keyed = MediaAsset::whereNull('purged_at')->whereIn('id', $ids->all())->get()->keyBy('id');

        return $ids->map(fn ($id) => $keyed->get($id))->filter()->values();
    }

    public function getRenderedBodyAttribute(): string
    {
        return static::renderRichHtml((string) $this->body);
    }

    public function getTableOfContentsAttribute(): array
    {
        $toc = [];
        $usedIds = [];
        $sections = collect($this->resolved_sections)->where('enabled', true);

        foreach ($sections->where('placement', 'before_body') as $section) {
            static::appendSectionToToc($section, $toc, $usedIds);
        }

        foreach (static::extractTableOfContents($this->rendered_body) as $heading) {
            $usedIds[$heading['id']] = true;
            $toc[] = $heading;
        }

        foreach ($sections->where('placement', 'after_body') as $section) {
            static::appendSectionToToc($section, $toc, $usedIds);
        }

        return $toc;
    }

    private static function appendSectionToToc(array $section, array &$toc, array &$usedIds): void
    {
        $title = trim((string) ($section['title'] ?? ''));
        $anchor = trim((string) ($section['anchor'] ?? ''));
        if ($title === '' || $anchor === '' || isset($usedIds[$anchor])) {
            return;
        }
        if (in_array($section['type'] ?? '', ['key_takeaways', 'rich_text', 'metrics_grid', 'timeline', 'faq'], true)) {
            $usedIds[$anchor] = true;
            $toc[] = ['id' => $anchor, 'text' => $title, 'level' => 2];
        }
    }

    public static function defaultArticleSettings(): array
    {
        return [
            'show_hero_media' => true,
            'show_meta_bar' => true,
            'show_companion_video' => true,
            'show_gallery' => true,
            'show_tags' => true,
            'show_related_posts' => true,
            'show_share_bar' => true,
            'show_reading_progress' => true,
            'enable_dropcap' => false,
            'header_align' => 'left',
            'canvas_width' => 'standard',
            'spelling_locale' => 'en-IN',
            'custom_byline' => null,
            'canonical_url' => null,
        ];
    }

    public static function normalizeArticleSettings(?array $input, bool $fromForm = false): array
    {
        $defaults = static::defaultArticleSettings();
        $raw = is_array($input) ? $input : [];

        $boolKeys = [
            'show_hero_media',
            'show_meta_bar',
            'show_companion_video',
            'show_gallery',
            'show_tags',
            'show_related_posts',
            'show_share_bar',
            'show_reading_progress',
            'enable_dropcap',
        ];

        $normalized = [];
        foreach ($boolKeys as $key) {
            if ($fromForm) {
                $normalized[$key] = filter_var($raw[$key] ?? false, FILTER_VALIDATE_BOOL);
            } else {
                $normalized[$key] = array_key_exists($key, $raw)
                    ? filter_var($raw[$key], FILTER_VALIDATE_BOOL)
                    : $defaults[$key];
            }
        }

        $headerAlign = (string) ($raw['header_align'] ?? $defaults['header_align']);
        $normalized['header_align'] = array_key_exists($headerAlign, self::HEADER_ALIGNS) ? $headerAlign : 'left';

        $canvasWidth = (string) ($raw['canvas_width'] ?? $defaults['canvas_width']);
        $normalized['canvas_width'] = array_key_exists($canvasWidth, self::CANVAS_WIDTHS) ? $canvasWidth : 'standard';

        $locale = (string) ($raw['spelling_locale'] ?? $defaults['spelling_locale']);
        $normalized['spelling_locale'] = in_array($locale, ['en-IN', 'en-US', 'en-GB'], true) ? $locale : 'en-IN';

        $byline = trim((string) ($raw['custom_byline'] ?? ''));
        $normalized['custom_byline'] = $byline !== '' ? Str::limit($byline, 120, '') : null;

        $canonical = trim((string) ($raw['canonical_url'] ?? ''));
        $normalized['canonical_url'] = $canonical !== ''
            ? SiteContentManager::sanitizeSafeUrl($canonical, allowFragment: false)
            : null;

        return $normalized;
    }

    public function getResolvedSettingsAttribute(): array
    {
        return static::normalizeArticleSettings($this->article_settings, fromForm: false);
    }

    public function getResolvedSectionsAttribute(): array
    {
        return static::sanitizeSections($this->content_sections ?? []);
    }

    public static function sanitizeSections(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $allowedTypes = array_keys(self::SECTION_TYPES);
        $usedAnchors = [];
        $sanitized = [];

        foreach (array_slice($raw, 0, 24) as $index => $sec) {
            if (! is_array($sec)) {
                continue;
            }

            $type = (string) ($sec['type'] ?? '');
            if (! in_array($type, $allowedTypes, true)) {
                continue;
            }

            $title = Str::limit(trim((string) ($sec['title'] ?? '')), 160, '');
            $placement = ($sec['placement'] ?? '') === 'before_body' ? 'before_body' : 'after_body';
            $enabled = array_key_exists('enabled', $sec) ? filter_var($sec['enabled'], FILTER_VALIDATE_BOOL) : true;

            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($sec['id'] ?? '')) ?: ('sec-'.($index + 1));
            $baseAnchor = Str::slug($title ?: (self::SECTION_TYPES[$type] ?? 'section'));
            $anchor = $baseAnchor ?: ('section-'.($index + 1));
            $counter = 2;
            while (isset($usedAnchors[$anchor])) {
                $anchor = ($baseAnchor ?: 'section').'-'.$counter++;
            }
            $usedAnchors[$anchor] = true;

            $entry = [
                'id' => $id,
                'anchor' => $anchor,
                'type' => $type,
                'title' => $title,
                'placement' => $placement,
                'enabled' => $enabled,
            ];

            switch ($type) {
                case 'key_takeaways':
                    $items = collect($sec['items'] ?? [])
                        ->map(fn ($item) => Str::limit(trim((string) (is_array($item) ? ($item['text'] ?? '') : $item)), 320, ''))
                        ->filter()
                        ->take(10)
                        ->values()
                        ->all();
                    $entry['items'] = $items;
                    break;

                case 'rich_text':
                    $entry['body_html'] = static::sanitizeRichBody((string) ($sec['body_html'] ?? ''));
                    break;

                case 'quote':
                    $entry['quote_text'] = Str::limit(trim((string) ($sec['quote_text'] ?? '')), 1000, '');
                    $entry['author_name'] = Str::limit(trim((string) ($sec['author_name'] ?? '')), 120, '');
                    $entry['author_role'] = Str::limit(trim((string) ($sec['author_role'] ?? '')), 160, '');
                    break;

                case 'metrics_grid':
                    $entry['items'] = collect($sec['items'] ?? [])
                        ->map(function ($row) {
                            if (! is_array($row)) {
                                return null;
                            }
                            $val = Str::limit(trim((string) ($row['value'] ?? '')), 60, '');
                            $label = Str::limit(trim((string) ($row['label'] ?? '')), 100, '');
                            $note = Str::limit(trim((string) ($row['note'] ?? '')), 180, '');

                            return ($val !== '' || $label !== '') ? ['value' => $val, 'label' => $label, 'note' => $note] : null;
                        })
                        ->filter()
                        ->take(8)
                        ->values()
                        ->all();
                    break;

                case 'timeline':
                    $entry['items'] = collect($sec['items'] ?? [])
                        ->map(function ($row) {
                            if (! is_array($row)) {
                                return null;
                            }
                            $date = Str::limit(trim((string) ($row['date'] ?? '')), 80, '');
                            $headline = Str::limit(trim((string) ($row['title'] ?? '')), 180, '');
                            $desc = Str::limit(trim((string) ($row['description'] ?? '')), 500, '');

                            return ($date !== '' || $headline !== '' || $desc !== '')
                                ? ['date' => $date, 'title' => $headline, 'description' => $desc]
                                : null;
                        })
                        ->filter()
                        ->take(15)
                        ->values()
                        ->all();
                    break;

                case 'callout':
                    $tone = (string) ($sec['tone'] ?? 'note');
                    $entry['tone'] = in_array($tone, ['note', 'verified', 'warning', 'breaking'], true) ? $tone : 'note';
                    $entry['body_html'] = static::sanitizeRichBody((string) ($sec['body_html'] ?? ''));
                    break;

                case 'faq':
                    $entry['items'] = collect($sec['items'] ?? [])
                        ->map(function ($row) {
                            if (! is_array($row)) {
                                return null;
                            }
                            $q = Str::limit(trim((string) ($row['question'] ?? '')), 240, '');
                            $a = Str::limit(trim((string) ($row['answer'] ?? '')), 1200, '');

                            return ($q !== '' || $a !== '') ? ['question' => $q, 'answer' => $a] : null;
                        })
                        ->filter()
                        ->take(12)
                        ->values()
                        ->all();
                    break;

                case 'cta_banner':
                    $entry['description'] = Str::limit(trim((string) ($sec['description'] ?? '')), 400, '');
                    $entry['button_label'] = Str::limit(trim((string) ($sec['button_label'] ?? '')), 60, '');
                    $url = trim((string) ($sec['button_url'] ?? ''));
                    $entry['button_url'] = $url !== '' ? SiteContentManager::sanitizeSafeUrl($url, allowFragment: true) : null;
                    break;
            }

            $sanitized[] = $entry;
        }

        return $sanitized;
    }

    public static function countSectionWords(array $sections): int
    {
        $chunks = [];
        foreach ($sections as $sec) {
            if (empty($sec['enabled'])) {
                continue;
            }
            $chunks[] = (string) ($sec['title'] ?? '');
            $chunks[] = strip_tags((string) ($sec['body_html'] ?? ''));
            $chunks[] = (string) ($sec['quote_text'] ?? '');
            $chunks[] = (string) ($sec['description'] ?? '');
            foreach (($sec['items'] ?? []) as $item) {
                $chunks[] = is_array($item) ? implode(' ', array_map('strval', $item)) : (string) $item;
            }
        }

        return str_word_count(trim(implode(' ', $chunks)));
    }

    public static function extractTableOfContents(?string $html): array
    {
        $html = trim((string) $html);
        if ($html === '') {
            return [];
        }

        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="fm-toc">'.$html.'</div></body></html>');
        libxml_clear_errors();

        $root = $doc->getElementById('fm-toc');
        if (! $root) {
            return [];
        }

        $headings = [];
        $xpath = new \DOMXPath($doc);
        $nodes = $xpath->query('.//h2 | .//h3', $root);
        if ($nodes) {
            foreach ($nodes as $node) {
                $text = trim($node->textContent);
                $id = trim((string) $node->getAttribute('id'));
                if ($text !== '' && $id !== '') {
                    $headings[] = [
                        'id' => $id,
                        'text' => $text,
                        'level' => strtolower($node->nodeName) === 'h2' ? 2 : 3,
                    ];
                }
            }
        }

        return $headings;
    }

    public static function sanitizeRichBody(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        // Convert plain-text paragraph submissions into safe paragraph markup first
        if (! preg_match('/<\s*(p|h[2-4]|blockquote|ul|ol|figure|div|img|video|hr|pre)\b/i', $raw)) {
            $paragraphs = preg_split("/\r\n\r\n|\n\n/", $raw) ?: [];
            $htmlParts = [];
            foreach ($paragraphs as $paragraph) {
                $trimmed = trim($paragraph);
                if ($trimmed !== '') {
                    $htmlParts[] = '<p>'.nl2br(e($trimmed)).'</p>';
                }
            }

            return implode("\n", $htmlParts);
        }

        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="fm-root">'.$raw.'</div></body></html>'
        );
        libxml_clear_errors();

        $root = $doc->getElementById('fm-root');
        if (! $root) {
            return '';
        }

        $blockedTags = ['script', 'style', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base', 'template'];
        $allowedTags = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'mark', 'blockquote', 'ul', 'ol', 'li', 'a', 'figure', 'figcaption', 'img', 'video', 'hr', 'code', 'pre', 'div', 'span', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
        $allowedAttrs = ['href', 'target', 'rel', 'src', 'alt', 'title', 'class', 'controls', 'playsinline', 'muted', 'loop', 'poster'];
        $headingIndex = 1;
        $usedIds = [];

        $sanitizeNode = function (DOMNode $node) use (&$sanitizeNode, $root, $blockedTags, $allowedTags, $allowedAttrs, &$headingIndex, &$usedIds): void {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $node->parentNode?->removeChild($node);

                return;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE || ! ($node instanceof DOMElement)) {
                return;
            }

            $tag = strtolower($node->tagName);

            if ($node !== $root) {
                if (in_array($tag, $blockedTags, true)) {
                    $node->parentNode?->removeChild($node);

                    return;
                }

                if (! in_array($tag, $allowedTags, true)) {
                    while ($node->firstChild) {
                        $child = $node->firstChild;
                        $node->parentNode?->insertBefore($child, $node);
                        $sanitizeNode($child);
                    }
                    $node->parentNode?->removeChild($node);

                    return;
                }

                $attrsToRemove = [];
                foreach ($node->attributes as $attr) {
                    $name = strtolower($attr->nodeName);
                    if (str_starts_with($name, 'on') || ! in_array($name, $allowedAttrs, true)) {
                        $attrsToRemove[] = $attr->nodeName;

                        continue;
                    }

                    if ($name === 'class') {
                        $cleanClass = preg_replace('/[^a-zA-Z0-9 _-]/', '', trim($attr->nodeValue)) ?? '';
                        if ($cleanClass === '') {
                            $attrsToRemove[] = $attr->nodeName;
                        } else {
                            $node->setAttribute('class', $cleanClass);
                        }

                        continue;
                    }

                    if (in_array($name, ['href', 'src', 'poster'], true)) {
                        $val = trim($attr->nodeValue);
                        $lowerVal = preg_replace('/[\x00-\x20\s]+/', '', strtolower($val)) ?? '';
                        $isSafeRelative = preg_match('~^/(?!/)~', $val) === 1 || str_starts_with($val, '#');
                        $isSafeHttp = preg_match('~^https?://~i', $lowerVal) === 1;
                        $isSafeMail = $name === 'href' && str_starts_with($lowerVal, 'mailto:');

                        $isSafeUrl = $val !== ''
                            && ($isSafeRelative || $isSafeHttp || $isSafeMail)
                            && ! str_contains($lowerVal, 'javascript:')
                            && ! str_contains($lowerVal, 'vbscript:')
                            && ! str_contains($lowerVal, 'data:');

                        $normalized = $isSafeUrl ? SiteContentManager::normalizeLocalMediaUrl($val) : null;
                        if (! $normalized) {
                            $attrsToRemove[] = $attr->nodeName;
                        } else {
                            $node->setAttribute($attr->nodeName, $normalized);
                        }
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $node->removeAttribute($attrName);
                }

                if ($tag === 'img' && ! $node->hasAttribute('src')) {
                    $node->parentNode?->removeChild($node);

                    return;
                }

                if ($tag === 'video') {
                    if (! $node->hasAttribute('src')) {
                        $node->parentNode?->removeChild($node);

                        return;
                    }
                    $node->setAttribute('controls', 'controls');
                    $node->setAttribute('playsinline', 'playsinline');
                }

                if ($tag === 'a' && $node->hasAttribute('href')) {
                    $href = $node->getAttribute('href');
                    if (preg_match('~^https?://~i', $href)) {
                        $node->setAttribute('target', '_blank');
                        $node->setAttribute('rel', 'noopener noreferrer');
                    }
                }

                if (in_array($tag, ['h2', 'h3'], true)) {
                    $baseSlug = Str::slug(trim($node->textContent)) ?: ('section-'.$headingIndex);
                    $slug = $baseSlug;
                    $counter = 2;
                    while (isset($usedIds[$slug])) {
                        $slug = $baseSlug.'-'.$counter++;
                    }
                    $usedIds[$slug] = true;
                    $node->setAttribute('id', $slug);
                    $headingIndex++;
                }
            }

            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                $sanitizeNode($child);
            }

            // Strip empty container shells (e.g. blank div/span spacers left after AI/Word rich-text pastes)
            if ($node !== $root && in_array($tag, ['div', 'span'], true)) {
                $compactText = trim(preg_replace('/[\x{00A0}\s]+/u', '', (string) $node->textContent) ?? '');
                $hasMediaDescendant = false;
                foreach (['img', 'video', 'hr', 'br', 'table'] as $keepTag) {
                    if ($node->getElementsByTagName($keepTag)->length > 0) {
                        $hasMediaDescendant = true;
                        break;
                    }
                }
                if ($compactText === '' && ! $hasMediaDescendant) {
                    $node->parentNode?->removeChild($node);
                }
            }
        };

        $sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        return trim($output);
    }

    public static function renderRichHtml(?string $raw): string
    {
        return static::sanitizeRichBody($raw);
    }
}
