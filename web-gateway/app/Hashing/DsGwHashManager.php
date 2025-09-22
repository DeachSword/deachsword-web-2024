<?php

namespace App\Hashing;

use Illuminate\Hashing\HashManager;

class DsGwHashManager extends HashManager
{
    public function createBcryptDriver()
    {
        return new DsGwHasher();
    }
}
