<?php

namespace App\Enums;

enum CellType: int
{
    case Passage = 0;
    case Wall = 1;
    case Entry = 2;
    case Exit = 3;
}
