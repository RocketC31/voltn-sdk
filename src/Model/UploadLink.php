<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

use DateTimeImmutable;

/**
 * An upload (deposit) link (`upload_link` structure): a public URL through
 * which anyone holding it can drop files into a folder.
 */
final class UploadLink
{
    private function __construct(
        private readonly int|string $id,
        private readonly string $key,
        private readonly ?string $url,
        private readonly ?string $name,
        private readonly int|string|null $folderId,
        private readonly ?string $folderName,
        private readonly int $flags,
        private readonly ?DateTimeImmutable $expiresAt,
        private readonly bool $valid,
        private readonly ?string $owner,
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
            folderId: DtoHelper::intOrString($data['folder_id'] ?? null),
            folderName: DtoHelper::nullableString($data['folder'] ?? null),
            flags: DtoHelper::nullableInt($data['flags'] ?? null) ?? 0,
            expiresAt: DtoHelper::nullableDate($data['expiration_date'] ?? null),
            valid: DtoHelper::boolOrDefault($data['is_valid'] ?? null, true),
            owner: DtoHelper::nullableString($data['owner'] ?? null),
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

    /** Public URL of the deposit page, to send to the depositors. */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    /** Null when the destination folder no longer exists. */
    public function getFolderId(): int|string|null
    {
        return $this->folderId;
    }

    public function getFolderName(): ?string
    {
        return $this->folderName;
    }

    public function getFlagsMask(): int
    {
        return $this->flags;
    }

    /**
     * @return list<UploadLinkFlag>
     */
    public function getFlags(): array
    {
        return UploadLinkFlag::fromMask($this->flags);
    }

    public function hasFlag(UploadLinkFlag $flag): bool
    {
        return ($this->flags & $flag->value) !== 0;
    }

    public function getExpiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /** False once expired or when the destination folder was deleted. */
    public function isValid(): bool
    {
        return $this->valid;
    }

    public function getOwner(): ?string
    {
        return $this->owner;
    }
}
