<?php

declare(strict_types=1);

namespace Foo;

use \App\Models\{Monitor, Webhook};
// The repository is aliased.
use App\Repositories\WebhookRepository as Repository;
use FUNCTION Illuminate\Support\{collect, now};
use const PHP_EOL, E_ALL;
use App\Support\ {First};

$closure = function () use ($foo) {
};

class Bar
{
    use Baz;
}

namespace Other;

use Second\Thing;
