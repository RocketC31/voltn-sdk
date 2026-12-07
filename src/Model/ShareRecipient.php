<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * Recipient of a share or upload link sent by email, or allowed to open a
 * share protected by an email code.
 */
final class ShareRecipient
{
    /**
     * @param int|null    $userId links the recipient to their platform account
     * @param string|null $phone  required when the link is protected by an SMS code
     */
    public function __construct(
        public readonly string $email,
        public readonly ?int $userId = null,
        public readonly ?string $phone = null,
    ) {
    }

    /**
     * @return array{email: string, id?: int, phone?: string}
     */
    public function toArray(): array
    {
        $recipient = ['email' => $this->email];

        if ($this->userId !== null) {
            $recipient['id'] = $this->userId;
        }

        if ($this->phone !== null) {
            $recipient['phone'] = $this->phone;
        }

        return $recipient;
    }
}
