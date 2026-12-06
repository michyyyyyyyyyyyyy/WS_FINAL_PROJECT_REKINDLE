<?php
declare(strict_types=1);

function jsonResponse(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    $json = json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    echo $json === false ? '{"success":false,"message":"Unable to encode the response."}' : $json;
    exit;
}

function jsonSuccess(int $status, string $message, array $data = []): never
{
    jsonResponse($status, [
        'success' => true,
        'message' => $message,
        'data' => $data,
    ]);
}

function jsonFail(int $status, string $message, ?array $errors = null): never
{
    $payload = [
        'success' => false,
        'message' => $message,
    ];
    if ($errors !== null && $errors !== []) {
        $payload['errors'] = $errors;
    }
    jsonResponse($status, $payload);
}
