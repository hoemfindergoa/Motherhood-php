<?php
/** JSON endpoint used by the blog editor to insert images. */
require __DIR__ . '/_admin.php';
if (!current_admin()) {
    json_out(['ok' => false, 'error' => 'Please log in again.'], 401);
}
if (!is_post() || !csrf_valid()) {
    json_out(['ok' => false, 'error' => 'Session expired — reload the page.'], 419);
}
try {
    $path = handle_upload($_FILES['file'] ?? null);
    if (!$path) {
        json_out(['ok' => false, 'error' => 'No file received.'], 400);
    }
    json_out(['ok' => true, 'path' => $path, 'url' => img_src($path)]);
} catch (RuntimeException $ex) {
    json_out(['ok' => false, 'error' => $ex->getMessage()], 400);
}
