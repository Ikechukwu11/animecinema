<?php
$raw = file_get_contents('https://api.ani.zip/mappings?anilist_id=21');
$data = json_decode($raw, true);
echo 'json error: ' . json_last_error_msg() . PHP_EOL;
echo 'top keys: ' . implode(', ', array_keys($data)) . PHP_EOL;
echo 'mappings: ' . json_encode($data['mappings'] ?? null) . PHP_EOL;
echo 'episodeCount: ' . ($data['episodeCount'] ?? 'null') . PHP_EOL;
echo 'specialCount: ' . ($data['specialCount'] ?? 'null') . PHP_EOL;
$eps = $data['episodes'] ?? [];
echo 'episodes count: ' . count($eps) . PHP_EOL;
$keys = array_keys($eps);
echo 'first keys: ' . implode(', ', array_slice($keys, 0, 5)) . PHP_EOL;
$first = $eps[$keys[0]] ?? null;
echo 'first episode: ' . json_encode($first, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
