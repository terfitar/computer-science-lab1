<?php
declare(strict_types=1);

// Примеры карт для проверки:
// Карта A (Ожидается: found, длина 4, соседей проверено 8. Совпадает.)

$map = [
    '#######',
    '#S...G#',
    '#######',
];

// Карта B (Ожидается: found, длина 8, соседей проверено 16. Совпадает.)
/*
$map = [
    '#######',
    '#S#..G#',
    '#.#.#.#',
    '#...#.#',
    '#######',
];
*/
// Карта C (Ожидается: trapped, длина 0, соседей проверено 4. Совпадает.)
/*
$map = [
    '#####',
    '#S#G#',
    '#####',
];
*/

// Карта D (Ожидается: cycle, длина 17, соседей проверено 37. Совпадает.)
/*
$map = [
    '#######',
    '#S....#',
    '#.....#',
    '#..G..#',
    '#.....#',
    '#.....#',
    '#######',
];
*/

// Карта E (Ожидается: Entrance error. Совпадает.)
/*
$map = [
    'S.G',
];
*/

// Карта lab_v4 (Ожидание: Entrance error. Совпадает.)
/*
$map = [
    'S...#..',
    '.#..#G.',
    '.#.....',
    '.......',
];
*/
// Карта txt_v4 (Ожидание: cycle, длина 12, соседей проверено 20. Совпадает.)
/*
$map = [
    '##########',
    '####.#...#',
    '#..##...S#',
    '#...#.##.#',
    '##....#..#',
    '#.G......#',
    '##########',
];
*/
// Направления: 0 = вверх (N), 1 = вправо (E), 2 = вниз (S), 3 = влево (W)
$directions = [[-1, 0], [0, 1], [1, 0], [0, -1]];

function turnRobot(int $direction, int $quarterTurns): int {
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col, int &$checks = 0): bool {
    $checks++;
    if ($row < 0 || $row >= count($map)) {
        return false;
    }
    if ($col < 0 || $col >= strlen($map[$row])) {
        return false;
    }
    return $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool {
    return $position === $goal;
}

/**
 * Проверяет корректность карты и наличие замкнутых внешних стен.
 */
function validateAndParseMap(array $map): array {
    if (empty($map)) {
        throw new InvalidArgumentException('Карта пуста.');
    }

    $height = count($map);
    if (!is_string($map[0]) || $map[0] === '') {
        throw new InvalidArgumentException('Строки карты пусты.');
    }

    $width = strlen($map[0]);
    $start = null;
    $goal = null;

    foreach ($map as $r => $row) {
        if (!is_string($row) || strlen($row) !== $width) {
            throw new InvalidArgumentException("Строка $r имеет отличную длину.");
        }

        // Проверка наличия внешних стен по периметру (верх, низ, левый и правый края)
        $isTopOrBottom = ($r === 0 || $r === $height - 1);
        for ($c = 0; $c < $width; $c++) {
            $cell = $row[$c];
            $isLeftOrRight = ($c === 0 || $c === $width - 1);

            if (($isTopOrBottom || $isLeftOrRight) && $cell !== '#') {
                throw new RuntimeException('Entrance error');
            }

            if ($cell === 'S') {
                if ($start !== null) {
                    throw new InvalidArgumentException('Найдено более одного старта (S).');
                }
                $start = [$r, $c];
            } elseif ($cell === 'G') {
                if ($goal !== null) {
                    throw new InvalidArgumentException('Найдено более одной цели (G).');
                }
                $goal = [$r, $c];
            } elseif ($cell !== '.' && $cell !== '#') {
                throw new InvalidArgumentException("Недопустимый символ '$cell' в ($r, $c).");
            }
        }
    }

    if ($start === null || $goal === null) {
        throw new InvalidArgumentException('Отсутствует точка старта (S) или цели (G).');
    }

    return [$start, $goal];
}

function runRightHand(array $map, array $directions): array {
    // 1. Вначале обязательная проверка карты
    [$start, $goal] = validateAndParseMap($map);

    $row = $start[0];
    $col = $start[1];
    $dir = 1; // Начальная ориентация: вправо (индекс 1)
    $checks = 0;

    $path = [[$row, $col]];
    $visitedStates = [];
    $status = 'trapped';

    // Приоритет поворотов для правила правой руки:
    // +1 (направо), 0 (прямо), -1 (налево), +2 (разворот назад)
    $turnOrder = [1, 0, -1, 2];

    while (true) {
        if (atGoal([$row, $col], $goal)) {
            $status = 'found';
            break;
        }

        $stateKey = "$row,$col,$dir";
        if (isset($visitedStates[$stateKey])) {
            $status = 'cycle';
            break;
        }
        $visitedStates[$stateKey] = true;

        $moved = false;
        foreach ($turnOrder as $turn) {
            $nextDir = turnRobot($dir, $turn);
            $nextRow = $row + $directions[$nextDir][0];
            $nextCol = $col + $directions[$nextDir][1];

            if (canStep($map, $nextRow, $nextCol, $checks)) {
                $row = $nextRow;
                $col = $nextCol;
                $dir = $nextDir;
                $path[] = [$row, $col];
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            $status = 'trapped';
            break;
        }
    }

    return [
        'status' => $status,
        'length' => count($path) - 1,
        'checks' => $checks,
        'path'   => $path,
    ];
}

try {
    $result = runRightHand($map, $directions);
    echo "Status: {$result['status']}\n";
    echo "Length: {$result['length']}\n";
    echo "Checks: {$result['checks']}\n";
    echo "Trace: ";
    $coords = array_map(fn($p) => "[{$p[0]},{$p[1]}]", $result['path']);
    echo implode(' -> ', $coords) . "\n";
} catch (RuntimeException $e) {
    // Выведет ровно "Entrance error", если нет внешних стен
    echo $e->getMessage() . "\n";
} catch (InvalidArgumentException $e) {
    echo "Input error: " . $e->getMessage() . "\n";
}