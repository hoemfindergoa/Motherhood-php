<?php
if (!defined('APP_ROOT')) {
    require __DIR__ . '/includes/bootstrap.php';
}

http_response_code(404);
page_header(['title' => 'Page not found']);
page_hero('Oops! This page went out to play.', [], 'We could not find what you were looking for — but there is lots more to explore.', 'Error 404');
?>
<section class="section" style="padding-top:20px">
  <div class="container center">
    <img src="<?= e(setting_img('error_image', 'img/kid-boy-arms.webp')) ?>" alt="" style="width:320px;margin:0 auto 20px" data-reveal="zoom">
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap" data-reveal>
      <a class="btn btn-brand" href="<?= url() ?>"><?= icon('home', 18) ?> Back to Home</a>
      <a class="btn btn-outline" href="<?= url('centers') ?>"><?= icon('map-pin', 18) ?> Find a Centre</a>
    </div>
  </div>
</section>
<?php page_footer(); ?>
