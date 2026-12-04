<?php

declare(strict_types=1);

namespace BestIt\Sniffs\Formatting\AlphabeticallySortedUsesSniff\Fixtures;

use App\Data\WebhookSettings;
use App\Exceptions\BlockedTargetException;
use App\Models\{
    Monitor,
    Webhook,
};
use App\Models\Concerns\HasUuid;
use App\Repositories\WebhookRepository as Repository;
use Illuminate\Validation\ValidationException;
use function array_map;
use function Illuminate\Support\{collect, now};
use const PHP_EOL;

class WrongClassWithGroups
{
    use HasUuid;
}
