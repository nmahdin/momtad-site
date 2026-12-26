<?php
declare(strict_types=1);

$config = require __DIR__ . '/data/content.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function isValidUrl(?string $url): bool
{
    $trimmed = trim((string)$url);
    if ($trimmed === '') {
        return false;
    }
    if (strpos($trimmed, 'mailto:') === 0) {
        return true;
    }
    return filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
}

date_default_timezone_set('Asia/Tehran');
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran'));

// Active hero prompt
$site = $config['site'];
$activePrompt = $config['prompts']['default'];
$seasonal = $config['prompts']['seasonal'] ?? [];
if (!empty($seasonal['enabled']) && !empty($seasonal['text'])) {
    try {
        $start = new DateTimeImmutable($seasonal['start']);
        $end = new DateTimeImmutable($seasonal['end']);
        if ($now >= $start && $now <= $end) {
            $activePrompt = $seasonal['text'];
        }
    } catch (Throwable $ex) {
        // Keep default prompt on invalid date format
    }
}

// Featured event
$events = array_filter($config['events'] ?? [], static fn(array $ev): bool => !empty($ev['visible']));
usort($events, static fn(array $a, array $b): int => ($a['order'] ?? 99) <=> ($b['order'] ?? 99));
$featuredEvent = null;
foreach ($events as $ev) {
    if (!empty($ev['featured'])) {
        $featuredEvent = $ev;
        break;
    }
}
if ($featuredEvent === null && count($events) > 0) {
    $featuredEvent = $events[0];
}

// Podcast episodes (newest 3 valid)
$podcast = $config['podcast'] ?? [];
$validEpisodes = [];
if (!empty($podcast['enabled'])) {
    foreach ($podcast['episodes'] ?? [] as $ep) {
        if (!empty($ep['title']) && isValidUrl($ep['url'] ?? '')) {
            $validEpisodes[] = $ep;
        }
    }
    usort($validEpisodes, static function (array $a, array $b): int {
        return strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? ''));
    });
    $validEpisodes = array_slice($validEpisodes, 0, 3);
}
$hasPodcastArchive = isValidUrl($podcast['archive_url'] ?? '');
$hasPodcastChannel = isValidUrl($podcast['channel_url'] ?? '');
$showPodcastSection = !empty($podcast['enabled']) && (count($validEpisodes) > 0 || $hasPodcastChannel || $hasPodcastArchive);

// Contact links (only valid URLs)
$contact = $config['contact'] ?? [];
$contactLinks = array_filter(
    $contact['links'] ?? [],
    static fn(array $link): bool => isValidUrl($link['url'] ?? '')
);
usort($contactLinks, static fn(array $a, array $b): int => ($a['order'] ?? 99) <=> ($b['order'] ?? 99));
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($site['title']) ?></title>
    <meta name="description" content="<?= e($site['description']) ?>">
    <?php if (isValidUrl($site['url'] ?? '')): ?>
    <link rel="canonical" href="<?= e($site['url']) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:title" content="<?= e($site['title']) ?>">
    <meta property="og:description" content="<?= e($site['description']) ?>">
    <?php if (!empty($site['og_image'])): ?>
    <meta property="og:image" content="<?= e($site['og_image']) ?>">
    <?php endif; ?>
    <link rel="icon" type="image/svg+xml" href="<?= e($site['favicon']) ?>?v=<?= @filemtime(__DIR__ . '/' . $site['favicon']) ?: '1' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;700&display=swap">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: '1' ?>">
</head>
<body>
    <a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <a href="#home" class="header-brand" id="header-brand" tabindex="-1" aria-hidden="true" aria-label="بازگشت به خانه">
                <img src="<?= e($site['logo_dark']) ?>" alt="<?= e($site['name']) ?>" width="114" height="40">
            </a>

            <nav class="desktop-nav" aria-label="ناوبری اصلی">
                <a class="nav-link" data-nav-link href="#about">دربارهٔ ممتد</a>
                <a class="nav-link" data-nav-link href="#events">رویدادها</a>
                <?php if ($showPodcastSection): ?>
                <a class="nav-link" data-nav-link href="#podcast">پادکست روایت</a>
                <?php endif; ?>
                <a class="nav-link" data-nav-link href="#contact">همراه ما</a>
            </nav>

            <div class="mobile-controls">
                <a class="mobile-events-link" data-nav-link href="#events">رویدادها</a>
                <button
                    type="button"
                    class="menu-toggle"
                    id="menu-toggle"
                    aria-expanded="false"
                    aria-controls="mobile-drawer"
                >فهرست</button>
            </div>
        </div>

        <nav class="mobile-drawer" id="mobile-drawer" aria-label="فهرست موبایل">
            <ul class="mobile-drawer-list">
                <li><a data-nav-link href="#home">خانه</a></li>
                <li><a data-nav-link href="#about">دربارهٔ ممتد</a></li>
                <li><a data-nav-link href="#events">رویدادها</a></li>
                <?php if ($showPodcastSection): ?>
                <li><a data-nav-link href="#podcast">پادکست روایت</a></li>
                <?php endif; ?>
                <li><a data-nav-link href="#contact">همراه ما</a></li>
            </ul>
        </nav>
    </header>

    <main id="main-content" class="page-main">
        <!-- ۱. خانه -->
        <section id="home" class="hero" aria-labelledby="hero-tagline">
            <div class="container hero-inner">
                <h1 class="sr-only"><?= e($site['name']) ?> — <?= e($site['tagline']) ?></h1>
                <img
                    id="hero-logo"
                    class="hero-logo"
                    src="<?= e($site['logo_dark']) ?>"
                    alt="<?= e($site['name']) ?>"
                    width="340"
                    height="119"
                >
                <p id="hero-tagline" class="hero-tagline"><?= e($site['tagline']) ?></p>
                <p class="hero-prompt"><?= e($activePrompt) ?></p>
            </div>

            <a class="hero-scroll" href="#about" aria-label="بیشتر دربارهٔ ممتد">
                <span class="hero-scroll-line" aria-hidden="true"></span>
                <svg class="hero-scroll-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M3.5 6L8 10.5L12.5 6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
        </section>

        <!-- ۲. دربارهٔ ممتد -->
        <section id="about" class="about" aria-labelledby="about-heading">
            <div class="container about-grid">
                <div class="about-copy">
                    <?php if (!empty($config['about']['eyebrow'])): ?>
                    <p class="about-eyebrow"><?= e($config['about']['eyebrow']) ?></p>
                    <?php endif; ?>
                    <h2 id="about-heading" class="section-heading"><?= e($config['about']['title']) ?></h2>
                    <?php foreach ($config['about']['paragraphs'] as $paragraph): ?>
                    <p><?= e($paragraph) ?></p>
                    <?php endforeach; ?>
                </div>

                <div class="about-art" aria-hidden="true">
                    <svg viewBox="0 0 320 280" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <radialGradient id="mistWash" cx="52%" cy="50%" r="48%">
                                <stop offset="0%" stop-color="#C2A36B" stop-opacity="0.22"/>
                                <stop offset="70%" stop-color="#123F3D" stop-opacity="0.06"/>
                                <stop offset="100%" stop-color="#E2EBE6" stop-opacity="0"/>
                            </radialGradient>
                        </defs>
                        <circle cx="160" cy="140" r="126" fill="url(#mistWash)"/>
                        <path d="M64 196C64 128 118 74 186 74" stroke="#123F3D" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M112 220C178 220 232 166 232 100" stroke="#C2A36B" stroke-width="1.6" stroke-linecap="round"/>
                        <rect x="202" y="64" width="22" height="22" rx="5" fill="#123F3D"/>
                        <rect x="172" y="64" width="22" height="22" rx="5" fill="#C2A36B" fill-opacity="0.7"/>
                    </svg>
                </div>
            </div>
        </section>

        <div class="mobile-segment-divider" aria-hidden="true"></div>

        <!-- ۳. رویدادها -->
        <?php if ($featuredEvent !== null): ?>
        <?php
            $evStatus = (string)($featuredEvent['status'] ?? 'teaser');
            $evCtaUrl = (string)($featuredEvent['cta_url'] ?? '');
            $evReportUrl = (string)($featuredEvent['report_url'] ?? '');
            $hasStarted = false;
            if (!empty($featuredEvent['start_at'])) {
                try {
                    $evStart = new DateTimeImmutable($featuredEvent['start_at']);
                    $hasStarted = $now >= $evStart;
                } catch (Throwable $ex) {
                    $hasStarted = false;
                }
            }
            $hideOpenCta = ($evStatus === 'open' && $hasStarted);
        ?>
        <section id="events" class="events" aria-labelledby="events-heading">
            <div class="container">
                <h2 id="events-heading" class="section-heading"><?= e($config['events_section']['title']) ?></h2>
                <?php if (!empty($config['events_section']['subtitle'])): ?>
                <p class="section-subtitle"><?= e($config['events_section']['subtitle']) ?></p>
                <?php endif; ?>

                <article class="event-card">
                    <div class="event-info">
                        <div class="event-name-row">
                            <h3 class="event-name"><?= e($featuredEvent['name']) ?></h3>
                            <?php if ($evStatus === 'full'): ?>
                                <span class="status-badge is-muted">تکمیل ظرفیت</span>
                            <?php elseif ($evStatus === 'ended'): ?>
                                <span class="status-badge is-muted">برگزار شد</span>
                            <?php elseif ($evStatus === 'cancelled'): ?>
                                <span class="status-badge is-muted">لغو شد</span>
                            <?php elseif ($evStatus === 'teaser'): ?>
                                <span class="status-badge">معرفی اولیه</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($featuredEvent['hook'])): ?>
                        <p class="event-hook"><?= e($featuredEvent['hook']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($featuredEvent['description'])): ?>
                        <p class="event-desc"><?= e($featuredEvent['description']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($featuredEvent['date_label']) || !empty($featuredEvent['time_label'])): ?>
                        <p class="event-datetime">
                            <?= e($featuredEvent['date_label']) ?>
                            <?php if (!empty($featuredEvent['date_label']) && !empty($featuredEvent['time_label'])): ?>
                                &nbsp;|&nbsp;
                            <?php endif; ?>
                            <?= e($featuredEvent['time_label']) ?>
                        </p>
                        <?php endif; ?>

                        <?php if (!empty($featuredEvent['notice'])): ?>
                        <p class="event-notice"><?= e($featuredEvent['notice']) ?></p>
                        <?php endif; ?>

                        <?php if ($evStatus === 'open' && !$hideOpenCta && isValidUrl($evCtaUrl)): ?>
                            <a class="btn-primary" href="<?= e($evCtaUrl) ?>"><?= e($featuredEvent['cta_label']) ?></a>
                            <?php if (!empty($featuredEvent['status_note'])): ?>
                            <p class="event-note"><?= e($featuredEvent['status_note']) ?></p>
                            <?php endif; ?>
                        <?php elseif ($evStatus === 'open' && $hideOpenCta): ?>
                            <p class="event-notice">زمان برگزاری این رویداد فرا رسیده است. وضعیت ثبت‌نام به‌زودی به‌روزرسانی می‌شود.</p>
                        <?php elseif ($evStatus === 'teaser'): ?>
                            <?php if (isValidUrl($evCtaUrl)): ?>
                                <a class="btn-primary" href="<?= e($evCtaUrl) ?>">آشنایی با <?= e($featuredEvent['name']) ?></a>
                            <?php else: ?>
                                <p class="event-notice">زمان ثبت‌نام به‌زودی اعلام می‌شود.</p>
                            <?php endif; ?>
                        <?php elseif ($evStatus === 'full'): ?>
                            <p class="event-note">ظرفیت این دوره تکمیل شده است.</p>
                            <?php if (isValidUrl($evCtaUrl)): ?>
                                <a class="text-link" href="<?= e($evCtaUrl) ?>">مشاهدهٔ جزئیات در سایت رویداد</a>
                            <?php endif; ?>
                        <?php elseif ($evStatus === 'ended' && isValidUrl($evReportUrl)): ?>
                            <a class="btn-primary" href="<?= e($evReportUrl) ?>"><?= e($featuredEvent['report_label'] ?? 'دیدن گزارش') ?></a>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($featuredEvent['image'])): ?>
                    <div class="event-media">
                        <img
                            class="event-artwork"
                            src="<?= e($featuredEvent['image']) ?>"
                            alt="<?= e($featuredEvent['image_alt'] ?? $featuredEvent['name']) ?>"
                            loading="lazy"
                            width="600"
                            height="600"
                        >
                        <?php if (!empty($featuredEvent['logo'])): ?>
                        <img
                            class="event-logo-overlay"
                            src="<?= e($featuredEvent['logo']) ?>"
                            alt=""
                            aria-hidden="true"
                            loading="lazy"
                            width="132"
                            height="58"
                        >
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </article>
            </div>
        </section>
        <?php endif; ?>

        <!-- ۴. پادکست روایت -->
        <?php if ($showPodcastSection): ?>
        <div class="mobile-segment-divider" aria-hidden="true"></div>
        <section id="podcast" class="podcast" aria-labelledby="podcast-heading">
            <div class="container">
                <h2 id="podcast-heading" class="section-heading"><?= e($podcast['title']) ?></h2>
                <p class="podcast-intro"><?= e($podcast['intro']) ?></p>

                <?php if (count($validEpisodes) > 0): ?>
                <div class="episodes-grid">
                    <?php foreach ($validEpisodes as $ep): ?>
                    <article class="episode-card">
                        <?php if (!empty($ep['cover'])): ?>
                        <div class="episode-cover-wrap">
                            <img
                                src="<?= e($ep['cover']) ?>"
                                alt="کاور قسمت <?= e($ep['number'] ?? '') ?>: <?= e($ep['title']) ?>"
                                loading="lazy"
                                width="320"
                                height="320"
                            >
                        </div>
                        <?php endif; ?>
                        <div class="episode-body">
                            <p class="episode-meta">
                                <?php if (!empty($ep['number'])): ?>
                                    قسمت <?= e($ep['number']) ?>
                                <?php endif; ?>
                                <?php if (!empty($ep['number']) && !empty($ep['duration'])): ?>
                                    &nbsp;|&nbsp;
                                <?php endif; ?>
                                <?php if (!empty($ep['duration'])): ?>
                                    <?= e($ep['duration']) ?>
                                <?php endif; ?>
                            </p>
                            <h3 class="episode-title"><?= e($ep['title']) ?></h3>
                            <?php if (!empty($ep['summary'])): ?>
                            <p class="episode-summary"><?= e($ep['summary']) ?></p>
                            <?php endif; ?>
                            <a
                                class="episode-link"
                                href="<?= e($ep['url']) ?>"
                                aria-label="شنیدن قسمت <?= e($ep['number'] ?? '') ?>: <?= e($ep['title']) ?>"
                            >شنیدن قسمت</a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php elseif ($hasPodcastChannel): ?>
                <p>
                    <a class="btn-primary" href="<?= e($podcast['channel_url']) ?>"><?= e($podcast['channel_label']) ?></a>
                </p>
                <?php endif; ?>

                <?php if ($hasPodcastArchive): ?>
                <div class="podcast-archive">
                    <a class="text-link" href="<?= e($podcast['archive_url']) ?>"><?= e($podcast['archive_label']) ?></a>
                </div>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <!-- ۵. همراه ما -->
    <footer id="contact" class="site-footer" aria-labelledby="contact-heading">
        <div class="container">
            <div class="footer-top">
                <?php if (!empty($contact['eyebrow'])): ?>
                <p class="footer-eyebrow"><?= e($contact['eyebrow']) ?></p>
                <?php endif; ?>
                <h2 id="contact-heading" class="section-heading"><?= e($contact['title']) ?></h2>
                <p class="footer-intro"><?= e($contact['intro']) ?></p>
            </div>

            <?php if (count($contactLinks) > 0): ?>
            <div class="contact-links">
                <?php foreach ($contactLinks as $link): ?>
                <a class="contact-link" href="<?= e($link['url']) ?>">
                    <?php if (($link['type'] ?? '') === 'telegram'): ?>
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                    </svg>
                    <?php elseif (($link['type'] ?? '') === 'bale'): ?>
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2.5 21.5l4.332-.938A9.956 9.956 0 0 0 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm4.6 7.4-5.35 6.4a1 1 0 0 1-1.48.06l-2.65-2.65a1 1 0 1 1 1.41-1.41l1.88 1.88 4.65-5.56a1 1 0 1 1 1.54 1.28z"/>
                    </svg>
                    <?php elseif (($link['type'] ?? '') === 'channel'): ?>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M21 5L3 12l6.5 2.2L17 8.5l-5.2 6.8L16.5 19 21 5z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                    </svg>
                    <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M4 7l8 6 8-6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <?php endif; ?>
                    <span><?= e($link['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="footer-divider" aria-hidden="true">
                <span class="footer-divider-line"></span>
                <span class="footer-divider-dot"></span>
            </div>

            <div class="footer-bottom">
                <div class="footer-brand">
                    <img src="<?= e($site['logo_inverse']) ?>" alt="<?= e($site['name']) ?>" width="102" height="36" loading="lazy">
                    <p class="footer-tagline"><?= e($site['name']) ?>، <?= e($site['tagline']) ?></p>
                </div>

                <a class="back-to-top" href="#home">بازگشت به بالا</a>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js?v=<?= @filemtime(__DIR__ . '/assets/js/main.js') ?: '1' ?>" defer></script>
</body>
</html>
