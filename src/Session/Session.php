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

    private const SESSION_ID_LENGTH = 64;

    /**
     * @param array<string, mixed> $data
     */
    public function hydrate(?string $id, array $data): void
    {
        $this->id = $id;

        // Mutate `$this->data` key-by-key to preserve existing array references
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

        $this->initial_data = self::cloneArray($this->data);
        $this->is_dirty     = false;
        $this->is_destroyed = false;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function cloneArray(array $data): array
    {
        $copy = [];
        foreach ($data as $key => $value) {
            $copy[$key] = \is_array($value) ? self::cloneArray($value) : $value;
        }

        return $copy;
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
        if ($this->is_dirty) {
            return true;
        }

        $current_data = \array_filter($this->data, static fn (mixed $v): bool => $v !== null);
        $initial_data = \array_filter($this->initial_data, static fn (mixed $v): bool => $v !== null);

        return $current_data !== $initial_data;
    }

    public function isDestroyed(): bool
    {
        return $this->is_destroyed;
    }

    public function regenerate(): void
    {
        if ($this->id !== null) {
            $this->previous_id ??= $this->id;
        }

        $this->id           = self::generateId();
        $this->is_dirty     = true;
        $this->is_destroyed = false;
    }

    public function destroy(): void
    {
        if ($this->id !== null) {
            $this->previous_id ??= $this->id;
        }

        $this->data         = [];
        $this->initial_data = [];
        $this->id           = null;
        $this->is_destroyed = true;
        $this->is_dirty     = false;
    }

    public function count(): int
    {
        return \count($this->all());
    }

    /**
     * @return \Traversable<string, mixed>
     */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->all());
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function &offsetGet(mixed $offset): mixed
    {
        if (!\array_key_exists($offset, $this->data)) {
            $this->data[$offset] = null;
        }

        $this->is_destroyed = false;

        return $this->data[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            throw new \InvalidArgumentException('Session keys must be explicit strings.');
        }

        $this->data[$offset] = $value;
        $this->is_destroyed  = false;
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
        return $this->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return \array_filter($this->data, static fn (mixed $v): bool => $v !== null);
    }

    public static function generateId(): string
    {
        return StringHelper::generate(
            length: self::SESSION_ID_LENGTH,
            keyspace: '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
        );
    }

    public static function isValidId(string $id): bool
    {
        return (\strlen($id) === self::SESSION_ID_LENGTH) && \ctype_alnum($id);
    }
}
