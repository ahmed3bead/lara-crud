<?php

namespace Ahmed3bead\LaraCrud\Tests\Fixtures;

class PostSelector
{
    public function listing(): array
    {
        return [];
    }

    public function show(): array
    {
        return ['id', 'name', 'status', 'category_id', 'created_at'];
    }

    public function minimum(): array
    {
        return ['id', 'name', 'category_id', 'created_at'];
    }
}
