<?php
/** HTML-escape a string. */
function ph_e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** Format a number as compact string: 125000 → "125K", 2100000 → "2.1M". */
function ph_fmt_views(int $n): string {
    if ($n >= 1_000_000) {
        $v = $n / 1_000_000;
        return (floor($v * 10) === $v * 10 ? number_format($v, 1) : round($v, 1)) . 'M';
    }
    if ($n >= 1_000) {
        $v = $n / 1_000;
        return (floor($v * 10) === $v * 10 ? number_format($v, 1) : round($v, 1)) . 'K';
    }
    return (string) $n;
}

/** Human-readable badge label. */
function ph_badge_label(string $badge): string {
    return match ($badge) {
        'gold'   => 'Gold Ambassador',
        'silver' => 'Silver Ambassador',
        'bronze' => 'Bronze Ambassador',
        default  => 'Ambassador',
    };
}

/** Tailwind CSS classes for a badge pill. */
function ph_badge_cls(string $badge): string {
    return match ($badge) {
        'gold'   => 'gold-shimmer text-on-secondary-fixed',
        'silver' => 'bg-surface-variant text-on-surface',
        'bronze' => 'bg-[#CD7F32] text-white',
        default  => 'bg-primary-container text-on-primary-container',
    };
}

/** Avatar border class by rank. */
function ph_rank_border(int $rank): string {
    return match ($rank) {
        1 => 'border-secondary-container gold-glow',
        2 => 'border-surface-variant',
        3 => 'border-[#CD7F32]/60',
        default => 'border-white',
    };
}

/** Find creator by TikTok handle (without @). */
function ph_creator_by_handle(string $handle, array $creators): ?array {
    foreach ($creators as $c) {
        if ($c['handle'] === ltrim($handle, '@')) return $c;
    }
    return null;
}
