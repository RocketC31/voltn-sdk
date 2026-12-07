<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

use DateTimeImmutable;

/**
 * An upload link sent by email by Voltn (`upload_link_email` structure).
 * Files dropped by each recipient land in a subfolder named after their email.
 */
final class UploadLinkEmail
{
    /**
     * @param list<string> $recipients
     */
    private function __construct(
        private readonly int|string $id,
        private readonly int|string|null $uploadLinkId,
        private readonly int|string|null $folderId,
        private readonly ?string $subject,
        private readonly ?string $message,
        private readonly ?DateTimeImmutable $createdAt,
        private readonly array $recipients,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: DtoHelper::intOrString($data['id'] ?? null) ?? 0,
            uploadLinkId: DtoHelper::intOrString($data['ulink_id'] ?? null),
            folderId: DtoHelper::intOrString($data['folder_id'] ?? null),
            subject: DtoHelper::nullableString($data['object'] ?? null),
            message: DtoHelper::nullableString($data['content'] ?? null),
            createdAt: DtoHelper::nullableDate($data['creation_date'] ?? null),
            recipients: RecipientList::emails($data['recipients'] ?? null),
        );
    }

    public function getId(): int|string
    {
        return $this->id;
    }

    public function getUploadLinkId(): int|string|null
    {
        return $this->uploadLinkId;
    }

    public function getFolderId(): int|string|null
    {
        return $this->folderId;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return list<string>
     */
    public function getRecipients(): array
    {
        return $this->recipients;
    }
}
