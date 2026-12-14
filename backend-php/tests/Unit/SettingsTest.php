<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    public function testShortJwtSecretIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Settings('sqlite::memory:', null, null, 'too-short', 'http://ml', [], 'catalog.json');
    }
}
