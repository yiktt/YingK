<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$chrome = yingThemeChrome($this->options);
$hasCustomBg = $chrome['hasCustomBg'];
$bgCss = $chrome['bgCss'];
$fontSource = $chrome['fontSource'];
$hasWebFont = $chrome['hasWebFont'];
$fontSrc = $chrome['fontSrc'];
$readingFont = $chrome['readingFont'];
$cardAlpha = $chrome['cardAlpha'];
$logoRaw = trim((string)$this->options->logoUrl);
if (!yingUrlIsSafe($logoRaw)) {
    $logoRaw = $this->options->themeUrl . '/avatar.png';
}
$logoUrl = htmlspecialchars($logoRaw, ENT_QUOTES);
$faviconRaw = trim((string)$this->options->faviconUrl);
if (!yingUrlIsSafe($faviconRaw)) {
    $faviconRaw = $logoRaw;
}
$faviconUrl = htmlspecialchars($faviconRaw, ENT_QUOTES);
$siteTitle = (string)$this->options->title;

// 联系方式：优先 JSON，空时回退旧字段
$contacts = [];
$contactTypes = yingContactTypes();
$contactsRaw = trim((string)$this->options->contactsJson);
$contactsList = null;
if ($contactsRaw !== '') {
    $decoded = json_decode($contactsRaw, true);
    if (is_array($decoded)) {
        $contactsList = $decoded;
    }
}
if ($contactsList === null) {
    $legacyMap = [
        'githubUrl' => 'github', 'mailAddr' => 'mail', 'weiboUrl' => 'weibo',
        'twitterUrl' => 'twitter', 'bilibiliUrl' => 'bilibili', 'zhihuUrl' => 'zhihu',
        'telegramUrl' => 'telegram',
    ];
    $contactsList = [];
    foreach ($legacyMap as $lfield => $ltype) {
        $lval = trim((string)$this->options->{$lfield});
        if ($lval !== '') {
            $contactsList[] = ['type' => $ltype, 'url' => $lval];
        }
    }
}
foreach ($contactsList as $c) {
    $ctype = isset($c['type']) && is_string($c['type']) && isset($contactTypes[$c['type']])
        ? $c['type'] : 'link';
    $curl = isset($c['url']) && is_string($c['url']) ? trim($c['url']) : '';
    if ($curl === '') {
        continue;
    }
    // 安全程：拒绝 javascript:/data: 等危险协议
    if ($ctype !== 'mail' && preg_match('/^(javascript|data|vbscript):/i', $curl)) {
        continue;
    }
    if ($ctype === 'mail') {
        $url = 'mailto:' . $curl;
    } elseif ($ctype === 'telegram') {
        $url = preg_match('/^https?:/i', $curl) ? $curl : 'https://t.me/' . ltrim($curl, '@');
    } else {
        $url = preg_match('/^(https?:|mailto:)/i', $curl) ? $curl : 'https://' . ltrim($curl, '/');
    }
    $cicon = $ctype === 'link' && isset($c['icon']) && is_string($c['icon']) ? trim($c['icon']) : '';
    $contacts[] = [
        'label' => $contactTypes[$ctype][0],
        'icon' => $contactTypes[$ctype][1],
        'iconUrl' => $cicon !== '' && yingUrlIsSafe($cicon) ? $cicon : '',
        'url' => $url,
    ];
}

// 一言 API 模式参数
$yiyanCats = implode(',', (array)$this->options->yiyanCats);

// 一言位置：可移到联系方式图标下方；没有联系方式时仍显示在头像下方
$yiyanAside = $this->options->yiyanPosition === 'contacts' && !empty($contacts);
$yiyanHtml = '';
if ($this->options->yiyanSource === 'api') {
    $yiyanHtml = '<h2><span id="yiyan-text" class="is-loading" data-cats="'
        . htmlspecialchars($yiyanCats, ENT_QUOTES)
        . '" data-from="' . ($this->options->yiyanShowFrom === 'on' ? '1' : '0')
        . '" data-fallback="' . htmlspecialchars((string)$this->options->yiyan, ENT_QUOTES)
        . '">…</span></h2>';
} else {
    $yiyanHtml = '<h2><span>' . htmlspecialchars((string)$this->options->yiyan, ENT_QUOTES) . '</span></h2>';
}
// 单篇标题在核心已转义，先解码一次供 title 与 feed 标题统一转义，避免 & < > 变成实体字面量
$titleArchiveRaw = $this->getArchiveTitle();
$titleArchiveText = !empty($titleArchiveRaw)
    ? ($this->is('single')
        ? htmlspecialchars_decode((string)$titleArchiveRaw, ENT_QUOTES | ENT_HTML5)
        : (string)$titleArchiveRaw)
    : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="<?php $this->options->charset(); ?>">
    <meta name="renderer" content="webkit">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?php echo $faviconUrl; ?>">
    <?php if ($chrome['fontPreload'] !== null): ?>
    <link rel="preload" href="<?php echo htmlspecialchars($chrome['fontPreload']['url'], ENT_QUOTES, 'UTF-8'); ?>" as="font"<?php if ($chrome['fontPreload']['type'] !== null): ?> type="<?php echo htmlspecialchars($chrome['fontPreload']['type'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> crossorigin>
    <?php endif; ?>
    <title><?php
        $titlePrefix = '';
        if ($titleArchiveText !== '') {
            $titleDefines = [
                'category' => _t('分类 %s 下的文章'),
                'search'   => _t('包含关键字 %s 的文章'),
                'tag'      => _t('标签 %s 下的文章'),
                'author'   => _t('%s 发布的文章'),
                'date'     => _t('归档：%s')
            ];
            $titleDefine = isset($titleDefines[$this->getArchiveType()]) ? $titleDefines[$this->getArchiveType()] : '%s';
            $titlePrefix = sprintf($titleDefine, $titleArchiveText) . ' - ';
        }
        echo htmlspecialchars($titlePrefix . $siteTitle, ENT_QUOTES, 'UTF-8');
    ?></title>

    <script>
    (function () {
        document.documentElement.classList.add('js');
        var saved = null;
        try {
            saved = localStorage.getItem('ying-theme');
        } catch (e) {}
        var theme = saved || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', theme);
    })();
    </script>

    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/normalize.min.css'); ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/main.css'); ?>?v=<?php echo (int)filemtime(__DIR__ . '/css/main.css'); ?>">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/remixicon.min.css'); ?>?v=<?php echo (int)filemtime(__DIR__ . '/css/remixicon.min.css'); ?>">
    <?php if ($fontSource === 'cdn'): ?>
    <link rel="stylesheet" href="<?php $this->options->themeUrl('css/zql-fonts.css'); ?>?v=<?php echo (int)filemtime(__DIR__ . '/css/zql-fonts.css'); ?>">
    <?php endif; ?>
    <style>
    <?php if ($hasWebFont && $fontSource !== 'cdn'): ?>
    @font-face {
        font-family: 'YingK Sans';
        src: <?php echo $fontSrc; ?>;
        font-weight: normal;
        font-style: normal;
        font-display: swap;
    }
    <?php endif; ?>
    :root { --reading-font: <?php echo $readingFont; ?>; --page-bg: url('<?php echo $bgCss; ?>'); --card-alpha: <?php echo $cardAlpha; ?>; }
    </style>
    <?php
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    // 设有口令的文章/页面（含已解锁）内容依赖 Cookie，禁止共享缓存；普通内容保持可缓存。
    if ((string)$this->password !== '' || $this->hidden) {
        yingPrivateCacheHeaders();
    }
    $headerRule = 'generator=&wlw=&rss2=&rss1=&atom=';
    $isCustomContentPage = in_array((string)$this->template, ['about.php', 'articles.php', 'links.php'], true);
    if ($this->hidden || $isCustomContentPage || $this->is('page', 'start-page')) {
        // 锁定内容和正文不参与渲染的自定义页面不输出摘要/社交卡片，避免旧正文泄露。
        $headerRule .= '&keywords=&description=&social=';
    }
    $this->header($headerRule);
    ?>
    <?php
    $feedTitle = ($titleArchiveText !== '' ? $titleArchiveText . ' » ' : '') . $siteTitle;
    ?>
    <link rel="alternate" type="application/rss+xml" title="<?php echo htmlspecialchars($feedTitle . ' » RSS 2.0', ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars($this->getArchiveFeedUrl(), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" type="application/rdf+xml" title="<?php echo htmlspecialchars($feedTitle . ' » RSS 1.0', ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars($this->getArchiveFeedRssUrl(), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" type="application/atom+xml" title="<?php echo htmlspecialchars($feedTitle . ' » ATOM 1.0', ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars($this->getArchiveFeedAtomUrl(), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body<?php $bodyClasses = [];
    if ($this->is('post')) {
        $bodyClasses[] = 'is-post';
    }
    if ($hasCustomBg) {
        $bodyClasses[] = 'has-custom-bg';
    }
    if ($bodyClasses): ?> class="<?php echo implode(' ', $bodyClasses); ?>"<?php endif; ?>>
    <a class="skip-link" href="#main-content"><?php _e('跳到主要内容'); ?></a>
    <div class="main">
        <div class="container">
            <div class="header<?php if ($yiyanAside): ?> header-yiyan-aside<?php endif; ?>">
                <div class="header-top">
                <img class="site-avatar" src="<?php echo $logoUrl; ?>" width="72" height="72" alt="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>" decoding="async"/>
                <?php if ($yiyanAside): ?>
                <div class="header-aside">
                <?php endif; ?>
                <?php if ($contacts): ?>
                    <nav class="nav contacts" aria-label="联系方式">
                        <ul class="flat">
                            <?php foreach ($contacts as $contact): ?>
                            <li><a href="<?php echo htmlspecialchars($contact['url'], ENT_QUOTES); ?>"<?php if (stripos($contact['url'], 'http') === 0): ?> target="_blank" rel="noopener"<?php endif; ?> title="<?php echo htmlspecialchars($contact['label'], ENT_QUOTES); ?>" aria-label="<?php echo htmlspecialchars($contact['label'], ENT_QUOTES); ?>"><?php if (!empty($contact['iconUrl'])): ?><img class="contact-icon" src="<?php echo htmlspecialchars($contact['iconUrl'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="19" height="19" referrerpolicy="no-referrer"><?php else: ?><i class="<?php echo $contact['icon']; ?>"></i><?php endif; ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
                <button type="button" id="menu-hamburger" class="menu-hamburger<?php if (!$contacts): ?> menu-hamburger-solo<?php endif; ?>" aria-label="<?php _e('打开菜单'); ?>" aria-expanded="false" aria-controls="top-menu"><i class="ri-menu-line"></i></button>
                <?php if ($yiyanAside): ?>
                    <div class="site-description site-description-aside"><?php echo $yiyanHtml; ?></div>
                </div>
                <?php endif; ?>
                </div>
                <?php if (!$yiyanAside): ?>
                <div class="site-description"><?php echo $yiyanHtml; ?></div>
                <?php endif; ?>
                <?php $this->need('nav.php'); ?>
            </div>
            <main id="main-content" tabindex="-1">
