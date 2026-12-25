<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
//
// NullTack HTTP Methods Lab — DELIBERATELY VULNERABLE endpoint.
// Demonstrates the risk of leaving PUT, DELETE, OPTIONS and TRACE enabled.
// Run on localhost / XAMPP only. Do not deploy anywhere reachable by others.

// ---------------------------------------------------------------------------
// Lab guard: answer only loopback / private-network clients (Burp-friendly).
// Keeps the vulnerable behaviour off the public internet. See _guard.php.
// ---------------------------------------------------------------------------
require __DIR__ . DIRECTORY_SEPARATOR . '_guard.php';
nulltack_lab_guard();

$method = $_SERVER['REQUEST_METHOD'];
$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

// Resource name, resolved two ways so requests are easy to craft in Burp:
//   1. PATH_INFO    ->  /api.php/shell.php
//   2. query string ->  /api.php?r=shell.php   (robust if AcceptPathInfo is off)
$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$resource = ltrim($pathInfo, '/');
if ($resource === '' && isset($_GET['r']))    $resource = $_GET['r'];
if ($resource === '' && isset($_GET['file'])) $resource = $_GET['file'];

// VULNERABILITY (teaching point): weak name handling. Only ".." traversal and
// slashes are stripped so uploads stay inside /uploads. Extensions are NOT
// filtered, so a .php shell can be written — this is the bug students exploit.
function safe_name(string $name): string {
    $name = str_replace(['\\', '/'], '', $name);   // no directory separators
    $name = str_replace('..', '', $name);          // no traversal
    return $name;
}

header('X-Lab: NullTack-HTTP-Methods');

switch ($method) {

    // -------- OPTIONS: advertise everything (information disclosure) --------
    case 'OPTIONS':
        header('Allow: GET, HEAD, POST, PUT, DELETE, OPTIONS, TRACE, PATCH');
        header('Content-Length: 0');
        http_response_code(204);
        break;

    // -------- GET / HEAD: read a stored resource --------
    case 'HEAD':
    case 'GET':
        if ($resource === '') {
            header('Content-Type: text/plain');
            echo "NullTack HTTP Methods Lab endpoint.\n";
            echo "Send OPTIONS to list methods, or GET /api.php/<name> to read a resource.\n";
            break;
        }
        $target = $uploadDir . DIRECTORY_SEPARATOR . safe_name($resource);
        if (is_file($target)) {
            header('Content-Type: application/octet-stream');
            if ($method === 'GET') readfile($target);
        } else {
            http_response_code(404);
            if ($method === 'GET') echo "Not found: " . htmlspecialchars($resource) . "\n";
        }
        break;

    // -------- POST: create a resource from a form field --------
    case 'POST':
        $name = safe_name($_POST['name'] ?? '');
        $data = $_POST['data'] ?? '';
        if ($name === '') { http_response_code(400); echo "POST requires name + data fields.\n"; break; }
        file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $name, $data);
        http_response_code(201);
        echo "Created: $name\n";
        break;

    // -------- PUT: write raw body to /uploads (THE core vuln) --------
    case 'PUT':
        if ($resource === '') { http_response_code(400); echo "PUT requires a resource name: PUT /api.php/<name>\n"; break; }
        $name = safe_name($resource);
        $body = file_get_contents('php://input');
        $ok = file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $name, $body);
        if ($ok === false) { http_response_code(500); echo "Write failed.\n"; break; }
        http_response_code(201);
        header('Location: /nulltack-http-methods-lab/uploads/' . rawurlencode($name));
        echo "Stored $name ($ok bytes) at /uploads/$name\n";
        break;

    // -------- DELETE: remove a resource (unauthorised deletion) --------
    case 'DELETE':
        if ($resource === '') { http_response_code(400); echo "DELETE requires a resource name.\n"; break; }
        $target = $uploadDir . DIRECTORY_SEPARATOR . safe_name($resource);
        if (is_file($target)) {
            unlink($target);
            echo "Deleted: " . htmlspecialchars($resource) . "\n";
        } else {
            http_response_code(404);
            echo "Not found: " . htmlspecialchars($resource) . "\n";
        }
        break;

    // -------- TRACE: echo the request back (Cross-Site Tracing / XST) --------
    case 'TRACE':
        header('Content-Type: message/http');
        echo "TRACE " . ($_SERVER['REQUEST_URI'] ?? '/') . " " . ($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . "\n";
        foreach ($_SERVER as $k => $v) {
            if (strpos($k, 'HTTP_') === 0) {
                $h = str_replace('_', '-', substr($k, 5));
                $h = ucwords(strtolower($h), '-');
                echo "$h: $v\n";
            }
        }
        break;

    // -------- CONNECT: detect-only, explain, do NOT tunnel --------
    case 'CONNECT':
        http_response_code(405);
        header('Content-Type: text/plain');
        echo "CONNECT received and refused by design.\n\n";
        echo "A working CONNECT handler turns this host into an open proxy that can tunnel\n";
        echo "to ANY third-party system — abuse that reaches beyond your own lab. This target\n";
        echo "only confirms the method was seen so you can study detection and mitigation.\n\n";
        echo "Mitigation: disable mod_proxy_connect, or set ProxyRequests Off in Apache.\n";
        break;

    default:
        http_response_code(501);
        echo "Method not implemented in this lab: " . htmlspecialchars($method) . "\n";
}
