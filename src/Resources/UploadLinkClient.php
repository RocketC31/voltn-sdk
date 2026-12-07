<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Resources;

use DateTimeInterface;
use InvalidArgumentException;
use RocketC31\Voltn\Http\HttpTransport;
use RocketC31\Voltn\Model\Page;
use RocketC31\Voltn\Model\ShareRecipient;
use RocketC31\Voltn\Model\UploadLink;
use RocketC31\Voltn\Model\UploadLinkEmail;
use RocketC31\Voltn\Model\UploadLinkFlag;

/**
 * `$client->uploadLinks()`: let people drop files into a folder through a
 * public link (`/ulink`), or have Voltn email the invitation (`/ulink/email`).
 */
final class UploadLinkClient
{
    public function __construct(
        private readonly HttpTransport $transport,
    ) {
    }

    public function get(int|string $uploadLinkId): UploadLink
    {
        $data = $this->transport->sendForJson('GET', sprintf('/ulink/%s', rawurlencode((string) $uploadLinkId)));

        return UploadLink::fromArray($data ?? []);
    }

    public function getByKey(string $key): UploadLink
    {
        $data = $this->transport->sendForJson('GET', sprintf('/ulink/key/%s', rawurlencode($key)));

        return UploadLink::fromArray($data ?? []);
    }

    /**
     * @return Page<UploadLink>
     */
    public function list(int $offset = 0, int $limit = 30): Page
    {
        $data = $this->transport->sendForJson('GET', '/ulinks', ['offset_start' => $offset, 'nb_objects' => $limit]);

        return Page::fromArray($data, static fn (array $item): UploadLink => UploadLink::fromArray($item));
    }

    /**
     * Create an upload link to `$folderId`.
     *
     * @param list<UploadLinkFlag> $flags {@see UploadLinkFlag::Password} is added when a password is given
     */
    public function create(
        int|string $folderId,
        ?string $name = null,
        ?DateTimeInterface $expiresAt = null,
        array $flags = [],
        ?string $password = null,
        ?string $key = null,
    ): UploadLink {
        $body = ['folder_id' => $folderId] + self::changesBody($name, $expiresAt, self::flagsMask($flags, $password), $password);

        if ($key !== null) {
            $body['key'] = $key;
        }

        $data = $this->transport->sendForJson('POST', '/ulink', null, $body);

        return UploadLink::fromArray($data ?? []);
    }

    /**
     * Change an upload link. Null arguments are left unchanged.
     *
     * @param list<UploadLinkFlag>|null $flags
     */
    public function update(
        int|string $uploadLinkId,
        int|string|null $folderId = null,
        ?string $name = null,
        ?DateTimeInterface $expiresAt = null,
        ?array $flags = null,
        ?string $password = null,
    ): UploadLink {
        $body = self::changesBody($name, $expiresAt, $flags === null ? null : self::flagsMask($flags, $password), $password);

        if ($folderId !== null) {
            $body['folder_id'] = $folderId;
        }

        $data = $this->transport->sendForJson('PUT', sprintf('/ulink/%s', rawurlencode((string) $uploadLinkId)), null, $body);

        return UploadLink::fromArray($data ?? []);
    }

    public function delete(int|string $uploadLinkId): void
    {
        $this->transport->sendForJson('DELETE', sprintf('/ulink/%s', rawurlencode((string) $uploadLinkId)));
    }

    public function getEmail(int|string $uploadLinkEmailId): UploadLinkEmail
    {
        $data = $this->transport->sendForJson('GET', sprintf('/ulink/email/%s', rawurlencode((string) $uploadLinkEmailId)));

        return UploadLinkEmail::fromArray($data ?? []);
    }

    /**
     * @return Page<UploadLinkEmail>
     */
    public function listEmails(int $offset = 0, int $limit = 30, ?string $search = null): Page
    {
        $query = ['offset_start' => $offset, 'nb_objects' => $limit];

        if ($search !== null && $search !== '') {
            $query['search'] = $search;
        }

        $data = $this->transport->sendForJson('GET', '/ulinks/emails', $query);

        return Page::fromArray($data, static fn (array $item): UploadLinkEmail => UploadLinkEmail::fromArray($item));
    }

    /**
     * Invite recipients by email to drop files into `$folderId`. Each
     * recipient's files land in a subfolder named after their email.
     *
     * @param list<ShareRecipient> $recipients at least one
     * @param list<UploadLinkFlag> $flags
     */
    public function sendByEmail(
        int|string $folderId,
        array $recipients,
        string $subject,
        string $message,
        ?string $name = null,
        ?DateTimeInterface $expiresAt = null,
        array $flags = [],
        ?string $password = null,
        ?string $key = null,
    ): UploadLinkEmail {
        if ($recipients === []) {
            throw new InvalidArgumentException('An upload link sent by email needs at least one recipient.');
        }

        $body = ['folder_id' => $folderId] + self::changesBody($name, $expiresAt, self::flagsMask($flags, $password), $password) + [
            'object' => $subject,
            'content' => $message,
            'recipients' => array_map(static fn (ShareRecipient $recipient): array => $recipient->toArray(), $recipients),
        ];

        if ($key !== null) {
            $body['key'] = $key;
        }

        $data = $this->transport->sendForJson('POST', '/ulink/email', null, $body);

        return UploadLinkEmail::fromArray($data ?? []);
    }

    /**
     * Change an upload link sent by email (and its attached upload link).
     * Null arguments are left unchanged.
     *
     * @param list<UploadLinkFlag>|null $flags
     */
    public function updateEmail(
        int|string $uploadLinkEmailId,
        int|string|null $folderId = null,
        ?string $name = null,
        ?DateTimeInterface $expiresAt = null,
        ?array $flags = null,
        ?string $password = null,
    ): UploadLinkEmail {
        $body = self::changesBody($name, $expiresAt, $flags === null ? null : self::flagsMask($flags, $password), $password);

        if ($folderId !== null) {
            $body['folder_id'] = $folderId;
        }

        $data = $this->transport->sendForJson('PUT', sprintf('/ulink/email/%s', rawurlencode((string) $uploadLinkEmailId)), null, $body);

        return UploadLinkEmail::fromArray($data ?? []);
    }

    public function deleteEmail(int|string $uploadLinkEmailId): void
    {
        $this->transport->sendForJson('DELETE', sprintf('/ulink/email/%s', rawurlencode((string) $uploadLinkEmailId)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function changesBody(?string $name, ?DateTimeInterface $expiresAt, ?int $flags, ?string $password): array
    {
        return array_filter([
            'name' => $name,
            'expiration_date' => $expiresAt?->format(DateTimeInterface::ATOM),
            'flags' => $flags,
            'password' => $password,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param list<UploadLinkFlag> $flags
     */
    private static function flagsMask(array $flags, ?string $password): int
    {
        if ($password !== null) {
            $flags[] = UploadLinkFlag::Password;
        }

        return UploadLinkFlag::mask($flags);
    }
}
