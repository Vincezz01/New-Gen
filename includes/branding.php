<?php
/**
 * Admin branding: sidebar title, logo and sidebar colour.
 * Stored in the existing `site_settings` table (keys start with "admin_"), so every admin
 * and every browser sees the same branding. Needs $connect (php_action/db_connect.php).
 */

function brand_e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function admin_brand_defaults(): array
{
    return [
        'admin_title'      => 'SOLAR GRID CRM',
        'admin_logo'       => '',      // relative path under uploads/, '' = built-in sun icon
        'admin_logo_size'  => '36',    // logo height in px (24-56)
        'admin_show_title' => '1',     // show the title next to the logo
        'admin_sidebar'    => '',      // '' = default white, otherwise #rrggbb
    ];
}

function admin_brand_valid_color($c): bool
{
    return is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c) === 1;
}

/** Current branding with defaults filled in and every value sanitised. */
function admin_brand(): array
{
    static $brand = null;
    if ($brand !== null) {
        return $brand;
    }
    global $connect;
    $brand = admin_brand_defaults();
    try {
        if ($connect) {
            $res = $connect->query("SELECT k, v FROM site_settings WHERE k IN ('admin_title','admin_logo','admin_logo_size','admin_show_title','admin_sidebar')");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $brand[$r['k']] = $r['v'];
                }
            }
        }
    } catch (Throwable $e) {
        // table not created yet: keep the defaults
    }
    if (trim($brand['admin_title']) === '') {
        $brand['admin_title'] = admin_brand_defaults()['admin_title'];
    }
    if (!preg_match('#^uploads/[a-f0-9]+\.(jpg|png|webp)$#', $brand['admin_logo']) || !is_file(__DIR__ . '/../' . $brand['admin_logo'])) {
        $brand['admin_logo'] = '';
    }
    $brand['admin_logo_size'] = (string) min(56, max(24, (int) $brand['admin_logo_size']));
    $brand['admin_show_title'] = $brand['admin_show_title'] === '' ? '' : '1';
    if (!admin_brand_valid_color($brand['admin_sidebar'])) {
        $brand['admin_sidebar'] = '';
    }
    return $brand;
}

/** Save a set of admin_* settings (creates the table if an old database does not have it). */
function admin_brand_save(array $values): void
{
    global $connect;
    $connect->query('CREATE TABLE IF NOT EXISTS site_settings (k VARCHAR(40) PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $st = $connect->prepare('REPLACE INTO site_settings (k, v) VALUES (?, ?)');
    foreach ($values as $k => $v) {
        $st->bind_param('ss', $k, $v);
        $st->execute();
    }
    $st->close();
}

/** True when white text reads better than dark text on this colour. */
function admin_brand_is_dark(string $hex): bool
{
    [$r, $g, $b] = array_map(function ($i) use ($hex) {
        $c = hexdec(substr($hex, 1 + $i * 2, 2)) / 255;
        return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }, [0, 1, 2]);
    return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) < 0.4;
}

/** A <style> block with the sidebar colours. Empty for the default white sidebar. */
function admin_brand_style(): string
{
    $hex = admin_brand()['admin_sidebar'];
    if ($hex === '') {
        return '';
    }
    if (admin_brand_is_dark($hex)) {
        $v = [
            'bg' => $hex, 'border' => 'rgba(255,255,255,.12)', 'divider' => 'rgba(255,255,255,.12)',
            'brand' => '#ffffff', 'text' => '#e2e8f0', 'sub' => '#cbd5e1', 'icon' => '#cbd5e1',
            'hover-bg' => 'rgba(255,255,255,.10)', 'hover-text' => '#ffffff', 'hover-icon' => '#ffffff',
            'active-bg' => 'rgba(255,255,255,.18)', 'active-text' => '#ffffff', 'active-ring' => 'rgba(255,255,255,.22)', 'bar' => '#ffffff',
            'btn-bg' => 'rgba(255,255,255,.08)', 'btn-border' => 'rgba(255,255,255,.18)', 'btn-text' => '#e2e8f0', 'btn-hover' => 'rgba(255,255,255,.16)',
            'user-bg' => 'rgba(255,255,255,.08)', 'user-border' => 'rgba(255,255,255,.12)', 'user-text' => '#ffffff',
            'user-icon-bg' => 'rgba(255,255,255,.2)', 'user-icon' => '#ffffff',
            'logout-hover-bg' => 'rgba(248,113,113,.18)', 'logout-hover' => '#fecaca',
        ];
    } else {
        $v = [
            'bg' => $hex, 'border' => 'rgba(15,23,42,.12)', 'divider' => 'rgba(15,23,42,.10)',
            'brand' => '#0f172a', 'text' => '#1e293b', 'sub' => '#475569', 'icon' => '#475569',
            'hover-bg' => 'rgba(15,23,42,.07)', 'hover-text' => '#0f172a', 'hover-icon' => 'var(--m-primary)',
            'active-bg' => 'rgba(255,255,255,.65)', 'active-text' => 'var(--m-primary)', 'active-ring' => 'rgba(15,23,42,.10)', 'bar' => 'var(--m-primary)',
            'btn-bg' => 'rgba(255,255,255,.5)', 'btn-border' => 'rgba(15,23,42,.14)', 'btn-text' => '#334155', 'btn-hover' => 'rgba(255,255,255,.85)',
            'user-bg' => 'rgba(255,255,255,.5)', 'user-border' => 'rgba(15,23,42,.08)', 'user-text' => '#0f172a',
            'user-icon-bg' => 'rgba(255,255,255,.85)', 'user-icon' => 'var(--m-primary)',
            'logout-hover-bg' => 'rgba(220,38,38,.10)', 'logout-hover' => '#b91c1c',
        ];
    }
    $css = ':root{';
    foreach ($v as $k => $val) {
        $css .= '--sbx-' . $k . ':' . $val . ';';
    }
    return '<style id="adminBrandColors">' . $css . '}</style>';
}

/** Brand block for the sidebar header: logo (or the sun icon) plus the title. */
function admin_brand_mark(string $iconSvg): string
{
    $b = admin_brand();
    if ($b['admin_logo'] !== '') {
        $mark = '<img class="sb-logo" src="' . brand_e($b['admin_logo']) . '" alt="' . brand_e($b['admin_title']) . ' logo" style="height:' . (int) $b['admin_logo_size'] . 'px">';
    } else {
        $mark = '<span class="sb-badge">' . $iconSvg . '</span>';
    }
    $label = ($b['admin_logo'] === '' || $b['admin_show_title'] === '1')
        ? '<span class="sb-label sb-brand-title">' . brand_e($b['admin_title']) . '</span>'
        : '';
    return $mark . $label;
}
