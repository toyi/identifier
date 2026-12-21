<?php

namespace Toyi\Identifier;

use Illuminate\Database\Eloquent\Model;

class IdentifierCache
{
    protected array $models = [];

    public function has(string $class, string $key): bool
    {
        return isset($this->models[$class][$key]);
    }

    public function get(string $class, string $key): ?Model
    {
        return $this->models[$class][$key] ?? null;
    }

    public function put(string $class, string $key, Model $model): void
    {
        $this->models[$class][$key] = $model;
    }

    public function forget(string $class): void
    {
        unset($this->models[$class]);
    }
}
