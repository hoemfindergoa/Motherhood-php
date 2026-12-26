<?php
require __DIR__ . '/_admin.php';
$me = require_admin();
admin_post_guard(admin_url('media.php'));

if (is_post()) {
    csrf_check();
    $op = (string)($_POST['op'] ?? '');
    if ($op === 'upload') {
        $n = 0;
        $errs = [];
        foreach (upload_list($_FILES['files'] ?? null) as $f) {
            try {
                if (handle_upload($f)) {
                    $n++;
                }
            } catch (RuntimeException $ex) {
                $errs[] = $f['name'] . ': ' . $ex->getMessage();
            }
        }
        flash($n ? 'success' : 'error', $n . ' image(s) uploaded.' . ($errs ? ' ' . implode(' ', $errs) : ''));
    } elseif ($op === 'delete') {
        $path = (string)($_POST['path'] ?? '');
        $real = realpath(APP_ROOT . '/' . $path);
        $uploads = realpath(APP_ROOT . '/uploads');
        if ($real && $uploads && str_starts_with($real, $uploads . DIRECTORY_SEPARATOR) && is_file($real) && basename($real) !== '.htaccess') {
            unlink($real);
            flash('success', 'Image deleted. Any page still pointing to it will show the default picture.');
        } else {
            flash('error', 'That file could not be deleted.');
        }
    }
    redirect('admin/media.php');
}

$files = [];
$base = APP_ROOT . '/uploads';
if (is_dir($base)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && preg_match('/\.(jpe?g|png|gif|webp|ico)$/i', $f->getFilename())) {
            $rel = 'uploads/' . ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($base))), '/');
            $files[] = ['path' => $rel, 'size' => $f->getSize(), 'time' => $f->getMTime()];
        }
    }
}
usort($files, fn($a, $b) => $b['time'] <=> $a['time']);

admin_header('Media Library', 'media');
?>
<form class="card dropzone" method="post" enctype="multipart/form-data" data-dropzone>
  <?= csrf_field() ?><input type="hidden" name="op" value="upload">
  <?= icon('upload', 30) ?>
  <div><b>Upload images</b><span class="muted">Drag &amp; drop or choose files. Copy a file's path to use it anywhere an image link is accepted.</span></div>
  <label class="btn btn-brand btn-sm file-btn">Choose images<input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,image/x-icon" data-autosubmit></label>
</form>

<?php if ($files): ?>
<div class="media-grid">
  <?php foreach ($files as $f): ?>
    <figure class="media-item">
      <a href="<?= e(img_src($f['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(img_src($f['path'])) ?>" alt="" loading="lazy"></a>
      <figcaption>
        <small class="muted"><?= e(date('d M Y', $f['time'])) ?> · <?= number_format($f['size'] / 1024, 0) ?> KB</small>
        <div class="row-actions">
          <button type="button" class="icon-act" data-copy="<?= e($f['path']) ?>" title="Copy path"><?= icon('copy', 16) ?></button>
          <form method="post" onsubmit="return confirm('Delete this image permanently?')"><?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="path" value="<?= e($f['path']) ?>"><button class="icon-act danger" title="Delete"><?= icon('trash', 16) ?></button></form>
        </div>
      </figcaption>
    </figure>
  <?php endforeach; ?>
</div>
<?php else: ?>
  <div class="card empty"><?= icon('image', 40) ?><p>No uploaded images yet.</p></div>
<?php endif; ?>
<?php admin_footer(); ?>
