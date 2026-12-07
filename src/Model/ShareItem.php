<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * A file or folder shared by a link (`share_content` structure). Build the
 * items of a new share with {@see self::file()} and {@see self::folder()}.
 */
final class ShareItem
{
    private function __construct(
        private readonly int|string $id,
        private readonly ShareItemType $type,
        private readonly ?string $guid,
        private readonly ?string $name,
    ) {
    }

    /**
     * A file, by numeric id (a frozen version) and/or GUID (always the latest version).
     */
    public static function file(int|string $id, ?string $guid = null): self
    {
        return new self($id, ShareItemType::File, $guid, null);
    }

    public static function folder(int|string $id): self
    {
        return new self($id, ShareItemType::Folder, null, null);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = ShareItemType::tryFrom(DtoHelper::nullableInt($data['entity_type'] ?? $data['type'] ?? null) ?? -1);

        return new self(
            id: DtoHelper::intOrString($data['id'] ?? null) ?? 0,
            type: $type ?? (isset($data['guid']) ? ShareItemType::File : ShareItemType::Folder),
            guid: DtoHelper::nullableString($data['guid'] ?? null),
            name: DtoHelper::nullableString($data['name'] ?? null),
        );
    }

    /**
     * Request shape of an item in `roots`.
     *
     * @return array{id: int|string, type: int, guid?: string}
     */
    public function toArray(): array
    {
        $item = ['id' => $this->id, 'type' => $this->type->value];

        if ($this->guid !== null) {
            $item['guid'] = $this->guid;
        }

        return $item;
    }

    public function getId(): int|string
    {
        return $this->id;
    }

    public function getType(): ShareItemType
    {
        return $this->type;
    }

    public function getGuid(): ?string
    {
        return $this->guid;
    }

    public function getName(): ?string
    {
        return $this->name;
    }
}
