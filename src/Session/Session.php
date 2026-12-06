<?php

declare(strict_types=1);

namespace App\Session;

use Xenokore\Utility\Helper\StringHelper;

/**
 * @implements \ArrayAccess<string, mixed>
 * @implements \IteratorAggregate<string, mixed>
 */
final class Session implements \ArrayAccess, \Countable, \IteratorAggregate
{
    private ?string $id          = null;
    private ?string $previous_id = null;

    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, mixed> */
    private array $initial_data = [];

    private bool $is_dirty     = false;
    private bool $is_destroyed = false;

    /**
     * @param array<string, mixed> $data
     */
    public function hydrate(?string $id, array $data): void
    {
        $this->id = $id;

        // Mutate `$this->data` key-by-key instead of reassigning it
        // Preserves any existing array references (used in CSRF library)
        foreach (\array_keys($this->data) as $key) {
            if (!\array_key_exists($key, $data)) {
                if (\is_array($this->data[$key])) {
                    $this->data[$key] = [];
                } else {
                    unset($this->data[$key]);
                }
            }
        }

        foreach ($data as $key => $value) {
            $this->data[$key] = $value;
        }

        $this->initial_data = $this->data;
        $this->is_dirty     = false;
        $this->is_destroyed = false;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getPreviousId(): ?string
    {
        return $this->previous_id;
    }

    public function isDirty(): bool
    {
        return $this->is_dirty || $this->data !== $this->initial_data;
    }

    public function isDestroyed(): bool
    {
        return $this->is_destroyed;
    }

    public function regenerate(): void
    {
        if ($this->id !== null) {
            $this->previous_id = $this->id;
        }

        $this->id       = StringHelper::generate(64);
        $this->is_dirty = true;
    }

    public function destroy(): void
    {
        if ($this->id !== null) {
            $this->previous_id = $this->id;
        }

        $this->data         = [];
        $this->initial_data = [];
        $this->id           = null;
        $this->is_destroyed = true;
        $this->is_dirty     = false;
    }

    public function count(): int
    {
        return \count($this->data);
    }

    /**
     * @return \Traversable<string, mixed>
     */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->data);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function &offsetGet(mixed $offset): mixed
    {
        if (!\array_key_exists($offset, $this->data)) {
            $null = null;

            return $null;
        }

        return $this->data[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            throw new \InvalidArgumentException('Session keys must be explicit strings.');
        }

        $this->data[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[$offset]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->data;
    }
}
