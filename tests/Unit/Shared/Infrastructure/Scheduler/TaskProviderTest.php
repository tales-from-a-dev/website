<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Scheduler;

use App\Shared\Infrastructure\Scheduler\TaskProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class TaskProviderTest extends TestCase
{
    public function testItKeepsTheStateOfTheSchedule(): void
    {
        $cache = new ArrayAdapter();
        $provider = new TaskProvider($cache);

        $schedule = $provider->getSchedule();

        $this->assertSame($cache, $schedule->getState());
        $this->assertTrue($schedule->shouldProcessOnlyLastMissedRun());
        $this->assertCount(3, $schedule->getRecurringMessages());
    }
}
