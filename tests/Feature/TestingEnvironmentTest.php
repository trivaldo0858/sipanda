<?php

namespace Tests\Feature;

use Tests\TestCase;

class TestingEnvironmentTest extends TestCase
{
    public function test_environment_is_safe(): void
    {
        $this->assertSame(
            'testing',
            app()->environment()
        );

        $this->assertTrue(
            app()->runningUnitTests()
        );

        $this->assertSame(
            'sqlite',
            config('database.default')
        );

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $this->assertSame(
            'array',
            config('session.driver')
        );
    }
}