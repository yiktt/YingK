<?php
/**
 * 独立错误页：接管 Typecho 核心异常的默认页面（如密码错误 403、数据库 503 等）。
 *
 * 启用方式：在站点根目录的 config.inc.php 中追加一行（路径按主题目录名调整）：
 *   define('__TYPECHO_EXCEPTION_FILE__', __DIR__ . '/usr/themes/YingK/error.php');
 * 不启用时，核心会显示内置的极简错误页；主题其余功能不受影响。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

// 异常发生时主题 functions.php 可能尚未加载，这里按需自举（仅函数定义，无副作用）
if (!function_exists('yingThemeChrome') && is_file(__DIR__ . '/functions.php')) {
    require_once __DIR__ . '/functions.php';
}

// 数据库不可用时 Options::alloc() 会再次抛异常，导致空响应体；
// 这里降级为不依赖数据库的最小页面，保证错误页始终可读。
$errOptions = null;
$chrome = null;
if (function_exists('yingThemeChrome')) {
    try {
        $errOptions = \Widget\Options::alloc();
        $chrome = yingThemeChrome($errOptions);
    } catch (\Throwable $e) {
        $errOptions = null;
        $chrome = null;
    }
}

$errCode = isset($code) ? (int)$code : 500;
$rawMessage = isset($message) ? trim(strip_tags((string)$message)) : '';
$errMessage = $rawMessage !== '' ? nl2br(htmlspecialchars($rawMessage, ENT_QUOTES, 'UTF-8')) : _t('服务器开小差了，请稍后再试。');
$isLocked = ($errCode === 403);

$errEyebrow = $isLocked ? _t('编年 · 口令不符') : _t('编年 · 出错');
$errHeadline = $isLocked ? _t('这页还锁着') : _t('出了点问题');
$errSeal = $isLocked ? _t('封') : _t('误');

$errSiteTitle = $errOptions ? (string)$errOptions->title : '站点';
$errHomeUrl = $errOptions ? (string)$errOptions->siteUrl : '/';
$errThemeUrl = $errOptions ? rtrim((string)$errOptions->themeUrl, '/') : '';

$errLogoRaw = $errOptions ? trim((string)$errOptions->logoUrl) : '';
if (!function_exists('yingUrlIsSafe') || !yingUrlIsSafe($errLogoRaw)) {
    $errLogoRaw = $errThemeUrl !== '' ? $errThemeUrl . '/avatar.png' : '';
}
$errFaviconRaw = $errOptions ? trim((string)$errOptions->faviconUrl) : '';
if (!function_exists('yingUrlIsSafe') || !yingUrlIsSafe($errFaviconRaw)) {
    $errFaviconRaw = $errLogoRaw;
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-store');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <?php if ($errOptions !== null): ?>
    <meta charset="<?php $errOptions->charset(); ?>">
    <?php else: ?>
    <meta charset="UTF-8">
    <?php endif; ?>
    <meta name="renderer" content="webkit">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <?php if ($errFaviconRaw !== ''): ?>
    <link rel="icon" href="<?php echo htmlspecialchars($errFaviconRaw, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($chrome !== null && $chrome['fontPreload'] !== null): ?>
    <link rel="preload" href="<?php echo htmlspecialchars($chrome['fontPreload']['url'], ENT_QUOTES, 'UTF-8'); ?>" as="font"<?php if ($chrome['fontPreload']['type'] !== null): ?> type="<?php echo htmlspecialchars($chrome['fontPreload']['type'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> crossorigin>
    <?php endif; ?>
    <title><?php echo htmlspecialchars($errCode . ' - ' . $errSiteTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <?php if ($errThemeUrl !== ''): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($errThemeUrl, ENT_QUOTES, 'UTF-8'); ?>/css/normalize.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($errThemeUrl, ENT_QUOTES, 'UTF-8'); ?>/css/main.css?v=<?php echo (int)@filemtime(__DIR__ . '/css/main.css'); ?>">
    <?php endif; ?>
    <?php if ($chrome !== null && $chrome['fontSource'] === 'cdn' && $errThemeUrl !== ''): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($errThemeUrl, ENT_QUOTES, 'UTF-8'); ?>/css/zql-fonts.css?v=<?php echo (int)@filemtime(__DIR__ . '/css/zql-fonts.css'); ?>">
    <?php endif; ?>
    <style>
    <?php if ($chrome !== null && $chrome['hasWebFont'] && $chrome['fontSource'] !== 'cdn'): ?>
    @font-face {
        font-family: 'YingK Sans';
        src: <?php echo $chrome['fontSrc']; ?>;
        font-weight: normal;
        font-style: normal;
        font-display: swap;
    }
    <?php endif; ?>
    <?php if ($chrome !== null): ?>
    :root { --reading-font: <?php echo $chrome['readingFont']; ?>; --page-bg: url('<?php echo $chrome['bgCss']; ?>'); --card-alpha: <?php echo $chrome['cardAlpha']; ?>; }
    <?php else: ?>
    /* 数据库不可用时的最小排版：不依赖主题变量与外部样式 */
    :root { --faint: #8a8f86; --link-muted: #a54836; }
    body { margin: 0; padding: 48px 20px; background: #f6f7f3; color: #1d241f; font: 15px/1.7 -apple-system, "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif; }
    .container { max-width: 600px; margin: 0 auto; }
    .notfound { padding: 28px 24px; background: #fff; border-radius: 10px; box-shadow: 0 10px 40px -30px rgba(0,0,0,.5); }
    .notfound-title { margin: 12px 0 8px; font-size: 1.4rem; }
    .notfound-text { color: #4a504a; }
    .nf-btn { display: inline-block; margin-right: 12px; padding: 8px 14px; border: 1px solid #c9d0c6; border-radius: 6px; background: #fff; color: inherit; text-decoration: none; font: inherit; cursor: pointer; }
    <?php endif; ?>
    .err-brand { display: inline-block; margin: 0 0 4px; font-size: 12px; color: var(--faint); letter-spacing: .08em; }
    .err-brand:hover { color: var(--link-muted); text-decoration: none; }
    </style>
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
</head>
<body>
<div class="main">
    <div class="container">
        <a class="err-brand" href="<?php echo htmlspecialchars($errHomeUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($errSiteTitle, ENT_QUOTES, 'UTF-8'); ?></a>
        <div class="notfound">
            <p class="notfound-eyebrow" aria-hidden="true"><?php echo htmlspecialchars($errEyebrow, ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="notfound-node" aria-hidden="true"></div>
            <div class="notfound-code-wrap">
                <p class="notfound-code" aria-hidden="true"><?php echo $errCode; ?></p>
                <span class="notfound-seal" aria-hidden="true"><?php echo htmlspecialchars($errSeal, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <h1 class="notfound-title"><?php echo htmlspecialchars($errHeadline, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="notfound-text"><?php echo $errMessage; ?></p>
            <div class="notfound-actions">
                <button type="button" class="nf-btn" id="err-back"><?php _e('← 再试一次'); ?></button>
                <span class="nf-sep" aria-hidden="true">·</span>
                <a class="nf-btn nf-btn-ghost" href="<?php echo htmlspecialchars($errHomeUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php _e('返回首页'); ?></a>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var back = document.getElementById('err-back');
    if (!back) { return; }
    back.addEventListener('click', function () {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = <?php echo json_encode($errHomeUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        }
    });
})();
</script>
</body>
</html>
