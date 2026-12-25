<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
//
// Clears everything students uploaded, so the lab can be re-run from a clean state.

require __DIR__ . DIRECTORY_SEPARATOR . '_guard.php';
nulltack_lab_guard();

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
$keep = ['.', '..', '.gitkeep', 'index.html'];
$removed = 0;
foreach (scandir($uploadDir) ?: [] as $f) {
    if (in_array($f, $keep, true)) continue;
    $path = $uploadDir . DIRECTORY_SEPARATOR . $f;
    if (is_file($path) && unlink($path)) $removed++;
}
header('Content-Type: text/plain');
echo "NullTack lab reset — removed $removed file(s) from /uploads.\n";
echo "Return to the dashboard: /nulltack-http-methods-lab/\n";
