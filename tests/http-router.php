<?php

declare(strict_types=1);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_URI'] === '/v2/checkConnection') {
    $payload = json_decode(file_get_contents('php://input'), true);
    $valid = $_SERVER['REQUEST_METHOD'] === 'POST'
        && ($payload['authorization'] ?? null) === 'test-key'
        && ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null) === 'en';
    echo json_encode(['code' => $valid ? 0 : 400]);
    return;
}

if ($_SERVER['REQUEST_URI'] === '/v2/sendEmail') {
    echo json_encode([
        'code' => 0,
        'msg' => 'success',
        'data' => [
            'method' => $_SERVER['REQUEST_METHOD'],
            'language' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null,
            'contentType' => $_SERVER['CONTENT_TYPE'] ?? null,
            'body' => base64_encode(file_get_contents('php://input')),
        ],
    ]);
    return;
}

http_response_code(404);
echo json_encode(['code' => 404]);
