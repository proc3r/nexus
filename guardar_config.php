<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

$baseDir = __DIR__;
$configFile =$baseDir . DIRECTORY_SEPARATOR . "canal_config.json";
$historyDir =$baseDir . DIRECTORY_SEPARATOR . "historial_json";

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (!is_dir($historyDir)) {
        echo json_encode(["ok" => true, "snapshots" => []]);
        exit;
    }
    $files = glob($historyDir . DIRECTORY_SEPARATOR . "config_*.json");
    if (!is_array($files)) {$files = [];
    }
    rsort($files);$snapshots = [];
    foreach (array_slice($files, 0, 20) as$path) {
        $name = basename($path);
        $raw = @file_get_contents($path);
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {$snapshots[] = [
                "file" => $name,
                "saved_at" => date("Y-m-d H:i:s", filemtime($path)),
                "config" => $decoded
            ];
        }
    }
    echo json_encode(["ok" => true, "snapshots" => $snapshots]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rawBody = file_get_contents("php://input");
    $data = json_decode($rawBody, true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "JSON_INVALIDO"]);
        exit;
    }

    if (!is_dir($historyDir)) {
        @mkdir($historyDir, 0775, true);
    }

    $formatted = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (file_put_contents($configFile,$formatted . PHP_EOL, LOCK_EX) === false) {
        http_response_code(500);
        echo json_encode(["ok" => false, "error" => "NO_SE_PUDO_ESCRIBIR_JSON"]);
        exit;
    }

    $stamp = date("Ymd_His") . "_" . substr(md5(uniqid("", true)), 0, 5);
    $snapName = "config_" . $stamp . ".json";
    @file_put_contents($historyDir . DIRECTORY_SEPARATOR . $snapName,$formatted . PHP_EOL, LOCK_EX);

    echo json_encode([
        "ok" => true,
        "saved_file" => "canal_config.json",
        "snapshot" => $snapName
    ]);
    exit;
}

http_response_code(405);
echo json_encode(["ok" => false, "error" => "METODO_NO_PERMITIDO"]);