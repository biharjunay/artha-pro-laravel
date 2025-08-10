<?php

namespace App;

enum ProductPriceEnum: int
{
    case FixedPrice = 1;
    case QtyRange = 2;
}
