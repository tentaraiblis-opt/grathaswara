<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Central HTML allowlist for chapter content. Stored chapter HTML is always
 * passed through here so the reader can render it with v-html safely.
 */
class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public const ALLOWED_TAGS = 'p,br,em,strong,i,b,u,s,blockquote,h2,h3,h4,ul,ol,li,hr,figure,figcaption,img,a,span,div,sub,sup,small';

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        return trim(self::purifier()->purify($html));
    }

    /**
     * Reduce stored HTML to plain text. Used for search index, word count and
     * for previews in listing responses.
     */
    public static function toText(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        $text = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\/(p|h2|h3|h4|li|blockquote|div)>/i', "\n\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier instanceof HTMLPurifier) {
            return self::$purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', self::ALLOWED_TAGS.'[src|alt|href|title]');
        $config->set('HTML.AllowedAttributes', 'a.href,a.rel,a.title,img.src,img.alt,img.title');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow']);
        $config->set('AutoFormat.AutoParagraph', false);
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('Cache.SerializerPath', storage_path('framework/cache/htmlpurifier'));
        $config->set('Core.Encoding', 'UTF-8');

        if (! is_dir(storage_path('framework/cache/htmlpurifier'))) {
            mkdir(storage_path('framework/cache/htmlpurifier'), 0775, true);
        }

        return self::$purifier = new HTMLPurifier($config);
    }
}
