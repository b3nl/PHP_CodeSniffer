<?php

declare(strict_types=1);

namespace BestIt\Sniffs\Formatting\AlphabeticallySortedUsesSniff\Fixtures;

use App\Exceptions\BlockedTargetException;
use App\Models\{
    Monitor,
    Webhook,
};
use App\Repositories\WebhookRepository as Repository;
use App\Data\WebhookSettings;
use function Illuminate\Support\{collect, now};
use Illuminate\Validation\ValidationException;
use const PHP_EOL;
use function array_map;
use App\Models\Concerns\HasUuid;

class WrongClassWithGroups
{
    use HasUuid;
}
