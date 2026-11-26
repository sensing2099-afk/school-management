<?php

use App\Models\Classroom;

if (! function_exists('km')) {
    /** លេខខ្មែរ: km(12) → ១២ */
    function km($n): string
    {
        return $n === null || $n === '' ? '' : Classroom::khmerNumber($n);
    }
}

if (! function_exists('avg_fmt')) {
    /** Format an average with 2 decimals, or "គ្មាន" like Excel */
    function avg_fmt(?float $v, int $dec = 2): string
    {
        return $v === null ? 'គ្មាន' : number_format($v, $dec);
    }
}

if (! function_exists('kh_date')) {
    function kh_date($date): string
    {
        if (! $date) {
            return '';
        }
        $d = $date instanceof \DateTimeInterface ? $date : new \DateTime($date);
        $m = ['', 'មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];

        return km($d->format('d')).' '.$m[(int) $d->format('n')].' '.km($d->format('Y'));
    }
}

if (! function_exists('clean_html')) {
    /** Very small allow-list sanitizer for teaching-plan content (no scripts, no event handlers) */
    function clean_html(?string $html): string
    {
        $html = strip_tags((string) $html, '<p><br><b><strong><i><em><u><h2><h3><h4><ul><ol><li><table><thead><tbody><tr><th><td><span><div>');
        $html = preg_replace('/\s(on\w+|style|class|id|src|href)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        return preg_replace('/<table/i', '<table class="table table-bordered table-sm"', $html);
    }
}
