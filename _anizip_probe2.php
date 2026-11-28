<?php
foreach ([21, 16498, 199007] as $id) {
    $raw = @file_get_contents("https://api.ani.zip/mappings?anilist_id={$id}");
    if ($raw === false) { echo "$id: fetch failed\n"; continue; }
    $data = json_decode($raw, true);
    $eps = $data['episodes'] ?? [];
    $numeric = [];
    $special = [];
    foreach (array_keys($eps) as $k) {
        if (ctype_digit((string)$k)) $numeric[] = (int)$k; else $special[] = (string)$k;
    }
    sort($numeric);
    echo "$id: title=" . ($data['titles']['en'] ?? '?')
        . " episodeCount=" . ($data['episodeCount'] ?? 'null')
        . " keys=" . count($eps)
        . " numeric=" . count($numeric)
        . " maxNumeric=" . (end($numeric) ?: 0)
        . " specials=" . count($special)
        . " sampleSpecial=" . implode(',', array_slice($special, 0, 5)) . "\n";
}
