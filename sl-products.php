<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

$cacheFile = CACHE_DIR . '/rss-products.json';
if (is_file($cacheFile) && (time() - filemtime($cacheFile) < CACHE_TTL)) {
    readfile($cacheFile);
    exit;
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, RSS_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36');
// ESTO ES LO IMPORTANTE:
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);

$xml_string = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if (!$xml_string) {
    echo json_encode(['error' => 'cURL error: ' . $error, 'items' => []]);
    exit;
}

$xml = @simplexml_load_string($xml_string);
if ($xml === false) {
    echo json_encode(['error' => 'No se pudo parsear XML. Respuesta recibida: ' . substr($xml_string, 0, 100), 'items' => []]);
    exit;
}

// ... (aquí va el mismo código de parseo que tenías antes) ...
$items = [];
foreach ($xml->channel->item as $entry) {
    $title = (string)$entry->title;
    $url   = (string)$entry->link;
    $desc  = (string)$entry->description;
    $image = preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $desc, $m) ? $m[1] : '';
    $price = preg_match('/L\$\s*([\d,.]+)/', $desc, $m) ? 'L$ ' . $m[1] : 'L$ 0';
    $cats = ['General'];
    $items[] = ['title' => h($title), 'url' => $url, 'image' => $image, 'price' => $price, 'categories' => $cats];
}

$payload = ['items' => $items, 'categories' => ['General']];
file_put_contents($cacheFile, json_encode($payload));
echo json_encode($payload);
