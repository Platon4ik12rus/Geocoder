<?php
require_once 'db.php';

$message = '';
$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['address']))) {
    $address = trim($_POST['address']);
    
    
    try {
        $pdo->prepare("INSERT IGNORE INTO searches (query) VALUES (?)")->execute([$address]);
    } catch (Exception $e) {
        
    }

    $apiUrl = "https://geocode-maps.yandex.ru/1.x/";
    $params = [
        'geocode' => $address . ", Москва",
        'format'  => 'json',
        'results' => 10,
        'apikey'  => '2c9edbdd-ff51-4dd0-97cd-5a408b7e06b6'
    ];

    $url = $apiUrl . '?' . http_build_query($params);
    
    $json = @file_get_contents($url);
    if (!$json) {
        $message = "Ошибка подключения к Яндекс Геокодеру";
    } else {
        $data = json_decode($json, true);
        
        if (isset($data['response']['GeoObjectCollection']['featureMember'])) {
            $items = $data['response']['GeoObjectCollection']['featureMember'];
            $found = 0;
            foreach ($items as $item) {
                if ($found >= 5) break;
                
                $obj = $item['GeoObject'];
                $pos = $obj['Point']['pos']; 
                list($lon, $lat) = explode(' ', $pos);
                
                $addressComponents = $obj['metaDataProperty']['GeocoderMetaData']['Address']['Components'] ?? [];
                $text = $obj['metaDataProperty']['GeocoderMetaData']['text'] ?? '';
                
                $street = $house = $metro = '';
                foreach ($addressComponents as $c) {
                    if ($c['kind'] === 'street') $street = $c['name'];
                    if ($c['kind'] === 'house') $house = $c['name'];
                }
                
               
                if (isset($obj['metaDataProperty']['GeocoderMetaData']['AddressDetails']['Country']['AdministrativeArea']['Locality']['Thoroughfare']['Premise']['MetroStation'])) {
                    $metro = $obj['metaDataProperty']['GeocoderMetaData']['AddressDetails']['Country']['AdministrativeArea']['Locality']['Thoroughfare']['Premise']['MetroStation']['name'] ?? '';
                } elseif (isset($obj['metaDataProperty']['GeocoderMetaData']['Address']['formatted'])) {
                    
                    if (preg_match('/м\.?\s*([А-Яа-яЁё\w\s-]+?)(?:,|$)/u', $text, $m)) {
                        $metro = trim($m[1]);
                    }
                }
                
                $results[] = [
                    'full'   => $text,
                    'street' => $street ?: '—',
                    'house'  => $house ?: '—',
                    'metro'  => $metro ?: 'не найдено',
                    'coords' => "$lat, $lon"
                ];
                $found++;
            }
            
            if (empty($results)) {
                $message = "Ничего не найдено в Москве по запросу";
            }
        } else {
            $message = "Ничего не найдено или ошибка API";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Геокодер Москвы</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; padding: 20px; background: #f4f4f4; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        input[type=text] { width: 100%; padding: 12px; font-size: 16px; margin: 10px 0; }
        button { padding: 12px 30px; font-size: 16px; background: #0066cc; color: white; border: none; cursor: pointer; }
        button:hover { background: #0055aa; }
        .result { margin-top: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #0066cc; color: white; }
        .message { padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0; }
    </style>
</head>
<body>
<div class="container">
    <h1>Поиск адреса в Москве</h1>
    <form method="POST">
        <input type="text" name="address" placeholder="Введите адрес, например: Тверская 7 или Ленинский проспект 15" required autofocus value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
        <button type="submit">Найти</button>
    </form>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (!empty($results)): ?>
        <div class="result">
            <h3>Найдено результатов: <?= count($results) ?></h3>
            <table>
                <tr>
                    <th>Полный адрес</th>
                    <th>Улица</th>
                    <th>Дом</th>
                    <th>Ближайшее метро</th>
                    <th>Координаты</th>
                </tr>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['full']) ?></td>
                    <td><?= htmlspecialchars($r['street']) ?></td>
                    <td><?= htmlspecialchars($r['house']) ?></td>
                    <td><?= htmlspecialchars($r['metro']) ?></td>
                    <td><?= htmlspecialchars($r['coords']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>