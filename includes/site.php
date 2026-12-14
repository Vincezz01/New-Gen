<?php
/** Shared helpers for the public website (index.php) and its admin page (website.php). */
require_once __DIR__ . '/../php_action/db_connect.php';

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function peso($n): string { return '₱' . number_format((float) $n); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(): bool { return hash_equals(csrf(), (string) ($_POST['csrf'] ?? '')); }
/** UTF-8 safe shortening that does not need the mbstring extension. */
function cut(string $v, int $max): string { return preg_match('/^.{0,' . $max . '}/us', $v, $m) ? $m[0] : ''; }
function post(string $k, int $max = 255): string { return cut(trim((string) ($_POST[$k] ?? '')), $max); }

/** Prepare, bind and execute in one call. */
function q(string $sql, array $p = []) {
    global $connect;
    $st = $connect->prepare($sql);
    $st->execute($p ?: null);
    return $st->get_result();
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetch_all(MYSQLI_ASSOC); }

function settings(): array {
    $s = [
        'title' => 'Ready to put the Sun to work?', 'highlight' => 'Sun to work?',
        'sub' => 'Cut your electricity bill with a solar system engineered for your roof and your budget, designed, installed and supported by one local team.',
        'promo' => 'More storage for packages 5–9. Additional batteries available for {price} per battery.', 'addon' => '125000',
        'projects' => 'Ask us for photos and details of our recent installations.',
        'about' => 'Newgen Engineering provides solar and engineering solutions for homes, businesses and farms.',
        'areas' => 'Iloilo and Capiz', 'reviews' => 'What our customers say.',
        'bio' => 'Solar and engineering solutions for homes, businesses and farms in Iloilo and Capiz.',
        'email' => 'newgen.engr@gmail.com', 'phone' => '0962 541 7146', 'address' => 'Angela Avenue, Balabag, Santa Barbara, 5002 Iloilo',
        'name' => 'NEWGEN ENGINEERING', 'tab' => 'Newgen Engineering Solar Packages',
        'navy' => '#0F172A', 'sun' => '#FACC15', 'logo' => '', 'logo_light' => '', 'logosize' => '40', 'showname' => '1',
        'svc_title' => 'Services we can do for you.', 'svc_sub' => 'From the first site visit to the final switch-on, one team looks after your whole solar project.',
        'services' => "Solar Design & Installation | Custom-engineered rooftop systems sized to your electricity bill and installed by our own crew. | Explore solar systems\nSolar Equipment & Materials | Panels, inverters, mounting and cabling for homes, contractors and businesses. | Browse our installations\nBattery Storage & Backup | Keep the lights on during brownouts and use more of the power you generate. | See battery options",
        'faq' => "How much does a solar system cost? | It depends on your monthly electricity bill and the size of the system. Our packages show starting prices, and a free site assessment gives you an exact quote.\nHow do I choose the right package? | We match a package to your average monthly bill. Send us your bill and we will recommend the system size and whether you need battery storage.\nWill solar work during a brownout? | A grid-tied system switches off for safety during an outage. Adding a hybrid inverter and a battery keeps your essential appliances running.\nHow long does installation take? | Once the design and permits are ready, most homes are installed within a few days. We confirm the schedule after your site assessment.\nDo you provide after-sales support? | Yes. Equipment carries the manufacturer's warranty and our team stays available after installation. Ask us for the warranty details of the package you choose.",
        'case_metric' => '₱2,800/month to just ₱31.', 'case_quote' => 'Add your customer\'s own words here.', 'case_by' => 'Customer name, Town', 'case_img' => '',
        'hero_type' => 'default', 'hero_media' => '', 'hero_overlay' => '70', 'hero_x' => '50', 'hero_y' => '78', 'hero_height' => '640', 'hero_dim' => 'side',
        'areas_list' => "Iloilo | Our home base. Free site assessments for homes, businesses and farms.\nCapiz | Free site assessments available. Contact us to schedule a visit.\nAklan | Ask us whether your property is within reach.\nAntique | Ask us whether your property is within reach.\nGuimaras | Ask us whether your property is within reach.",
        'cta_title' => 'Ready to make the switch?', 'hours' => 'Monday to Saturday, 8:00 AM to 5:00 PM', 'tagline' => 'Powering homes with the sun.',
    ];
    foreach (SITE_PAGE_COPY as $pid => $c) { $s["pg_{$pid}_eyebrow"] = $c[0]; $s["pg_{$pid}_title"] = $c[1]; $s["pg_{$pid}_hl"] = $c[2]; $s["pg_{$pid}_sub"] = $c[3]; }
    foreach (rows('SELECT k, v FROM site_settings') as $r) { $s[$r['k']] = $r['v']; }
    return $s;
}

/** Why the last save_image() call returned '' (shown to the admin). */
function upload_problem(): string { return $GLOBALS['upload_problem'] ?? ''; }

/**
 * Save an uploaded image under /uploads and return its relative path, or '' if it could not be saved
 * (upload_problem() then says why). With GD enabled the picture is resized and re-encoded, which also
 * strips GPS data from phone photos; if that fails the original image is stored as it is.
 */
function save_image(array $f, int $max = 1600): string {
    $fail = function (string $why): string { $GLOBALS['upload_problem'] = $why; return ''; };
    $GLOBALS['upload_problem'] = '';
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return $fail('the photo is bigger than the server upload limit (' . ini_get('upload_max_filesize') . '). Choose a smaller photo or raise upload_max_filesize in php.ini');
    if ($err === UPLOAD_ERR_NO_TMP_DIR || $err === UPLOAD_ERR_CANT_WRITE) return $fail('the server has no writable temporary folder for uploads');
    if ($err !== UPLOAD_ERR_OK) return $fail('the upload did not finish, please try again');
    if ($f['size'] > 8 * 1048576) return $fail('the photo is bigger than 8 MB');

    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? '';
    if ($ext === '') return $fail('only JPG, PNG or WEBP photos are accepted');
    if ($info[0] * $info[1] > 30000000) return $fail('the photo has too many pixels (over 30 megapixels)');

    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_dir($dir) || !is_writable($dir)) return $fail('the uploads folder is missing or not writable. Create the "uploads" folder next to index.php and make it writable (chmod 755 or 775)');

    $path = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . basename($path);
    $store = function () use ($f, $dest): bool { return is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $dest) : copy($f['tmp_name'], $dest); };

    $canWrite = ['jpg' => 'imagejpeg', 'png' => 'imagepng', 'webp' => 'imagewebp'][$ext];
    if (function_exists('imagecreatefromstring') && function_exists($canWrite)) {
        $im = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        if ($im) {
            if ($ext === 'jpg' && function_exists('exif_read_data')) {
                $turn = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($f['tmp_name'])['Orientation'] ?? 0] ?? 0;
                if ($turn && ($rot = imagerotate($im, $turn, 0))) $im = $rot;
            }
            $k = min(1, $max / max(imagesx($im), imagesy($im)));
            $out = imagecreatetruecolor(max(1, (int) (imagesx($im) * $k)), max(1, (int) (imagesy($im) * $k)));
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagecopyresampled($out, $im, 0, 0, 0, 0, imagesx($out), imagesy($out), imagesx($im), imagesy($im));
            $ok = $ext === 'png' ? @imagepng($out, $dest) : ($ext === 'webp' ? @imagewebp($out, $dest) : @imagejpeg($out, $dest, 82));
            if ($ok && is_file($dest)) return $path;
        }
    }
    // GD missing or could not re-encode this picture: keep the original file
    return $store() ? $path : $fail('the server could not save the file into the uploads folder');
}

/** Save a hero cover: a photo (via save_image) or an MP4/WEBM video. Returns [path, 'image'|'video'] or ['', '']. */
function save_media(array $f): array {
    $name = (string) ($f['name'] ?? '');
    $isVid = (bool) preg_match('/\.(mp4|m4v|webm)$/i', $name) || str_starts_with((string) ($f['type'] ?? ''), 'video/');
    if (!$isVid) { $p = save_image($f, 2400); return [$p, $p ? 'image' : '']; }
    $fail = function (string $why): array { $GLOBALS['upload_problem'] = $why; return ['', '']; };
    $GLOBALS['upload_problem'] = '';
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return $fail('the video is bigger than the server upload limit (' . ini_get('upload_max_filesize') . '). Use a shorter or more compressed video, or raise upload_max_filesize in php.ini');
    if ($err !== UPLOAD_ERR_OK) return $fail('the upload did not finish, please try again');
    if ($f['size'] > 60 * 1048576) return $fail('the video is bigger than 60 MB. Compress it or use a shorter clip');
    $head = (string) @file_get_contents($f['tmp_name'], false, null, 0, 12);
    if (substr($head, 4, 4) === 'ftyp') $ext = 'mp4';
    elseif (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") $ext = 'webm';
    else return $fail('only MP4 (H.264) or WEBM videos are accepted');
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_dir($dir) || !is_writable($dir)) return $fail('the uploads folder is missing or not writable');
    $path = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . basename($path);
    $ok = is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $dest) : copy($f['tmp_name'], $dest);
    return $ok ? [$path, 'video'] : $fail('the server could not save the video into the uploads folder');
}

/** Turn a multiple-file input into a list of single files. */
function files(string $k): array {
    $out = [];
    foreach ($_FILES[$k]['name'] ?? [] as $i => $n) $out[] = array_map(fn($col) => $col[$i], $_FILES[$k]);
    return $out;
}
function drop_file(string $path): void {
    if (preg_match('#^uploads/[a-f0-9]+\.(jpg|png|webp|mp4|webm)$#', $path)) @unlink(__DIR__ . '/../' . $path);
}

/* ======================================================================
   Page layout (Content & Design builder): section order, alignment, spacing,
   custom sections and rich text. Stored as JSON in site_settings key "layout".
   ====================================================================== */
const SITE_SECTIONS = [   // id => [menu label, padding top, padding bottom, show in menu by default]
    'hero' => ['Home', 96, 96, true], 'strip' => ['Photo strip', 28, 28, false], 'services' => ['Services', 80, 80, true], 'packages' => ['Solar Packages', 80, 80, true],
    'projects' => ['Projects', 80, 80, true], 'about' => ['About', 72, 72, true], 'reviews' => ['Reviews', 80, 80, true], 'lead' => ['Contact banner', 48, 48, false], 'faq' => ['FAQ', 80, 80, true],
    'phero' => ['Page header', 0, 0, false], 'areas' => ['Service areas', 80, 80, true]];

/** The client-side pages. id => [menu label, file, built-in sections in default order]. Each page has its own layout. */
const SITE_PAGES = [
    'home'     => ['Home', 'index.php', ['hero', 'strip', 'services', 'lead']],
    'packages' => ['Solar Packages', 'packages.php', ['phero', 'packages', 'lead']],
    'projects' => ['Projects', 'projects.php', ['phero', 'projects', 'lead']],
    'about'    => ['About', 'about.php', ['phero', 'about', 'lead']],
    'reviews'  => ['Reviews', 'reviews.php', ['phero', 'reviews', 'lead']],
    'faq'      => ['FAQ', 'faq.php', ['phero', 'faq', 'lead']],
    'areas'    => ['Service Areas', 'areas.php', ['phero', 'areas', 'lead']],
];
/** Page header texts (eyebrow, title, highlighted words, subtitle) for every page except Home. */
const SITE_PAGE_COPY = [
    'packages' => ['Solar packages', 'Solar packages for your bill.', 'for your bill.', 'Explore recommended packages by monthly electricity bill and ask about the option that fits your property.'],
    'projects' => ['Our work', 'Our installations, up close.', 'up close.', 'Photos and details of recent solar installations.'],
    'about'    => ['About us', 'Engineers who put the sun to work.', 'put the sun to work.', 'Local solar and engineering for homes, businesses and farms.'],
    'reviews'  => ['Client experiences', 'Real results from real homes.', 'real homes.', 'Hear from customers who made the switch to solar.'],
    'faq'      => ['Common questions', 'Answers before you ask.', 'before you ask.', 'Everything people usually want to know before going solar.'],
    'areas'    => ['Service areas', 'Where we install solar.', 'we install solar.', 'We design and install solar for homes, businesses and farms across Western Visayas.'],
];
function site_page_id($v): string { return isset(SITE_PAGES[(string) $v]) ? (string) $v : 'home'; }
function site_layout_key(string $page): string { return $page === 'home' ? 'layout' : 'layout_' . $page; }
/** Top menu: every page the admin has not switched off, with the admin's label. */
function nav_get(array $s): array {
    $out = [];
    foreach (SITE_PAGES as $id => $pg) {
        if (($s['nav_' . $id . '_off'] ?? '') === '1') continue;
        $out[] = [$id, $pg[1], trim((string) ($s['nav_' . $id] ?? '')) !== '' ? cut(trim($s['nav_' . $id]), 30) : $pg[0]];
    }
    return $out;
}

/** Split a "a | b | c" per-line text field into rows. */
function site_lines(string $v, int $parts): array {
    $out = [];
    foreach (preg_split('/\R/', $v) as $ln) { $p = array_map('trim', explode('|', $ln, $parts)); if ($p[0] !== '') $out[] = array_pad($p, $parts, ''); }
    return $out;
}

/** Keep only safe CSS declarations. */
function css_clean(string $st): string {
    $ok = ['color', 'background-color', 'font-size', 'text-align', 'font-weight', 'font-style', 'text-decoration', 'text-decoration-line'];
    $out = [];
    foreach (explode(';', $st) as $d) {
        $kv = explode(':', $d, 2); $k = strtolower(trim($kv[0])); $v = trim($kv[1] ?? '');
        if (in_array($k, $ok, true) && $v !== '' && preg_match('/^[#a-z0-9(),.% \-]+$/i', $v) && stripos($v, 'url') === false && stripos($v, 'expression') === false) $out[] = "$k:$v";
    }
    return implode(';', $out);
}

/** Whitelist-based HTML cleaner for text written in the visual editor. */
function rich_clean(string $html, int $max = 8000): string {
    $html = trim(cut($html, $max));
    if ($html === '') return '';
    if (!class_exists('DOMDocument')) return nl2br(e(strip_tags($html)));
    $tags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'span', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'h4', 'blockquote', 'div'];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
    libxml_clear_errors();
    $body = $doc->getElementsByTagName('body')->item(0);
    if (!$body) return '';
    $walk = function (DOMNode $n) use (&$walk, $tags, $doc) {
        foreach (iterator_to_array($n->childNodes) as $c) {
            if ($c->nodeType === XML_COMMENT_NODE) { $n->removeChild($c); continue; }
            if ($c->nodeType !== XML_ELEMENT_NODE) continue;
            $t = strtolower($c->nodeName);
            if (in_array($t, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'img'], true)) { $n->removeChild($c); continue; }
            $walk($c);
            if ($t === 'font') {   // old-style font tag -> span
                $span = $doc->createElement('span');
                if ($c->getAttribute('color') !== '') $span->setAttribute('style', 'color:' . $c->getAttribute('color'));
                while ($c->firstChild) $span->appendChild($c->firstChild);
                $n->replaceChild($span, $c); $c = $span; $t = 'span';
            }
            if (!in_array($t, $tags, true)) { while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue; }
            foreach (iterator_to_array($c->attributes) as $a) {
                $k = strtolower($a->name); $v = $a->value;
                if ($k === 'style') { $cl = css_clean($v); if ($cl !== '') $c->setAttribute('style', $cl); else $c->removeAttribute('style'); }
                elseif ($k === 'href' && $t === 'a' && preg_match('~^(https?://|mailto:|tel:|#)~i', trim($v))) $c->setAttribute('href', trim($v));
                else $c->removeAttribute($a->name);
            }
            if ($t === 'a') { $c->setAttribute('rel', 'noopener noreferrer'); if ($c->hasAttribute('href') && $c->getAttribute('href')[0] !== '#') $c->setAttribute('target', '_blank'); }
        }
    };
    $walk($body);
    $out = '';
    foreach ($body->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim(cut($out, $max));
}

/** Validate / normalise a layout (from the admin form or from the database). */
function layout_clean($raw, string $page = 'home'): array {
    $builtin = SITE_PAGES[site_page_id($page)][2];
    $in = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
    $n = fn($v, $lo, $hi) => max($lo, min($hi, (int) $v));
    $custom = [];
    foreach ((array) ($in['custom'] ?? []) as $id => $c) {
        if (!preg_match('/^c[a-z0-9]{4,12}$/', (string) $id) || count($custom) >= 12 || !is_array($c)) continue;
        $img = (string) ($c['img'] ?? '');
        $custom[$id] = ['title' => cut(trim((string) ($c['title'] ?? '')), 120), 'html' => rich_clean((string) ($c['html'] ?? '')),
            'img' => preg_match('#^uploads/[a-f0-9]+\.(jpg|png|webp)$#', $img) ? $img : '', 'pos' => in_array($c['pos'] ?? '', ['none', 'left', 'right', 'top'], true) ? $c['pos'] : 'none'];
    }
    $known = array_merge($builtin, array_keys($custom));
    $order = [];
    foreach ((array) ($in['order'] ?? []) as $id) if (in_array($id, $known, true) && !in_array($id, $order, true)) $order[] = $id;
    $def = $builtin;
    foreach ($known as $id) {
        if (in_array($id, $order, true)) continue;
        $at = 0;                                                    // slot a missing built-in section after its natural predecessor
        if (($k = array_search($id, $def, true)) !== false) for ($q = $k - 1; $q >= 0; $q--) { $pos = array_search($def[$q], $order, true); if ($pos !== false) { $at = $pos + 1; break; } }
        else $at = count($order);
        array_splice($order, $at, 0, [$id]);
    }
    $secIn = (array) ($in['sec'] ?? []); $sec = [];
    foreach ($known as $id) {
        $x = (array) ($secIn[$id] ?? []); $d = SITE_SECTIONS[$id] ?? [$custom[$id]['title'] ?: 'Section', 72, 72, true];
        $sec[$id] = ['align' => in_array($x['align'] ?? '', ['left', 'center', 'right'], true) ? $x['align'] : 'left',
            'pt' => $n($x['pt'] ?? $d[1], 0, 300), 'pb' => $n($x['pb'] ?? $d[2], 0, 300), 'mt' => $n($x['mt'] ?? 0, 0, 200), 'mb' => $n($x['mb'] ?? 0, 0, 200),
            'bg' => preg_match('/^#[0-9a-f]{6}$/i', (string) ($x['bg'] ?? '')) ? $x['bg'] : '', 'hidden' => !empty($x['hidden']),
            'menu' => array_key_exists('menu', $x) ? !empty($x['menu']) : ($d[3] ?? true), 'label' => cut(trim((string) ($x['label'] ?? '')), 30) ?: cut($d[0], 30)];
    }
    $rich = [];
    if (!empty($in['rich']['about'])) { $h = rich_clean((string) $in['rich']['about'], 4000); if ($h !== '') $rich['about'] = $h; }
    return ['order' => $order, 'sec' => $sec, 'custom' => $custom, 'rich' => $rich];
}
function layout_get(array $s, string $page = 'home'): ?array { $k = site_layout_key($page); return ($s[$k] ?? '') !== '' ? layout_clean($s[$k], $page) : null; }

function site_on(string $hex): string {
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    return .299 * $r + .587 * $g + .114 * $b > 150 ? '#0F172A' : '#FFFFFF';
}
/** class + style for the wrapper around a page section. */
function blk_attrs(?array $x): array {
    if (!$x) return ['blk', ''];
    $cls = 'blk al-' . $x['align'] . ' pt pb' . ($x['bg'] ? ' has-bg' : '');
    $st = "--pt:{$x['pt']}px;--pb:{$x['pb']}px;margin-top:{$x['mt']}px;margin-bottom:{$x['mb']}px" . ($x['bg'] ? ";--bg:{$x['bg']};--fg:" . site_on($x['bg']) : '');
    return [$cls, $st];
}
function custom_html(string $id, array $c, bool $edit): string {
    $pos = $c['img'] ? $c['pos'] : 'none';
    $img = $c['img'] ? '<div class="cs-img"><img src="' . e($c['img']) . '" alt=""></div>' : '';
    $t = $edit ? ' data-c="title" contenteditable="true" spellcheck="false"' : '';
    $h = $edit ? ' data-c="html" data-rich contenteditable="true"' : '';
    $title = ($c['title'] !== '' || $edit) ? '<h2' . $t . '>' . e($c['title']) . '</h2>' : '';
    return '<section id="' . $id . '"><div class="wrap cs cs-' . $pos . '">' . $img . '<div class="cs-body">' . $title . '<div class="rich"' . $h . '>' . $c['html'] . '</div></div></div></section>';
}
