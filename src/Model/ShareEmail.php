<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

use DateTimeImmutable;

/**
 * A share sent by email by Voltn (`share_email` structure). Each recipient
 * gets their own key; the attached share link is read with `getShareId()`.
 */
final class ShareEmail
{
    /**
     * @param list<string> $recipients
     */
    private function __construct(
        private readonly int|string $id,
        private readonly int|string|null $shareId,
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
            shareId: DtoHelper::intOrString($data['share_id'] ?? null),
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

    public function getShareId(): int|string|null
    {
        return $this->shareId;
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
