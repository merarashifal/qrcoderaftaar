<?php
$transcript = 'C:/Users/Tushar Singhal/.gemini/antigravity/brain/350a79e7-6637-483e-ae7f-898f19efe0a4/.system_generated/logs/transcript_full.jsonl';
$lines = file($transcript);
$best_code = '';

foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (!$data) continue;
    
    if (isset($data['tool_calls'])) {
        foreach ($data['tool_calls'] as $call) {
            if ($call['tool_name'] === 'write_to_file') {
                $args = $call['arguments'] ?? [];
                $target = $args['TargetFile'] ?? '';
                if (strpos($target, 'class-qr-crud.php') !== false) {
                    if (isset($args['CodeContent'])) {
                        $code = $args['CodeContent'];
                        if (strlen($code) > strlen($best_code) && strpos($code, 'class QR_CRUD') !== false) {
                            $best_code = $code;
                        }
                    }
                }
            }
        }
    }
}
if (strlen($best_code) > 0) {
    file_put_contents('recovered-crud.php', $best_code);
    echo "Recovered " . strlen($best_code) . " bytes to recovered-crud.php!";
} else {
    echo "Could not find it in write_to_file calls!";
}
