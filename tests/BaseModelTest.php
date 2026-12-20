<?php

namespace Ahmed3bead\LaraCrud\Tests;

use Ahmed3bead\LaraCrud\Tests\Fixtures\Post;

class BaseModelTest extends TestCase
{
    /**
     * env() returns null once the configuration is cached, so the timezone comes from config.
     */
    public function test_local_timezone_converts_to_the_application_timezone(): void
    {
        config(['app.timezone' => 'Asia/Riyadh']);

        $this->assertSame('2026-01-01 03:00:00', (new Post())->localTimezone('2026-01-01T00:00:00+00:00'));
        $this->assertNull((new Post())->localTimezone(null));
    }
}
