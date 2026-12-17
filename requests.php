<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app.php';

$requests = requestStore()->query('SELECT id, created_at, kind, parent, contact, program, message FROM requests ORDER BY id DESC');
foreach ($requests as $request) {
    echo json_encode($request, JSON_UNESCAPED_UNICODE), PHP_EOL;
}
