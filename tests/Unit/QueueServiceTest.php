<?php

namespace Tests\Unit;

use App\Services\QueueService;
use PHPUnit\Framework\TestCase;

class QueueServiceTest extends TestCase
{
    public function test_category_thresholds(): void
    {
        $this->assertSame('Empty', QueueService::categoryFor(0));
        $this->assertSame('Low', QueueService::categoryFor(1));
        $this->assertSame('Low', QueueService::categoryFor(7));
        $this->assertSame('Medium', QueueService::categoryFor(8));
        $this->assertSame('Medium', QueueService::categoryFor(15));
        $this->assertSame('Crowded', QueueService::categoryFor(16));
    }
}
