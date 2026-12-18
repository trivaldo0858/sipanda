<?php
$ch = curl_init("https://generativelanguage.googleapis.com");
curl_setopt_array($ch, [
    CURLOPT_NOBODY => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
]);
curl_exec($ch);
echo "HTTP: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . PHP_EOL;
echo "Error: " . curl_error($ch) . PHP_EOL;
curl_close($ch);
