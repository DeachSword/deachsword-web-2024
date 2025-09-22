<?php
namespace App\Models;

use Closure;

class LazyData implements \ArrayAccess

{
    protected $loader;
    protected $data;
    protected $loaded = false;

    public function __construct(Closure $loader)
    {
        $this->loader = $loader;
    }

    /**
     * Loads the data.
     *
     * @return void
     */
    protected function load()
    {
        if (!$this->loaded) {
            $this->data = call_user_func($this->loader);
            $this->loaded = true;
        }
    }

    public function offsetExists(mixed $offset): bool
    {
        $this->load();
        return isset($this->data[$offset]);
    }

    public function offsetGet($offset)
    {
        $this->load();
        return $this->data[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->load();
        $this->data[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->load();
        unset($this->data[$offset]);
    }

    public function __invoke()
    {
        $this->load();
        return $this->data;
    }

    public function __call($method, $arguments)
    {
        $this->load();
        return $this->data->$method(...$arguments);
        throw new \BadMethodCallException("Method {$method} does not exist.");
    }
}
