<?php

declare(strict_types=1);

namespace BestIt\Sniffs\Formatting\AlphabeticallySortedUsesSniff\Fixtures;

use App\Exceptions\BlockedTargetException;
use App\Models\Concerns\HasUuid;
use App\Models\{Monitor, Webhook};
use App\Repositories\WebhookRepository as Repository;
use Illuminate\Validation\ValidationException;

use function array_map;
use function Illuminate\Support\{collect, now};

use const App\Support\{FIRST, SECOND};
use const PHP_EOL;

class CorrectClassWithGroups
{
    use HasUuid;

    public function getSuffixed(array $values): array
    {
        $suffix = PHP_EOL;

        return array_map(static function (string $value) use ($suffix): string {
            return $value . $suffix;
        }, $values);
    }
}
