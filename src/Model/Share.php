<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

use DateTimeImmutable;

/**
 * A share link (`share` structure): a public URL giving access to files
 * and/or folders, optionally protected and with an expiration date.
 */
final class Share
{
    /**
     * @param list<ShareItem> $items
     */
    private function __construct(
        private readonly int|string $id,
        private readonly string $key,
        private readonly ?string $url,
        private readonly ?string $name,
        private readonly int $flags,
        private readonly ?DateTimeImmutable $expiresAt,
        private readonly ?DateTimeImmutable $createdAt,
        private readonly ?string $owner,
        private readonly int|string|null $ownerId,
        private readonly array $items,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: DtoHelper::intOrString($data['id'] ?? null) ?? 0,
            key: DtoHelper::nullableString($data['key'] ?? null) ?? '',
            url: DtoHelper::nullableString($data['url'] ?? null),
            name: DtoHelper::nullableString($data['name'] ?? null),
            flags: DtoHelper::nullableInt($data['flags'] ?? null) ?? 0,
            expiresAt: DtoHelper::nullableDate($data['expiration_date'] ?? null),
            createdAt: DtoHelper::nullableDate($data['creation_date'] ?? null),
            owner: DtoHelper::nullableString($data['owner'] ?? null),
            ownerId: DtoHelper::intOrString($data['owner_id'] ?? null),
            items: array_map(
                static fn (mixed $item): ShareItem => ShareItem::fromArray(is_array($item) ? $item : []),
                DtoHelper::arrayOrEmpty($data['roots'] ?? null),
            ),
        );
    }

    public function getId(): int|string
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    /** Public URL of the share, to send to its recipients. */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getFlagsMask(): int
    {
        return $this->flags;
    }

    /**
     * @return list<ShareFlag>
     */
    public function getFlags(): array
    {
        return ShareFlag::fromMask($this->flags);
    }

    public function hasFlag(ShareFlag $flag): bool
    {
        return ($this->flags & $flag->value) !== 0;
    }

    /** Once expired the link still exists but no longer gives access. */
    public function getExpiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isExpired(?DateTimeImmutable $now = null): bool
    {
        return $this->expiresAt !== null && $this->expiresAt <= ($now ?? new DateTimeImmutable());
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getOwner(): ?string
    {
        return $this->owner;
    }

    public function getOwnerId(): int|string|null
    {
        return $this->ownerId;
    }

    /**
     * @return list<ShareItem>
     */
    public function getItems(): array
    {
        return $this->items;
    }
}
