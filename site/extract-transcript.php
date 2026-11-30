<?php
$transcript = 'C:/Users/Tushar Singhal/.gemini/antigravity/brain/350a79e7-6637-483e-ae7f-898f19efe0a4/.system_generated/logs/transcript_full.jsonl';
$lines = file($transcript);
$best_code = '';

foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (!$data) continue;
    
    // Look at tool calls
    if (!empty($data['tool_calls'])) {
        foreach ($data['tool_calls'] as $call) {
            if ($call['tool_name'] === 'write_to_file' || $call['tool_name'] === 'replace_file_content') {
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

if ($best_code) {
    file_put_contents('best_crud_backup.txt', $best_code);
    echo "Found backup with length: " . strlen($best_code) . "\n";
} else {
    echo "No backup found in tool calls.\n";
}
