<?php
/**
 * 简约而不简单
 *
 * @package YingK
 * @author yiktt
 * @link https://github.com/yiktt/YingK
 * @version 261230.01
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<article>
    <div class="recent-posts section">
        <h1 class="section-header"><?php if ($this->is('archive')): ?><?php
        $sectionArchive = $this->getArchiveTitle();
        if (!empty($sectionArchive)) {
            $sectionDefines = [
                'category' => _t('分类：%s'),
                'search'   => _t('搜索：%s'),
                'tag'      => _t('标签：%s'),
                'author'   => _t('作者：%s'),
                'date'     => _t('归档：%s')
            ];
            $sectionDefine = isset($sectionDefines[$this->getArchiveType()]) ? $sectionDefines[$this->getArchiveType()] : '%s';
            echo htmlspecialchars(sprintf($sectionDefine, $sectionArchive), ENT_QUOTES, 'UTF-8');
        }
        ?><?php else: ?><?php _e('随笔'); ?><?php endif; ?><i class="ri-quill-pen-line" aria-hidden="true"></i></h1>
        <?php
        $markMode = (string)$this->options->newPostMark;
        if (!in_array($markMode, ['none', 'stamp', 'relative', 'both'], true)) {
            $markMode = 'none';
        }
        // 置顶只在首页第 1 页生效：第 2 页及以后既不渲染置顶区，
        // 也不应把置顶文章从普通列表里跳过（否则末页会变空/半空）。
        $isStickyHome = ($this->is('index') || $this->is('front')) && (int)$this->currentPage === 1;
        $stickyPosts = $isStickyHome ? yingStickyPosts() : [];
        $stickyIds = [];
        foreach ($stickyPosts as $stickyPost) {
            $stickyIds[(int)$stickyPost['cid']] = true;
        }
        $showSticky = $isStickyHome && !empty($stickyPosts);
        $hasPosts = $showSticky;
        $tzOffset = (int)$this->options->timezone - (int)$this->options->serverTimezone;
        ?>
        <?php if ($showSticky): ?>
            <div class="sticky-posts" role="group" aria-label="<?php _e('置顶文章'); ?>">
                <?php foreach ($stickyPosts as $stickyIndex => $stickyPost): ?>
                    <div class="posts">
                        <div class="post">
                            <div class="time">
                                <?php echo htmlspecialchars($stickyPost['date'], ENT_QUOTES, 'UTF-8'); ?>
                                <?php if ($stickyIndex === 0): ?><span class="sticky-mark" title="<?php _e('置顶'); ?>"><?php _e('置顶'); ?></span><?php endif; ?>
                            </div>
                            <h2 class="post-title-link"><a href="<?php echo htmlspecialchars($stickyPost['permalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($stickyPost['title'], ENT_QUOTES, 'UTF-8'); ?></a></h2>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php while ($currentPost = $this->next()): ?>
            <?php
            if (isset($stickyIds[(int)$this->cid])) {
                continue;
            }
            $hasPosts = true;
            $days = yingNewPostDays((int)$this->created);
            $isNew = $days >= 0 && $days < YING_NEW_POST_DAYS;
            $showStamp = $isNew && ($markMode === 'stamp' || $markMode === 'both');
            $showRelative = $isNew && ($markMode === 'relative' || $markMode === 'both');
            $absDate = htmlspecialchars(date('Y年m月d日', (int)$this->created + $tzOffset), ENT_QUOTES);
            if ($days === 0) {
                $relDate = _t('今天');
            } elseif ($days === 1) {
                $relDate = _t('昨天');
            } else {
                $relDate = sprintf(_t('%d 天前'), $days);
            }
            $postTitle = (string)$this->title;
            if ($this->hidden) {
                // 列表统一显示真实标题并标注「密」，避免分页后标题变成占位文案
                $postTitle = (string)($currentPost['title'] ?? $postTitle);
            }
            ?>
            <div class="posts">
                <div class="post">
                    <div class="time">
                        <?php if ($showRelative): ?><span class="time-new" title="<?php echo $absDate; ?>"><span class="time-dot" aria-hidden="true"></span><?php echo htmlspecialchars($relDate, ENT_QUOTES); ?></span><?php else: ?><?php $this->date('Y年m月d日'); ?><?php endif; ?>
                        <?php if ($showStamp): ?><span class="new-mark" title="<?php _e('3 天内发布'); ?>"><?php _e('新'); ?></span><?php endif; ?>
                    </div>
                    <h2 class="post-title-link"><a href="<?php $this->permalink(); ?>"><?php echo htmlspecialchars($postTitle, ENT_QUOTES, 'UTF-8'); ?></a><?php if ($this->hidden): ?><span class="post-lock-badge" title="<?php _e('需密码访问'); ?>" aria-label="<?php _e('需密码访问'); ?>"><?php _e('密'); ?></span><?php endif; ?></h2>
                </div>
            </div>
        <?php endwhile; ?>
        <?php if (!$hasPosts): ?>
            <p class="list-empty"><?php _e('暂无文章。'); ?></p>
        <?php endif; ?>
    </div>
    <?php $totalPages = max(1, (int)$this->getTotalPage()); ?>
</article>
<?php if ($this->currentPage > 1 || $this->currentPage < $totalPages): ?>
<ul class="pagination">
    <?php if ($this->currentPage > 1): ?><li class="page-item page-previous"><?php $this->pageLink('上一页', 'prev'); ?></li><?php endif; ?>
    <?php if ($this->currentPage < $totalPages): ?><li class="page-item page-next"><?php $this->pageLink('下一页', 'next'); ?></li><?php endif; ?>
</ul>
<?php endif; ?>
<?php $this->need('footer.php'); ?>
