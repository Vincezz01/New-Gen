<?php
/**
 * Sidebar menu definition.
 *  - 'admin' => true  : only shown to the admin (user_id 1), same rule the old navbar used
 *  - 'children'       : renders a dropdown
 * Active state is worked out from the current page (and ?o= for orders.php).
 */

/** Inline SVG icons (stroke style, inherit the text colour). Presentation only. */
function sb_icon(string $name): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'product'   => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'order'     => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
        'expenses'  => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'report'    => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        'clients'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'users'     => '<circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/>',
        'website'   => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
        'setting'   => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'menu'      => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'chevron'   => '<path d="m6 9 6 6 6-6"/>',
        'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . ($paths[$name] ?? '') . '</svg>';
}

function sb_is_admin(): bool
{
    return isset($_SESSION['userId']) && (int) $_SESSION['userId'] === 1;
}

function sb_menu(): array
{
    return [
        ['label' => 'Dashboard', 'icon' => sb_icon('dashboard'), 'url' => 'dashboard.php'],
        [
            'label' => 'Product', 'icon' => sb_icon('product'), 'admin' => true,
            'children' => [
                ['label' => 'Manage Product',  'url' => 'product.php'],
                ['label' => 'Brand',           'url' => 'brand.php'],
                ['label' => 'Category',        'url' => 'categories.php'],
                ['label' => 'Supplier',        'url' => 'suppliers.php'],
                ['label' => 'Manage Stock',    'url' => 'stock.php'],
            ],
        ],
        [
            'label' => 'Order', 'icon' => sb_icon('order'),
            'children' => [
                ['label' => 'Add Orders',    'url' => 'orders.php?o=add'],
                ['label' => 'Manage Orders', 'url' => 'orders.php?o=manord', 'also' => ['editOrd']],
            ],
        ],
        ['label' => 'Expenses', 'icon' => sb_icon('expenses'), 'url' => 'expenses.php'],
        ['label' => 'Report',  'icon' => sb_icon('report'), 'url' => 'report.php', 'admin' => true],
        ['label' => 'Clients', 'icon' => sb_icon('clients'), 'url' => 'clients.php'],
        [
            'label' => 'Users', 'icon' => sb_icon('users'), 'admin' => true,
            'children' => [
                ['label' => 'Manage User', 'url' => 'user.php'],
            ],
        ],
        ['label' => 'Website', 'icon' => sb_icon('website'), 'url' => 'website.php', 'admin' => true],
        ['label' => 'Setting', 'icon' => sb_icon('setting'), 'url' => 'setting.php', 'admin' => true],
    ];
}

/** True when $item's link points at the page currently being viewed. */
function sb_is_active(array $item): bool
{
    $parts = parse_url($item['url']);
    if (basename($_SERVER['SCRIPT_NAME']) !== $parts['path']) {
        return false;
    }
    if (empty($parts['query'])) {
        return true;
    }
    parse_str($parts['query'], $query);
    $mode = $_GET['o'] ?? '';
    return $mode === ($query['o'] ?? '') || in_array($mode, $item['also'] ?? [], true);
}
