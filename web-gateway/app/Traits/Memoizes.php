<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait Memoizes
{
    private $memoized = [];

    public function resetMemoized(): void
    {
        Log::channel("stderr")->info("RESET memoize: ". json_encode(array_keys($this->memoized)));
        $this->memoized = [];
    }

    protected function memoize(string $key, callable $function)
    {
        if (!array_key_exists($key, $this->memoized)) {
            Log::channel("stderr")->info("GET memoize: {$key}");
            $this->memoized[$key] = $function();
        }

        return $this->memoized[$key];
    }
}