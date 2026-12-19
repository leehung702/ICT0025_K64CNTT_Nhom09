<?php
$paginationParams = $_GET;
unset($paginationParams['page']);
$paginationLink = static function (int $page) use ($paginationUrl, $paginationParams): string {
    $params = $paginationParams;
    $params['page'] = $page;
    return app_url($paginationUrl.'?'.http_build_query($params));
};
?>
<?php if (($pagination['total_pages'] ?? 1) > 1): ?>
  <nav class="pagination" aria-label="Điều hướng trang">
    <?php if ($pagination['page'] > 1): ?>
      <a class="btn sm" href="<?= app_e($paginationLink($pagination['page'] - 1)) ?>">Trang trước</a>
    <?php endif; ?>
    <span>Trang <?= (int)$pagination['page'] ?> / <?= (int)$pagination['total_pages'] ?> · <?= (int)$pagination['total_rows'] ?> kết quả</span>
    <?php if ($pagination['page'] < $pagination['total_pages']): ?>
      <a class="btn sm" href="<?= app_e($paginationLink($pagination['page'] + 1)) ?>">Trang sau</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
