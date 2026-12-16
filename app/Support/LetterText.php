<?php

namespace App\Support;

use App\Models\PrintLetterText;

/**
 * Editable, saved text on letters that use the print-letter layout.
 *
 * In a letter view:
 *     @letterContext('forward_booking', $booking->id)      // once, at the top (type must be in config letterhead.editable_types)
 *     @letterText('subject', 'div', 'lh-subject')            // key, tag, css class, placeholder
 *         Subject: Forward Booking Against Export          // default text, used until the user saves their own
 *     @endLetterText
 *     @letterText('note', 'div', '', 'Extra text')@endLetterText   // empty extra block: hidden unless filled; no brackets in the placeholder
 *
 * Without @letterContext the blocks print their default text and nothing can be edited.
 */
class LetterText
{
    /** Tags kept in saved text; every attribute is removed. */
    public const ALLOWED_TAGS = ['p', 'div', 'br', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li', 'span'];

    protected static ?string $type = null;
    protected static ?int $recordId = null;
    protected static ?PrintLetterText $record = null;
    protected static array $stack = [];

    public static function context(string $type, $recordId): void
    {
        static::$type = $type;
        static::$recordId = (int) $recordId;
        static::$stack = [];
        static::$record = PrintLetterText::with('editor')
            ->where('letter_type', $type)
            ->where('record_id', static::$recordId)
            ->first();
    }

    public static function active(): bool
    {
        return static::$type !== null;
    }

    public static function type(): ?string
    {
        return static::$type;
    }

    public static function recordId(): ?int
    {
        return static::$recordId;
    }

    public static function record(): ?PrintLetterText
    {
        return static::$record;
    }

    public static function open(string $key, string $tag = 'div', string $class = '', string $placeholder = ''): void
    {
        static::$stack[] = [$key, preg_match('/^[a-z0-9]+$/', $tag) ? $tag : 'div', $class, $placeholder];
    }

    public static function close(string $default): string
    {
        [$key, $tag, $class, $placeholder] = array_pop(static::$stack) ?? ['block', 'div', '', ''];

        $saved = static::$record?->content ?? [];
        $isSaved = static::active() && array_key_exists($key, $saved);
        $html = $isSaved ? (string) $saved[$key] : trim($default);
        $empty = static::isEmpty($html);

        if (!static::active()) {
            return $empty ? '' : '<'.$tag.($class !== '' ? ' class="'.e($class).'"' : '').'>'.$html.'</'.$tag.'>';
        }

        $classes = trim('lh-editable '.$class.($empty ? ' lh-empty' : ''));

        return '<'.$tag.' class="'.e($classes).'" data-key="'.e($key).'"'
            .($isSaved ? ' data-saved="1"' : '')
            .($placeholder !== '' ? ' data-placeholder="'.e($placeholder).'"' : '')
            .'>'.$html.'</'.$tag.'>';
    }

    public static function isEmpty(string $html): bool
    {
        return trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) === '';
    }

    /** Keep only simple formatting tags, without any attribute. */
    public static function sanitize(?string $html): string
    {
        $allowed = '<'.implode('><', static::ALLOWED_TAGS).'>';
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', (string) $html);
        $html = strip_tags($html, $allowed);
        $html = preg_replace('#<(/?)([a-z0-9]+)\b[^>]*>#i', '<$1$2>', $html);

        return trim($html);
    }

    /** Model class for a letter type, or null when the type is not editable. */
    public static function modelFor(string $type): ?string
    {
        $class = config('letterhead.editable_types.'.$type);

        return $class && class_exists($class) ? $class : null;
    }
}
