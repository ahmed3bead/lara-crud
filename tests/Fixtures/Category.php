<?php

namespace Ahmed3bead\LaraCrud\Tests\Fixtures;

use Ahmed3bead\LaraCrud\BaseClasses\BaseModel;

class Category extends BaseModel
{
    protected $table = 'categories';

    protected $guarded = ['id'];

    protected $casts = ['title' => 'array'];
}
