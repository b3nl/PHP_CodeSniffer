<?php

$closure = function () use ($foo) {
};

class Bar
{
    use Baz;
}

use B\Second;
use A\First;
