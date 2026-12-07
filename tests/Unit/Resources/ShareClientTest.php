<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Tests\Unit\Resources;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RocketC31\Voltn\Exception\NotFoundException;
use RocketC31\Voltn\Http\HttpTransport;
use RocketC31\Voltn\Model\ShareFlag;
use RocketC31\Voltn\Model\ShareItem;
use RocketC31\Voltn\Model\ShareItemType;
use RocketC31\Voltn\Model\ShareRecipient;
use RocketC31\Voltn\Resources\ShareClient;
use RocketC31\Voltn\Tests\Support\MockTransportFactory;

final class ShareClientTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__ . '/../../Fixtures/Shares';

    private function makeClient(MockTransportFactory $factory): ShareClient
    {
        return new ShareClient(new HttpTransport(
            $factory->getClient(),
            $factory->getRequestFactory(),
            $factory->getStreamFactory(),
            'https://tenant.example.test/api',
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private static function jsonBody(?RequestInterface $request): array
    {
        self::assertNotNull($request);

        return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testCreateSendsItemsExpirationAndDefaultFlags(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share.json', 201);

        $share = $this->makeClient($factory)->create(
            [ShareItem::file(3785, '6a743332-cb19-406e-91b4-6988aa0c9720'), ShareItem::folder(130)],
            name: 'Rapport novembre',
            expiresAt: new DateTimeImmutable('2026-12-22T10:00:00+01:00'),
        );

        $request = $factory->getLastRequest();
        self::assertSame('POST', $request?->getMethod());
        self::assertSame('https://tenant.example.test/api/share', (string) $request?->getUri());
        self::assertSame([
            'name' => 'Rapport novembre',
            'expiration_date' => '2026-12-22T10:00:00+01:00',
            'flags' => 4,
            'roots' => [
                ['id' => 3785, 'type' => 1, 'guid' => '6a743332-cb19-406e-91b4-6988aa0c9720'],
                ['id' => 130, 'type' => 0],
            ],
        ], self::jsonBody($request));

        self::assertSame(4559, $share->getId());
        self::assertSame('https://plateforme.voltn.app/share/0VP5YMQcqjj5', $share->getUrl());
        self::assertSame([ShareFlag::PreviewAndDownload, ShareFlag::Password], $share->getFlags());
        self::assertSame('2026-12-22T10:00:00+01:00', $share->getExpiresAt()?->format(DATE_ATOM));
        self::assertTrue($share->isExpired(new DateTimeImmutable('2026-12-23')));
        self::assertFalse($share->isExpired(new DateTimeImmutable('2026-12-08')));
        self::assertCount(2, $share->getItems());
        self::assertSame(ShareItemType::File, $share->getItems()[0]->getType());
        self::assertSame('Rapport.pdf', $share->getItems()[0]->getName());
        self::assertSame(ShareItemType::Folder, $share->getItems()[1]->getType());
    }

    public function testCreateWithPasswordAddsPasswordFlagAndRecipients(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share.json', 201);

        $this->makeClient($factory)->create(
            [ShareItem::file(3785)],
            flags: [ShareFlag::PreviewOnly, ShareFlag::EmailCode],
            password: 's3cret',
            recipients: [new ShareRecipient('client@example.test', phone: '0102030405')],
            key: 'rapport-novembre',
        );

        $body = self::jsonBody($factory->getLastRequest());
        self::assertSame(2 | 512 | 16, $body['flags']);
        self::assertSame('s3cret', $body['password']);
        self::assertSame('rapport-novembre', $body['key']);
        self::assertSame([['email' => 'client@example.test', 'phone' => '0102030405']], $body['recipients']);
    }

    public function testCreateRejectsEmptyItems(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeClient(new MockTransportFactory())->create([]);
    }

    public function testUpdateSendsOnlyGivenFields(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share.json');

        $this->makeClient($factory)->update(4559, expiresAt: new DateTimeImmutable('2027-01-01T00:00:00+00:00'));

        $request = $factory->getLastRequest();
        self::assertSame('PUT', $request?->getMethod());
        self::assertSame('https://tenant.example.test/api/share/4559', (string) $request?->getUri());
        self::assertSame(['expiration_date' => '2027-01-01T00:00:00+00:00'], self::jsonBody($request));
    }

    public function testGetByKeyAndNotFound(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share.json');
        $factory->queueJson(404, ['message' => 'Not found']);
        $client = $this->makeClient($factory);

        self::assertSame('0VP5YMQcqjj5', $client->getByKey('0VP5YMQcqjj5')->getKey());
        self::assertSame('https://tenant.example.test/api/share/key/0VP5YMQcqjj5', (string) $factory->getLastRequest()?->getUri());

        $this->expectException(NotFoundException::class);
        $client->get(999);
    }

    public function testListIsPaginated(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/shares_list.json');

        $page = $this->makeClient($factory)->list(0, 2, 'rapport');

        self::assertSame(
            'https://tenant.example.test/api/shares?offset_start=0&nb_objects=2&search=rapport',
            (string) $factory->getLastRequest()?->getUri(),
        );
        self::assertCount(2, $page->getItems());
        self::assertSame(3, $page->getTotal());
        self::assertTrue($page->hasMore());
        self::assertSame('def', $page->getItems()[1]->getKey());
    }

    public function testDelete(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueResponse(204);

        $this->makeClient($factory)->delete(4559);

        $request = $factory->getLastRequest();
        self::assertSame('DELETE', $request?->getMethod());
        self::assertSame('https://tenant.example.test/api/share/4559', (string) $request?->getUri());
    }

    public function testSendByEmail(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share_email.json');

        $sent = $this->makeClient($factory)->sendByEmail(
            [ShareItem::file(3785)],
            [new ShareRecipient('client@example.test')],
            'Votre rapport',
            'Bonjour, ci joint un partage par email.',
            expiresAt: new DateTimeImmutable('2026-12-22T10:00:00+01:00'),
        );

        $request = $factory->getLastRequest();
        self::assertSame('https://tenant.example.test/api/share/email', (string) $request?->getUri());
        $body = self::jsonBody($request);
        self::assertSame('Votre rapport', $body['object']);
        self::assertSame('Bonjour, ci joint un partage par email.', $body['content']);
        self::assertSame([['email' => 'client@example.test']], $body['recipients']);
        self::assertSame([['id' => 3785, 'type' => 1]], $body['roots']);

        self::assertSame(7, $sent->getId());
        self::assertSame(13, $sent->getShareId());
        self::assertSame(['client@example.test', 'autre@example.test'], $sent->getRecipients());
    }

    public function testSendByEmailRejectsNoRecipient(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeClient(new MockTransportFactory())->sendByEmail([ShareItem::file(1)], [], 'Objet', 'Message');
    }

    public function testEmailReadUpdateAndDelete(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share_email.json');
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/share_email.json');
        $factory->queueJson(200, []);
        $client = $this->makeClient($factory);

        self::assertSame('Votre rapport', $client->getEmail(7)->getSubject());
        self::assertSame('https://tenant.example.test/api/share/email/7', (string) $factory->getLastRequest()?->getUri());

        $client->updateEmail(7, flags: [ShareFlag::PreviewOnly]);
        self::assertSame('PUT', $factory->getLastRequest()?->getMethod());
        self::assertSame(['flags' => 2], self::jsonBody($factory->getLastRequest()));

        $client->deleteEmail(7);
        self::assertSame('DELETE', $factory->getLastRequest()?->getMethod());
    }
}
