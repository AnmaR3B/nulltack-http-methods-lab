<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
//
// Hardened endpoint + the config that closes each hole. Compare with ../api.php.

$method = $_SERVER['REQUEST_METHOD'];

// Application-level allow-list (defence in depth, in case server config is missing).
$allowed = ['GET', 'HEAD', 'POST', 'OPTIONS'];

if ($method === 'OPTIONS') {
    header('Allow: ' . implode(', ', $allowed));
    http_response_code(204);
    exit;
}
if (!in_array($method, $allowed, true)) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $allowed));
    header('Content-Type: text/plain');
    echo "405 Method Not Allowed — $method is disabled on this endpoint.\n";
    echo "Hardened by NullTack. nulltack.com\n";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="author" content="NullTack — nulltack.com">
<title>NullTack · Hardened Build</title>
<style>
  body{font-family:"Segoe UI",system-ui,Arial,sans-serif;background:#F4F6FB;color:#111827;margin:0;line-height:1.5}
  header{background:#0D1B3E;color:#fff;padding:20px 28px;border-bottom:4px solid #FF8C00}
  header h1{margin:0;font-size:19px}
  header .tag{color:#FF8C00;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px}
  .wrap{max-width:900px;margin:0 auto;padding:24px 28px 56px}
  h2{color:#0D1B3E;border-bottom:2px solid #FF8C00;padding-bottom:6px}
  pre{background:#1E293B;color:#fff;border-left:4px solid #FF8C00;padding:12px 14px;border-radius:6px;overflow-x:auto;font-family:"Courier New",monospace;font-size:13.5px}
  .ok{background:#ECFDF5;border:1px solid #10B981;border-left:5px solid #10B981;padding:12px 15px;border-radius:6px;margin:14px 0}
  a{color:#1D4ED8}
  footer{background:#0D1B3E;color:#cbd5e1;text-align:center;padding:15px;font-size:13px;font-style:italic}
  footer a{color:#FF8C00}
</style>
</head>
<body>
<header>
  <div class="tag">Red Team. Blue Team. One Platform.</div>
  <h1>Dangerous HTTP Methods — Hardened Build</h1>
</header>
<div class="wrap">
  <div class="ok"><b>This endpoint allows only GET, HEAD, POST and OPTIONS.</b> Try the Task 2–4 attacks
  against this path — PUT, DELETE and TRACE now return <code>405 Method Not Allowed</code>.</div>

  <h2>Verify the fix</h2>
  <pre>curl -i -X OPTIONS http://&lt;TARGET_IP&gt;/nulltack-http-methods-lab/hardened/index.php
curl -i -X PUT    --data 'x' http://&lt;TARGET_IP&gt;/nulltack-http-methods-lab/hardened/index.php
curl -i -X DELETE http://&lt;TARGET_IP&gt;/nulltack-http-methods-lab/hardened/index.php
curl -i -X TRACE  http://&lt;TARGET_IP&gt;/nulltack-http-methods-lab/hardened/index.php</pre>

  <h2>The three controls</h2>
  <p><b>1. Method allow-list (Apache).</b> Deny everything except what the app needs:</p>
  <pre>&lt;LimitExcept GET POST&gt;
    Require all denied
&lt;/LimitExcept&gt;</pre>

  <p><b>2. Nginx equivalent.</b></p>
  <pre>location / {
    limit_except GET POST { deny all; }
}</pre>

  <p><b>3. Disable TRACE and never execute an upload dir.</b></p>
  <pre>TraceEnable off
# in the uploads location:
php_admin_flag engine off        # Apache + mod_php
# or serve uploads from a path with no PHP handler at all</pre>

  <p><a href="../">← Back to the vulnerable dashboard</a></p>
</div>
<footer>© 2026 NullTack — <a href="https://nulltack.com">nulltack.com</a> · For authorised use only</footer>
</body>
</html>
