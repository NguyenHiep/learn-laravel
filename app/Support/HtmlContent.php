<?php

namespace App\Support;

final class HtmlContent
{
    public const FIELDS_V1 = [
        'categories' => ['description'],
        'comments' => ['content'],
        'contacts' => ['content'],
        'location_translations' => ['body'],
        'orders' => ['note'],
        'pages' => ['page_intro', 'page_full'],
        'posts' => ['post_intro', 'post_full'],
        'posts_category' => ['description'],
        'posts_medias_info' => ['description'],
        'posts_tags' => ['description'],
        'product_comments' => ['content'],
        'products' => ['description', 'short_description', 'meta_description'],
        'province_translations' => ['body'],
        'sliders' => ['slider_content'],
        'website_info' => ['company_copyright', 'about_privacy', 'about_terms'],
    ];

    public static function encode(?string $value): ?string
    {
        return $value === null ? null : htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    public static function decode(?string $value): ?string
    {
        return $value === null ? null : html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
