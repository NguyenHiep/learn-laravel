<?php

namespace Tests;

class ExampleTest extends TestCase
{
    /**
     * A basic functional test example.
     *
     * @return void
     */
    public function test_health_endpoint(): void
    {
        $this->get('/up')->assertOk()->assertJson(['status' => 'ok']);
    }
}
