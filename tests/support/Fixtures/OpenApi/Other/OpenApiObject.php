<?php

declare(strict_types=1);

namespace Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\Other;

use Teknoo\East\Foundation\Normalizer\Object\AutoTrait;
use Teknoo\East\Foundation\Normalizer\Object\Normalize;
use Teknoo\East\Foundation\Normalizer\Object\NormalizableInterface;

class OpenApiObject implements NormalizableInterface
{
    use AutoTrait;

    #[Normalize(['api'])]
    private bool $enabled = false;
}
