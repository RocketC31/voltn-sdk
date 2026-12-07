<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * One page of a paginated listing (`offset_start`, `nb_objects`,
 * `nb_total_objects`, `objects`).
 *
 * @template T
 */
final class Page
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        private readonly array $items,
        private readonly int $offset,
        private readonly int $total,
    ) {
    }

    /**
     * @template U
     *
     * @param array<string, mixed>|null    $data
     * @param callable(array<string, mixed>): U $map
     *
     * @return self<U>
     */
    public static function fromArray(?array $data, callable $map): self
    {
        $items = array_map(
            static fn (mixed $item): mixed => $map(is_array($item) ? $item : []),
            DtoHelper::arrayOrEmpty($data['objects'] ?? null),
        );

        return new self(
            items: $items,
            offset: DtoHelper::nullableInt($data['offset_start'] ?? null) ?? 0,
            total: DtoHelper::nullableInt($data['nb_total_objects'] ?? null) ?? count($items),
        );
    }

    /**
     * @return list<T>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function hasMore(): bool
    {
        return $this->offset + count($this->items) < $this->total;
    }
}
