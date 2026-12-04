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
        if ($this->mediaAsset && $this->mediaAsset->path && !str_starts_with((string) $this->mediaAsset->path, 'http')) {
            return $this->mediaAsset->url;
        }
        if ($this->cover_image_url) {
            return SiteContentManager::normalizeLocalMediaUrl($this->cover_image_url);
        }

        return $this->mediaAsset?->url;
    }

    public function getResolvedVideoUrlAttribute(): ?string
    {
        if ($this->videoAsset && $this->videoAsset->path && !str_starts_with((string) $this->videoAsset->path, 'http')) {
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
        return static::extractTableOfContents($this->rendered_body);
    }

    public static function extractTableOfContents(?string $html): array
    {
        $html = trim((string) $html);
        if ($html === '') {
            return [];
        }

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="fm-toc">' . $html . '</div></body></html>');
        libxml_clear_errors();

        $root = $doc->getElementById('fm-toc');
        if (!$root) {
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
        if (!preg_match('/<\s*(p|h[2-4]|blockquote|ul|ol|figure|div|img|video|hr|pre)\b/i', $raw)) {
            $paragraphs = preg_split("/\r\n\r\n|\n\n/", $raw) ?: [];
            $htmlParts = [];
            foreach ($paragraphs as $paragraph) {
                $trimmed = trim($paragraph);
                if ($trimmed !== '') {
                    $htmlParts[] = '<p>' . nl2br(e($trimmed)) . '</p>';
                }
            }

            return implode("\n", $htmlParts);
        }

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="fm-root">' . $raw . '</div></body></html>'
        );
        libxml_clear_errors();

        $root = $doc->getElementById('fm-root');
        if (!$root) {
            return '';
        }

        $blockedTags = ['script', 'style', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base', 'template'];
        $allowedTags = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote', 'ul', 'ol', 'li', 'a', 'figure', 'figcaption', 'img', 'video', 'hr', 'code', 'pre', 'div', 'span', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
        $allowedAttrs = ['href', 'target', 'rel', 'src', 'alt', 'title', 'class', 'controls', 'playsinline', 'muted', 'loop', 'poster'];
        $headingIndex = 1;
        $usedIds = [];

        $sanitizeNode = function (DOMNode $node) use (&$sanitizeNode, $root, $blockedTags, $allowedTags, $allowedAttrs, &$headingIndex, &$usedIds): void {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $node->parentNode?->removeChild($node);
                return;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE || !($node instanceof DOMElement)) {
                return;
            }

            $tag = strtolower($node->tagName);

            if ($node !== $root) {
                if (in_array($tag, $blockedTags, true)) {
                    $node->parentNode?->removeChild($node);
                    return;
                }

                if (!in_array($tag, $allowedTags, true)) {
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
                    if (str_starts_with($name, 'on') || !in_array($name, $allowedAttrs, true)) {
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
                            && !str_contains($lowerVal, 'javascript:')
                            && !str_contains($lowerVal, 'vbscript:')
                            && !str_contains($lowerVal, 'data:');

                        $normalized = $isSafeUrl ? SiteContentManager::normalizeLocalMediaUrl($val) : null;
                        if (!$normalized) {
                            $attrsToRemove[] = $attr->nodeName;
                        } else {
                            $node->setAttribute($attr->nodeName, $normalized);
                        }
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $node->removeAttribute($attrName);
                }

                if ($tag === 'img' && !$node->hasAttribute('src')) {
                    $node->parentNode?->removeChild($node);
                    return;
                }

                if ($tag === 'video') {
                    if (!$node->hasAttribute('src')) {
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
                    $baseSlug = Str::slug(trim($node->textContent)) ?: ('section-' . $headingIndex);
                    $slug = $baseSlug;
                    $counter = 2;
                    while (isset($usedIds[$slug])) {
                        $slug = $baseSlug . '-' . $counter++;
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
