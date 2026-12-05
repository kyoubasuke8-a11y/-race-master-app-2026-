<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Boatrace\BoatcastScraper\BoatcastScraper;

date_default_timezone_set('Asia/Tokyo');
$date = getenv('RACE_DATE') ?: (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format('Y-m-d');

$stadiums = BoatcastScraper::scrapeStadium($date)->getValue();
if (!is_array($stadiums)) {
    throw new RuntimeException('BOATCAST開催場一覧を取得できませんでした');
}

$out = [
    'date' => $date,
    'source' => 'BOATCAST',
    'updated_at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format(DateTimeInterface::ATOM),
    'stadiums' => [],
    'errors' => [],
];

foreach (array_keys($stadiums) as $stadiumNumber) {
    $stadiumNumber = (int)$stadiumNumber;
    $out['stadiums'][(string)$stadiumNumber] = ['races' => []];

    for ($raceNumber = 1; $raceNumber <= 12; $raceNumber++) {
        try {
            $race = BoatcastScraper::scrapeTime($date, $stadiumNumber, $raceNumber)->getValue();
            if (!is_array($race) || !isset($race['racers']) || !is_array($race['racers'])) {
                continue;
            }
            $racers = [];
            foreach ($race['racers'] as $boatNumber => $racer) {
                $racers[(string)$boatNumber] = [
                    'entry_number' => $racer['entry_number'] ?? null,
                    'lap_time' => $racer['lap_time'] ?? null,
                    'half_lap_time' => $racer['half_lap_time'] ?? null,
                    'turn_time' => $racer['turn_time'] ?? null,
                    'straight_time' => $racer['straight_time'] ?? null,
                ];
            }
            $out['stadiums'][(string)$stadiumNumber]['races'][(string)$raceNumber] = ['racers' => $racers];
        } catch (Throwable $e) {
            $out['errors'][] = [
                'stadium_number' => $stadiumNumber,
                'race_number' => $raceNumber,
                'message' => $e->getMessage(),
            ];
        }
    }
}

$dir = __DIR__ . '/../data/boatcast';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    throw new RuntimeException('出力フォルダを作成できません');
}
$file = $dir . '/' . $date . '.json';
$tmp = $file . '.tmp';
file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
rename($tmp, $file);
echo 'Saved ' . $file . PHP_EOL;
