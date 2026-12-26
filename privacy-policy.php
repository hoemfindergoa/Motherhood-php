<?php
require __DIR__ . '/includes/bootstrap.php';
page_header(['title' => 'Privacy Policy', 'nav' => 'privacy']);
page_hero('Privacy Policy', ['Privacy Policy' => ''], 'How we look after your family\'s information.');
?>
<section class="section" style="padding-top:30px">
  <div class="container" style="max-width:860px">
    <div class="panel prose" data-reveal><?= setting('privacy_content') ?></div>
  </div>
</section>
<?php page_footer(); ?>
