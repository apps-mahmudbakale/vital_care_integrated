<?php

namespace App\Support;

/**
 * Server-side sanitiser for the Summernote fields used by medical reports.
 *
 * Rich text is stored as HTML and rendered unescaped only in the dedicated
 * print view, so it must be cleaned on write. HTMLPurifier ships with the
 * project's installed dependencies; the strip_tags fallback keeps the
 * behaviour safe if it is ever removed.
 */
class RichTextSanitizer
{
    private const ALLOWED = 'p,br,strong,b,em,i,u,s,ul,ol,li,h3,h4,h5,blockquote,'
        . 'a[href|target|rel],table,thead,tbody,tfoot,tr,th[colspan|rowspan],'
        . 'td[colspan|rowspan],div,span,code,pre';

    private static ?\HTMLPurifier $purifier = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        if (!class_exists(\HTMLPurifier::class)) {
            return strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li>');
        }

        $clean = self::purifier()->purify($html);

        return trim($clean) === '' ? null : $clean;
    }

    private static function purifier(): \HTMLPurifier
    {
        if (self::$purifier === null) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('HTML.Allowed', self::ALLOWED);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('Attr.AllowedRel', ['noopener', 'noreferrer']);

            self::$purifier = new \HTMLPurifier($config);
        }

        return self::$purifier;
    }
}
