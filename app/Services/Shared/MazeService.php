<?php

namespace App\Services\Shared;

use App\Enums\CellType;

use DomainException;

class MazeService
{
    private array $maze = [];
    private int $size;
    private array $entry = [];
    private array $exit = [];
    private float $branchWeight;
    private float $hallwayWeight;

    // Направления: [dy, dx] — сначала изменение строки, потом столбца
    private const DIRECTIONS = [
        [-2, 0], // Вверх
        [2, 0],  // Вниз
        [0, -2], // Влево
        [0, 2]   // Вправо
    ];

    public function __construct(int $size, float $branchWeight, float $hallwayWeight)
    {
        if ($size < 5) throw new DomainException('Maze size must be at least 5');
        
        // Делаем размер нечетным для корректной работы алгоритма
        $this->size = ($size % 2 == 0) ? $size + 1 : $size;
        
        // Нормализуем веса для вероятностного выбора
        $total = $branchWeight + $hallwayWeight;
        $this->branchWeight = $total > 0 ? $branchWeight / $total : 0.5;
        $this->hallwayWeight = $total > 0 ? $hallwayWeight / $total : 0.5;

        $this->initializeWalls();
        $this->generateMazeGrowingTree();
        $this->createRandomEntryAndExit();
    }

    private function initializeWalls(): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            $this->maze[$y] = array_fill(0, $this->size, CellType::Wall->value);
        }
    }

    private function generateMazeGrowingTree(): void
    {
        // Выбираем случайную стартовую точку (только нечетные координаты внутри границ)
        $startY = 1 + 2 * random_int(0, intdiv($this->size - 3, 2));
        $startX = 1 + 2 * random_int(0, intdiv($this->size - 3, 2));

        $this->maze[$startY][$startX] = CellType::Passage->value;
        $activeCells = [[$startY, $startX]];

        while (!empty($activeCells)) {
            $index = $this->selectActiveCellIndex($activeCells);
            [$y, $x] = $activeCells[$index];

            $neighbors = $this->getUnvisitedNeighbors($y, $x);

            if (!empty($neighbors)) {
                $chosen = $neighbors[array_rand($neighbors)];
                [$ny, $nx, $wy, $wx] = $chosen;

                // Пробиваем стену между клетками
                $this->maze[$wy][$wx] = CellType::Passage->value;
                $this->maze[$ny][$nx] = CellType::Passage->value;
                
                $activeCells[] = [$ny, $nx];
            } else {
                array_splice($activeCells, $index, 1);
            }
        }
        
        $this->addRandomPassages();
    }

    private function selectActiveCellIndex(array $activeCells): int
    {
        $count = count($activeCells);
        if ($count === 1) return 0;

        // Если branchWeight выше, чаще берем случайную ячейку (развилки)
        // Если hallwayWeight выше, чаще берем последнюю добавленную (коридоры)
        return (mt_rand() / mt_getrandmax() < $this->branchWeight) 
            ? array_rand($activeCells) 
            : $count - 1;
    }

    private function getUnvisitedNeighbors(int $y, int $x): array
    {
        $neighbors = [];
        foreach (self::DIRECTIONS as [$dy, $dx]) {
            $ny = $y + $dy;
            $nx = $x + $dx;

            // Проверка границ (оставляем рамку из стен толщиной 1 клетка)
            if ($ny > 0 && $ny < $this->size - 1 && $nx > 0 && $nx < $this->size - 1) {
                if ($this->maze[$ny][$nx] === CellType::Wall->value) {
                    // Координаты стены между текущей и соседней клеткой
                    $wy = $y + intdiv($dy, 2);
                    $wx = $x + intdiv($dx, 2);
                    $neighbors[] = [$ny, $nx, $wy, $wx];
                }
            }
        }
        return $neighbors;
    }

    private function addRandomPassages(): void
    {
        // Добавляем немного "петель" для интереса (5% шанс пробить случайную стену)
        for ($y = 2; $y < $this->size - 2; $y++) {
            for ($x = 2; $x < $this->size - 2; $x++) {
                if ($this->maze[$y][$x] === CellType::Wall->value && mt_rand() / mt_getrandmax() < 0.05) {
                    $this->maze[$y][$x] = CellType::Passage->value;
                }
            }
        }
    }

    private function createRandomEntryAndExit(): void
    {
        // 0: Верх, 1: Право, 2: Низ, 3: Лево
        $sideIn = random_int(0, 3);
        $sideOut = ($sideIn + 2) % 4; // Противоположная сторона

        $this->setBoundaryPoint($sideIn, 'entry');
        $this->setBoundaryPoint($sideOut, 'exit');
    }

    private function setBoundaryPoint(int $side, string $type): void
    {
        // Генерируем позицию на границе (только четные индексы для симметрии с лабиринтом)
        $pos = 2 * random_int(1, intdiv($this->size - 3, 2));
        
        [$y, $x] = match($side) {
            0 => [0, $pos],             // Верх
            1 => [$pos, $this->size - 1], // Право
            2 => [$this->size - 1, $pos], // Низ
            3 => [$pos, 0],             // Лево
        };

       if ($type === 'entry')
        { 
            $this->maze[$y][$x] = CellType::Entry->value;
        }
        elseif ($type === 'exit') $this->maze[$y][$x] = CellType::Exit->value;
        
        $this->{$type} = [$y, $x];

        $this->connectToInnerMaze($y, $x);
    }

    private function connectToInnerMaze(int $y, int $x): void
    {
        // Проверяем, есть ли рядом уже открытый путь внутрь лабиринта
        $directions = [[0, 1], [0, -1], [1, 0], [-1, 0]];
        foreach ($directions as [$dy, $dx]) {
            $ny = $y + $dy;
            $nx = $x + $dx;
            if (isset($this->maze[$ny][$nx]) && $this->maze[$ny][$nx] === CellType::Passage->value) {
                return; // Уже соединено
            }
        }

        // Если пути нет, принудительно пробиваем стену в сторону центра
        $center = intdiv($this->size, 2);
        $stepY = ($y < $center) ? 1 : -1;
        $stepX = ($x < $center) ? 1 : -1;

        if ($y === 0 || $y === $this->size - 1) {
            $this->maze[$y + $stepY][$x] = CellType::Passage->value;
        } else {
            $this->maze[$y][$x + $stepX] = CellType::Passage->value;
        }
    }

    public function getMaze(): array { return $this->maze; }
    
    // Возвращаем в формате [Y, X]
    public function getEntry(): array { return $this->entry; }
    public function getExit(): array { return $this->exit; }
}