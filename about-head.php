<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<header class="about-head about-head-dossier">
    <p class="about-eyebrow"><?php _e('ABOUT / 站点档案'); ?></p>
    <h1 class="page-title" itemprop="name headline"><?php echo yingTitleHtml((string)$this->title); ?></h1>
    <?php echo yingAboutStatsCardsHtml('top'); ?>
</header>
