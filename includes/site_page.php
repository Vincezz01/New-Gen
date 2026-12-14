<?php
/* Shared renderer for every client page. Each page file (index.php, packages.php, ...) sets $PAGE and includes this file. */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/site.php';
$PAGE = site_page_id($PAGE ?? 'home');
$s = settings();
// Edit mode: the admin's "Content & Design" tab shows this page in a frame with clickable text (website.php?tab=content)
$EDIT = isset($_GET['edit']) && (int) ($_SESSION['userId'] ?? 0) === 1;
$ed = fn($k) => $EDIT ? ' data-k="' . $k . '" contenteditable="true" spellcheck="false" title="Click to edit"' : '';
$L = layout_get($s, $PAGE);                              // null until the admin saves a custom layout
$msg = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = SITE_PAGES[$PAGE][1];
    if (!csrf_ok() || post('website') !== '') {                       // "website" is a spam trap
        $_SESSION['flash'] = 'Your form expired. Please try again.';
    } elseif (time() - ($_SESSION['sent'] ?? 0) < 20) {
        $_SESSION['flash'] = 'Please wait a few seconds before sending again.';
    } elseif (post('form') === 'inquiry') {
        $name = post('name', 150); $phone = post('phone', 25); $street = post('street'); $town = post('town', 100);
        $prov = in_array(post('province'), ['Iloilo', 'Capiz', 'Aklan', 'Antique', 'Guimaras'], true) ? post('province') : 'Other';
        $type = in_array(post('type'), ['Commercial', 'Farm/Industrial'], true) ? post('type') : 'Residential';
        $bill = trim((string) ($_POST['bill'] ?? ''));
        $digits = strlen(preg_replace('/\D/', '', $phone));
        $bad = '';
        if (mb_strlen($name) < 2 || preg_match('/[<>\d]/', $name)) $bad = 'Please enter your full name (letters only).';
        elseif (!preg_match('/^[0-9+\-() .]{7,25}$/', $phone) || $digits < 7 || $digits > 15) $bad = 'Please enter a valid contact number.';
        elseif ($bill === '' || !is_numeric($bill) || (float) $bill < 0 || (float) $bill > 9999999) $bad = 'Please enter your monthly electricity bill as a number.';
        elseif (mb_strlen($street) < 3 || mb_strlen($town) < 2) $bad = 'Please enter your street / barangay and town or city.';
        if ($bad) { $_SESSION['flash'] = $bad; }
        elseif ($name && $phone && $street && $town) {
            $pkg = rows('SELECT * FROM solar_packages WHERE package_id = ? AND is_active = 1', [(int) post('package')])[0] ?? null;
            q('INSERT INTO site_assessments (reference_no, monthly_bill_amount, property_type, package_id, estimated_total_price, estimated_total_kwh, full_name, phone_number, street_address, municipality_city, province, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
              ['TMP-' . bin2hex(random_bytes(8)), min(max((float) post('bill'), 0), 99999999), $type, $pkg['package_id'] ?? null, $pkg['base_price'] ?? 0, $pkg['base_battery_kwh'] ?? 0, $name, $phone, $street, $town, $prov, post('notes', 1000)]);
            $id = $connect->insert_id;
            $ref = sprintf('FSA-%s-%04d', date('Y'), $id);
            q('UPDATE site_assessments SET reference_no = ? WHERE assessment_id = ?', [$ref, $id]);
            // Show the lead on the CRM Clients page too
            q("INSERT INTO clients (name, contact, address, status, notes, assessment_id) VALUES (?,?,?,'inquiry',?,?)", [$name, $phone, "$street, $town, $prov", "Synced from Site Assessment $ref", $id]);
            $_SESSION['flash'] = "Thank you. Your reference number is $ref.";
            $_SESSION['sent'] = time();
        } else $_SESSION['flash'] = 'Please fill in your name, number and address.';
    } elseif (post('form') === 'review') {
        $name = post('name', 100); $text = post('review', 600); $rating = (int) post('rating');
        $bad = '';
        if (mb_strlen($name) < 2 || preg_match('/[<>]/', $name)) $bad = 'Please enter your name.';
        elseif (mb_strlen($text) < 10) $bad = 'Please write at least 10 characters in your review.';
        elseif ($rating < 1 || $rating > 5) $bad = 'Please choose a rating from 1 to 5 stars.';
        elseif (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? 0) === UPLOAD_ERR_OK && !@getimagesize($_FILES['photo']['tmp_name'])) $bad = 'The photo must be a JPG, PNG or WEBP picture.';
        if ($bad) { $_SESSION['flash'] = $bad; }
        elseif ($name && $text && $rating >= 1 && $rating <= 5) {
            $photo = save_image($_FILES['photo'] ?? []);
            q('INSERT INTO site_reviews (name, place, rating, review, photo) VALUES (?,?,?,?,?)', [$name, post('place', 100), $rating, $text, $photo]);
            $_SESSION['flash'] = 'Thank you. Your review will appear after approval.';
            $_SESSION['sent'] = time();
        } else $_SESSION['flash'] = 'Please add your name, a rating and your review.';
    }
    header("Location: $back");
    exit;
}

$packages = rows('SELECT * FROM solar_packages WHERE is_active = 1 ORDER BY sort_order, package_id');
$specs = $pics = [];
foreach (rows('SELECT * FROM package_equipment ORDER BY sort_order') as $r) $specs[$r['package_id']][] = $r['item_description'];
$gallery = [];
foreach (rows('SELECT * FROM site_photos ORDER BY id DESC') as $r) {
    if ($r['package_id']) $pics[$r['package_id']][] = $r['path']; else $gallery[] = $r;
}
$reviews = rows("SELECT * FROM site_reviews WHERE status = 'Published' ORDER BY id DESC LIMIT 30");

$color = fn($c, $d) => preg_match('/^#[0-9a-f]{6}$/i', $c) ? $c : $d;
$navy = $color($s['navy'], '#0F172A'); $sun = $color($s['sun'], '#FACC15');
$on = function ($h) { [$r, $g, $b] = sscanf($h, '#%02x%02x%02x'); return .299 * $r + .587 * $g + .114 * $b > 150 ? '#0F172A' : '#FFFFFF'; };
$title = e($s['title']);
if ($s['highlight'] !== '') $title = str_replace(e($s['highlight']), '<span>' . e($s['highlight']) . '</span>', $title);
$hT = $s['hero_type'] ?? 'default'; $hM = (string) ($s['hero_media'] ?? '');
if (!preg_match('#^uploads/[a-f0-9]+\.(jpg|png|webp|mp4|webm)$#', $hM) || !in_array($hT, ['image', 'video'], true)) { $hT = 'default'; $hM = ''; }
$hn = function ($k, $lo, $hi, $d) use ($s) { $v = $s[$k] ?? $d; return is_numeric($v) ? max($lo, min($hi, (int) $v)) : $d; };
$hStyle = '--ov:' . ($hn('hero_overlay', 0, 90, 70) / 100) . ';--bx:' . $hn('hero_x', 0, 100, 50) . '%;--by:' . $hn('hero_y', 0, 100, 78) . '%;--hh:' . $hn('hero_height', 320, 900, 640) . 'px;';
function pk_bill(array $p): string {
    if (trim((string) $p['bill_label']) !== '') return $p['bill_label'];
    return (float) $p['min_monthly_bill'] <= 0 ? peso($p['max_monthly_bill']) . ' and below' : peso($p['min_monthly_bill']) . ' – ' . peso($p['max_monthly_bill']);
}
$hidden = '<input type="hidden" name="csrf" value="' . csrf() . '"><input name="website" class="trap" tabindex="-1" autocomplete="off" aria-hidden="true">';
?>
<?php
$I = fn($d, $w = 24) => '<svg class="ic" width="' . $w . '" height="' . $w . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$ICON = [
    'leaf' => '<path d="M5 19c0-8 5-14 15-14 0 9-5 15-13 15"/><path d="M5 19c2-5 5-8 9-10"/>',
    'bolt' => '<path d="M13 3 5 13.5h6L10 21l8-10.5h-6z"/>',
    'shield' => '<path d="M12 3 5 6v5.5c0 4.5 3 8 7 9.5 4-1.500 7-5 7-9.500V6z"/><path d="m9 12 2.200 2.200L15.500 10"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2.500M12 19.500V22M2 12h2.500M19.500 12H22M4.900 4.900l1.800 1.800M17.300 17.300l1.800 1.800M4.900 19.100l1.800-1.800M17.300 6.700l1.800-1.800"/>',
    'box' => '<path d="m3 7.500 9-4.500 9 4.500v9L12 21l-9-4.500z"/><path d="m3 7.500 9 4.500 9-4.500M12 12v9"/>',
    'battery' => '<rect x="3" y="7" width="16" height="10" rx="2"/><path d="M21 10.500v3M8 10l-1.500 2.500H10L8.500 15"/>',
    'pin' => '<path d="M12 21s7-6.100 7-11.500a7 7 0 0 0-14 0C5 14.900 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'phone' => '<path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
];
$svcIcons = ['sun', 'box', 'battery']; $svcLinks = ['packages.php', 'projects.php', 'packages.php'];
$svc = site_lines($s['services'], 3); $faq = site_lines($s['faq'], 2);
$nm = preg_split('/\s+/', trim($s['name']), 2); $wordmark = e($nm[0]) . (isset($nm[1]) ? ' <b>' . e($nm[1]) . '</b>' : '');
// photos for the moving strip: installation photos first, then package photos
$stripPics = array_map(fn($g) => ['src' => $g['path'], 'cap' => $g['place']], $gallery);
foreach ($packages as $p) foreach ($pics[$p['package_id']] ?? [] as $src) $stripPics[] = ['src' => $src, 'cap' => $p['package_name']];
$stripPics = array_slice($stripPics, 0, 16);
while ($stripPics && count($stripPics) < 8) $stripPics = array_merge($stripPics, $stripPics);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($PAGE === 'home' ? $s['tab'] : SITE_PAGES[$PAGE][0] . ' | ' . $s['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="custom/css/site.css?v=4" rel="stylesheet">
<link href="custom/css/packages.css?v=5" rel="stylesheet">
<style>:root{--navy:<?= $navy ?>;--sun:<?= $sun ?>;--on-navy:<?= $on($navy) ?>;--on-sun:<?= $on($sun) ?>;--logo:<?= min(96, max(24, (int) $s['logosize'])) ?>px}</style>
</head>
<body class="pg-<?= $PAGE ?>">
<header id="top"><div class="wrap bar">
  <a class="logo" href="index.php"<?= $EDIT ? ' data-logo title="Click to change the logo"' : '' ?>>
<?php if ($EDIT): ?>
    <img class="logoimg" src="<?= e($s['logo']) ?>" alt="logo"<?= $s['logo'] ? '' : ' hidden' ?>><span class="gear"<?= $s['logo'] ? ' hidden' : '' ?>>✱</span>
    <span class="nm wm"<?= $ed('name') ?><?= (!$s['logo'] || $s['showname']) ? '' : ' hidden' ?>><?= e($s['name']) ?></span>
<?php else: ?>
    <?php if ($s['logo']): ?><?php if ($s['logo_light'] !== ''): ?><img class="logo-light" src="<?= e($s['logo_light']) ?>" alt=""><?php endif ?><img class="logo-main" src="<?= e($s['logo']) ?>" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="gear" hidden>✱</span><?php else: ?><span class="gear">✱</span><?php endif ?>
    <?php if (!$s['logo'] || $s['showname']): ?><span class="wm"><?= $wordmark ?></span><?php endif ?>
<?php endif ?>
  </a>
  <div class="bar-r">
    <button class="sun cta" data-pkg="">Free Site Assessment <span aria-hidden="true">↗</span></button>
    <button class="burger" id="burger" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="menu"><span></span><span></span><span></span></button>
  </div>
  <nav id="menu"><?php foreach (nav_get($s) as [$nid, $nurl, $nlabel]) echo '<a href="' . ($EDIT ? '#' : $nurl) . '"' . ($EDIT ? ' data-page="' . $nid . '"' : '') . ($nid === $PAGE ? ' class="on" aria-current="page"' : '') . '>' . e($nlabel) . '</a>'; ?><a href="#contact">Contact</a></nav>
</div></header>
<?php if ($msg): ?><p class="flash" role="status"><?= e($msg) ?></p><?php endif ?>

<?php ob_start(); ?>
<div class="dark hero hm-<?= $hT ?> dm-<?= ($s['hero_dim'] ?? '') === 'full' ? 'full' : 'side' ?>" id="home" style="<?= $hStyle ?>"><div class="hero-media" aria-hidden="true"><?php
if ($hT === 'video') echo '<video src="' . e($hM) . '" autoplay muted loop playsinline preload="auto"></video>';
elseif ($hT === 'image') echo '<img src="' . e($hM) . '" alt="">';
?></div><div class="wrap"><div class="hero-in">
  <h1<?= $ed('title') ?>><?= $title ?></h1>
  <p class="lead"<?= $ed('sub') ?>><?= e($s['sub']) ?></p>
  <div class="cta-row"><a class="btn sun" href="#packages">Find Your Solar Package <span aria-hidden="true">↗</span></a><a class="btn glass" href="#services"><span aria-hidden="true">▶</span> See How It Works</a></div>
  <ul class="vp">
    <li><?= $I($ICON['leaf'], 26) ?><span>Lower Energy Costs</span></li>
    <li><?= $I($ICON['bolt'], 26) ?><span>Reliable &amp; Efficient</span></li>
    <li><?= $I($ICON['shield'], 26) ?><span>Expert Installation</span></li>
  </ul>
</div></div></div>
<?php $B['hero'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section class="strip" id="strip" aria-label="Recent installations"><?php if ($EDIT): ?><a class="ed-link ed-sec" href="website.php?tab=photos" target="_top">✎ Manage installation photos</a><?php endif ?><div class="marq"><div class="track">
<?php for ($copy = 0; $copy < 2; $copy++):
    if ($stripPics) foreach ($stripPics as $sp): ?><figure class="tile"<?= $copy ? ' aria-hidden="true"' : '' ?>><img src="<?= e($sp['src']) ?>" alt="<?= $copy ? '' : e($sp['cap'] ?: 'Solar installation') ?>" loading="lazy"><?php if ($sp['cap']): ?><figcaption><?= e($sp['cap']) ?></figcaption><?php endif ?></figure><?php endforeach;
    else for ($k = 0; $k < 6; $k++): ?><figure class="tile ph"<?= $copy ? ' aria-hidden="true"' : '' ?>><?= $I($ICON['sun'], 44) ?><figcaption>Your installation photos appear here</figcaption></figure><?php endfor;
endfor ?>
</div></div></section>
<?php $B['strip'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="services"><div class="wrap"><div class="head"><span class="eyebrow">What we do</span><h2<?= $ed('svc_title') ?>><?= e($s['svc_title']) ?></h2><p class="sub"<?= $ed('svc_sub') ?>><?= e($s['svc_sub']) ?></p></div>
<div class="cards3">
<?php foreach (array_slice($svc, 0, 6) as $i => $v): ?>
  <article class="svc"><span class="svc-ic"><?= $I($ICON[$svcIcons[$i % 3]], 26) ?></span><h3><?= e($v[0]) ?></h3><p><?= e($v[1]) ?></p><a class="more" href="<?= $svcLinks[$i % 3] ?>"><?= e($v[2] ?: 'Learn more') ?> <span aria-hidden="true">→</span></a></article>
<?php endforeach ?>
</div></div></section>
<?php $B['services'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="packages"><div class="wrap">
  <div class="head"><span class="eyebrow">Package guide</span><h2>Find a starting point for your solar system.</h2><p class="sub">Choose a monthly bill range to see the recommended package price and included equipment.</p><?php if ($EDIT): ?><a class="ed-link" href="website.php?tab=packages" target="_top">✎ Manage packages</a><?php endif ?></div>
  <div class="pk-filter" role="group" aria-label="Filter packages by monthly bill">
    <button type="button" class="on" data-f="all">All</button><button type="button" data-f="lt10">Under ₱10k</button><button type="button" data-f="10to20">₱10k – ₱20k</button><button type="button" data-f="gt20">₱20k+</button>
    <span class="pk-count" id="pkCount" aria-live="polite"></span>
  </div>
  <div class="pk-grid" id="pkGrid">
<?php foreach ($packages as $p): $id = $p['package_id']; ?>
    <article class="pk-card" data-min="<?= (float) $p['min_monthly_bill'] ?>" data-max="<?= (float) $p['max_monthly_bill'] ?>" data-id="<?= $id ?>" data-name="<?= e(strtolower($p['package_code'] . ' ' . $p['package_name'])) ?>">
<?php if (!empty($pics[$id])): ?>      <div class="pk-photos"><?php foreach ($pics[$id] as $n => $src): ?><img src="<?= e($src) ?>" alt="<?= e($p['package_name'] . ' photo ' . ($n + 1)) ?>" loading="lazy"><?php endforeach ?></div>
      <?php if (count($pics[$id]) > 1): ?><p class="pk-swipe">Swipe to see <?= count($pics[$id]) ?> photos</p><?php endif ?>
<?php endif ?>
      <span class="pk-label"><?= e(strtoupper($p['package_code'])) ?></span>
      <p class="pk-if">If your current monthly bill is</p><p class="pk-bill"><?= e(pk_bill($p)) ?></p>
      <div class="pk-price"><small>Recommended package</small><b><?= peso($p['base_price']) ?></b></div>
      <ul class="pk-list"><?php foreach ($specs[$id] ?? [] as $x): ?><li><?= $I('<path d="m5 12.500 4.500 4.500L19 7.500"/>', 18) ?><span><?= e($x) ?></span></li><?php endforeach ?></ul>
      <button type="button" class="sun pk-ask" data-pkg="<?= $id ?>">Ask about this package <span aria-hidden="true">↗</span></button>
      <?php if ($EDIT): ?><a class="ed-link" href="website.php?tab=packages#p-<?= $id ?>" target="_top">✎ Edit package &amp; photos</a><?php endif ?>
    </article>
<?php endforeach ?>
<?php if (!$packages): ?><p class="muted">Packages will appear here once they are added in the admin.</p><?php endif ?>
  </div>
  <p class="pk-empty" id="pkEmpty" hidden>No package matches this range. Choose “All” or contact us and we will help you pick.</p>
  <p class="pk-note">Some bill ranges overlap or have gaps. Contact us to confirm which package suits your property.</p>
  <div class="pk-addon"><span class="eyebrow">Battery expansion</span><h3>More storage for packages 5–9.</h3>
    <p<?= $ed('promo') ?>><?= e($EDIT ? $s['promo'] : str_replace('{price}', peso($s['addon']), $s['promo'])) ?></p></div>
</div></section>
<?php $B['packages'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="projects"><div class="wrap"><div class="head"><?php if ($EDIT): ?><a class="ed-link" href="website.php?tab=photos" target="_top">✎ Manage installation photos</a><?php endif ?><p class="sub"<?= $ed('projects') ?>><?= e($s['projects']) ?></p></div><div class="grid">
<?php foreach ($gallery as $g): ?><figure class="card shot"><img src="<?= e($g['path']) ?>" alt="<?= e($g['caption'] . ' in ' . $g['place']) ?>" loading="lazy"><b><?= e($g['place']) ?></b><div class="muted"><?= e($g['caption']) ?></div></figure><?php endforeach ?>
</div></div></section>
<?php $B['projects'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="about"><div class="wrap"><?php $ra = $L['rich']['about'] ?? ''; if ($ra !== '' || $EDIT): ?><div class="rich about-t"<?= $ed('about') ?><?= $EDIT ? ' data-rich' : '' ?>><?= $ra !== '' ? $ra : e($s['about']) ?></div><?php else: ?><p class="about-t"><?= e($s['about']) ?></p><?php endif ?></div></section>
<?php $B['about'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="reviews"><div class="wrap"><div class="head"><?php if ($EDIT): ?><a class="ed-link" href="website.php?tab=reviews" target="_top">✎ Manage reviews</a><?php endif ?><p class="sub"<?= $ed('reviews') ?>><?= e($s['reviews']) ?></p></div>
<?php if ($s['case_metric'] !== '' || $EDIT): ?>
<div class="case<?= $s['case_img'] ? '' : ' noimg' ?>">
  <?php if ($s['case_img']): ?><div class="case-img"><img src="<?= e($s['case_img']) ?>" alt="Customer electricity bill" loading="lazy"></div><?php endif ?>
  <div class="case-body"><span class="eyebrow">Featured result</span><h3<?= $ed('case_metric') ?>><?= e($s['case_metric']) ?></h3><blockquote<?= $ed('case_quote') ?>><?= e($s['case_quote']) ?></blockquote><div class="by"<?= $ed('case_by') ?>><?= e($s['case_by']) ?></div></div>
</div>
<?php endif ?>
<div class="cards3">
<?php foreach ($reviews as $r): ?><article class="card rev"><?php if ($r['photo']): ?><img src="<?= e($r['photo']) ?>" alt="Photo from <?= e($r['name']) ?>" loading="lazy"><?php endif ?><div class="stars"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div><p class="q"><?= e($r['review']) ?></p><div class="who"><b><?= e($r['name']) ?></b><?php if ($r['place']): ?><span class="tag"><?= e($r['place']) ?></span><?php endif ?><span class="badge">Verified review</span></div></article><?php endforeach ?>
</div><div class="center"><button class="sun" id="reviewBtn">Write a review</button></div></div></section>
<?php $B['reviews'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="lead"><div class="wrap"><div class="leadcard">
  <div class="lead-l"><span class="eyebrow">Let's talk about your project</span><h2<?= $ed('cta_title') ?>><?= e($s['cta_title']) ?></h2>
    <p class="area">We serve <span<?= $ed('areas') ?>><?= e($s['areas']) ?></span>.</p>
    <div class="cta-row"><button class="sun" data-pkg="">Get a Free Site Assessment <span aria-hidden="true">↗</span></button></div>
    <div class="quick"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $s['phone'])) ?>"><?= $I($ICON['phone'], 18) ?> <span<?= $ed('phone') ?>><?= e($s['phone']) ?></span></a><a href="mailto:<?= e($s['email']) ?>"><?= $I($ICON['mail'], 18) ?> <span<?= $ed('email') ?>><?= e($s['email']) ?></span></a></div></div>
  <div class="lead-r">
    <div class="meta"><?= $I($ICON['pin'], 22) ?><div><small>Business address</small><span<?= $ed('address') ?>><?= e($s['address']) ?></span></div></div>
    <div class="meta"><?= $I($ICON['clock'], 22) ?><div><small>Business hours</small><span<?= $ed('hours') ?>><?= e($s['hours']) ?></span></div></div>
  </div>
</div></div></section>
<?php $B['lead'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="faq"><div class="wrap narrow">
<div class="faq"><?php foreach (array_slice($faq, 0, 10) as $i => $f): ?><details<?= $i === 0 ? ' open' : '' ?> name="faq"><summary><?= e($f[0]) ?><span class="pm" aria-hidden="true"></span></summary><p><?= e($f[1]) ?></p></details><?php endforeach ?></div></div></section>
<?php $B['faq'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<?php
$pgT = e($s["pg_{$PAGE}_title"] ?? ''); $pgH = (string) ($s["pg_{$PAGE}_hl"] ?? '');
if ($pgH !== '') $pgT = str_replace(e($pgH), '<span>' . e($pgH) . '</span>', $pgT);
?>
<div class="dark hero pk-hero hm-<?= $hT ?> dm-<?= ($s['hero_dim'] ?? '') === 'full' ? 'full' : 'side' ?>" id="pagehead" style="<?= $hStyle ?>--hh:440px"><div class="hero-media" aria-hidden="true"><?php
if ($hT === 'video') echo '<video src="' . e($hM) . '" autoplay muted loop playsinline preload="auto"></video>';
elseif ($hT === 'image') echo '<img src="' . e($hM) . '" alt="">';
?></div><div class="wrap"><div class="hero-in">
  <span class="eyebrow pk-eb"<?= $ed("pg_{$PAGE}_eyebrow") ?>><?= e($s["pg_{$PAGE}_eyebrow"] ?? '') ?></span>
  <h1><?= $pgT ?></h1>
  <p class="lead"<?= $ed("pg_{$PAGE}_sub") ?>><?= e($s["pg_{$PAGE}_sub"] ?? '') ?></p>
  <div class="cta-row"><button class="btn sun" data-pkg="">Free Site Assessment <span aria-hidden="true">↗</span></button><?php if ($PAGE !== 'packages'): ?><a class="btn glass" href="<?= $EDIT ? '#' : 'packages.php' ?>">Solar packages <span aria-hidden="true">→</span></a><?php endif ?></div>
</div></div></div>
<?php $B['phero'] = ob_get_clean(); ?>

<?php ob_start(); ?>
<section id="areas"><div class="wrap">
  <div class="cards3 areas-g">
<?php foreach (site_lines($s['areas_list'], 2) as $ar): ?>
    <article class="svc"><span class="svc-ic"><?= $I($ICON['pin'], 26) ?></span><h3><?= e($ar[0]) ?></h3><p><?= e($ar[1]) ?></p><button type="button" class="more" data-pkg="">Check your property <span aria-hidden="true">→</span></button></article>
<?php endforeach ?>
  </div>
  <p class="pk-note">Service areas: <span<?= $ed('areas') ?>><?= e($s['areas']) ?></span>. Not on the list? Send a site assessment request and we will confirm.</p>
</div></section>
<?php $B['areas'] = ob_get_clean(); ?>

<?php
foreach ($L['order'] ?? SITE_PAGES[$PAGE][2] as $bid) {
    $bx = $L['sec'][$bid] ?? null;
    if ($bx && $bx['hidden'] && !$EDIT) continue;
    $bhtml = $B[$bid] ?? (isset($L['custom'][$bid]) ? custom_html($bid, $L['custom'][$bid], $EDIT) : '');
    [$bcls, $bst] = blk_attrs($bx);
    echo '<div class="' . $bcls . ($bx && $bx['hidden'] ? ' is-hidden' : '') . '" data-sec="' . $bid . '"' . ($bst ? ' style="' . $bst . '"' : '') . '>' . $bhtml . "</div>\n";
}
?>

<footer class="dark" id="contact"><div class="wrap">
  <div class="foot-top">
    <div class="foot-brand"><h3<?= $ed('name') ?>><?= e($s['name']) ?></h3><p<?= $ed('bio') ?>><?= e($s['bio']) ?></p></div>
    <div class="foot-col"><h4>Explore</h4><?php foreach (nav_get($s) as [$nid, $nurl, $nlabel]) echo '<a href="' . ($EDIT ? '#' : $nurl) . '"' . ($EDIT ? ' data-page="' . $nid . '"' : '') . '>' . e($nlabel) . '</a>'; ?></div>
    <div class="foot-col"><h4>Connect</h4><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $s['phone'])) ?>"><?= e($s['phone']) ?></a><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a><a href="login.php">Admin Login</a><p class="addr"><?= e($s['address']) ?></p></div>
  </div>
  <div class="foot-bot"><span>© <?= date('Y') ?> <?= e($s['name']) ?>. All rights reserved.</span><span<?= $ed('tagline') ?>><?= e($s['tagline']) ?></span></div>
</div></footer>

<dialog id="inquiry"><form method="post"><?= $hidden ?><input type="hidden" name="form" value="inquiry"><h3>Free Site Assessment</h3>
<label>Package<select name="package" id="pkgSelect"><option value="">Not sure yet</option><?php foreach ($packages as $p): ?><option value="<?= $p['package_id'] ?>"><?= e($p['package_name']) ?> (<?= peso($p['base_price']) ?>)</option><?php endforeach ?></select></label>
<label>Name<input name="name" required minlength="2" maxlength="150" autocomplete="name" pattern="[^0-9&lt;&gt;]+" title="Letters only, at least 2 characters"></label><label>Contact number<input name="phone" type="tel" required minlength="7" maxlength="25" inputmode="tel" pattern="[0-9+\-\(\) .]{7,25}" title="Digits, spaces, + - ( ) only, at least 7 digits"></label>
<label>Monthly electricity bill (₱)<input name="bill" type="number" min="0" max="9999999" step="any" required inputmode="decimal"></label>
<label>Property type<select name="type"><option>Residential</option><option>Commercial</option><option>Farm/Industrial</option></select></label>
<label>Street / Barangay<input name="street" required minlength="3" maxlength="255"></label><label>Town or city<input name="town" required minlength="2" maxlength="100"></label>
<label>Province<select name="province"><option>Iloilo</option><option>Capiz</option><option>Aklan</option><option>Antique</option><option>Guimaras</option><option>Other</option></select></label>
<label>Message<textarea name="notes" rows="3" maxlength="1000"></textarea></label>
<button class="sun">Send inquiry</button> <button type="button" data-close>Cancel</button></form></dialog>

<dialog id="review"><form method="post" enctype="multipart/form-data"><?= $hidden ?><input type="hidden" name="form" value="review"><h3>Write a review</h3>
<label>Name<input name="name" required minlength="2" maxlength="100"></label><label>Town or area<input name="place" maxlength="100"></label>
<label>Rating<select name="rating" required><option value="">Choose stars</option><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select></label>
<label>Review<textarea name="review" rows="4" required minlength="10" maxlength="600"></textarea></label><label>Photo (optional)<input name="photo" type="file" accept="image/jpeg,image/png,image/webp"></label>
<button class="sun">Send review</button> <button type="button" data-close>Cancel</button></form></dialog>
<script>
burger.onclick = () => { const o = document.body.classList.toggle('menu-open'); burger.setAttribute('aria-expanded', o); };
document.querySelectorAll('#menu a').forEach(a => a.onclick = () => { document.body.classList.remove('menu-open'); burger.setAttribute('aria-expanded', false); });
document.querySelectorAll('.faq details').forEach(d => d.addEventListener('toggle', () => { if (d.open) document.querySelectorAll('.faq details').forEach(o => { if (o !== d) o.open = false; }); }));
document.querySelectorAll('[data-pkg]').forEach(b => b.onclick = () => { pkgSelect.value = b.dataset.pkg; inquiry.showModal(); });
if (window.reviewBtn) reviewBtn.onclick = () => review.showModal();
/* package guide: bill filter, and ?package=3 / ?package=Package+08 opens the inquiry with that package selected */
const pkCards = [...document.querySelectorAll('.pk-card')];
if (pkCards.length) {
  const RANGES = { all: [0, Infinity], lt10: [0, 9999.99], '10to20': [10000, 19999.99], gt20: [20000.01, Infinity] };
  const applyFilter = k => {
    const [lo, hi] = RANGES[k] || RANGES.all; let n = 0;
    pkCards.forEach(c => { const show = +c.dataset.max >= lo && +c.dataset.min <= hi; c.hidden = !show; if (show) n++; });
    pkEmpty.hidden = n > 0; pkCount.textContent = n + (n === 1 ? ' package' : ' packages');
    document.querySelectorAll('.pk-filter button').forEach(b => { const on = b.dataset.f === k; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
  };
  document.querySelectorAll('.pk-filter button').forEach(b => b.onclick = () => applyFilter(b.dataset.f));
  applyFilter('all');
  const want = (new URLSearchParams(location.search).get('package') || '').trim().toLowerCase();
  const hit = want && pkCards.find(c => c.dataset.id === want || c.dataset.name.split(' ').slice(0, 2).join(' ') === want || c.dataset.name.includes(want));
  if (hit && !location.search.includes('edit=1')) { pkgSelect.value = hit.dataset.id; hit.scrollIntoView({ block: 'center' }); hit.classList.add('pulse'); inquiry.showModal(); }
}
document.querySelectorAll('[data-close]').forEach(b => b.onclick = () => b.closest('dialog').close());

<?php if (!$EDIT): ?>
/* header: clear over the dark hero at the top of the page, white once you scroll */
(function () {
  const h = document.getElementById('top'), first = document.querySelector('[data-sec]:not(.is-hidden)');
  if (!first || !first.querySelector(':scope > .hero') || document.querySelector('.flash')) return;
  document.body.classList.add('has-hero');
  const size = () => document.body.style.setProperty('--hdr', h.offsetHeight + 'px');
  const paint = () => h.classList.toggle('over', window.scrollY < 10);
  size(); paint();
  addEventListener('scroll', paint, { passive: true });
  addEventListener('resize', size); addEventListener('load', size);
})();
<?php endif ?>

(function(){var v=document.querySelector('.hero-media video');if(v&&window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches){v.removeAttribute('autoplay');v.pause();}})();
</script>
<?php if ($EDIT) require __DIR__ . '/site_edit.php'; ?>
</body>
</html>
