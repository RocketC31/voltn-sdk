<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Tests\Unit\Resources;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RocketC31\Voltn\Http\HttpTransport;
use RocketC31\Voltn\Model\ShareRecipient;
use RocketC31\Voltn\Model\UploadLinkFlag;
use RocketC31\Voltn\Resources\UploadLinkClient;
use RocketC31\Voltn\Tests\Support\MockTransportFactory;

final class UploadLinkClientTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__ . '/../../Fixtures/UploadLinks';

    private function makeClient(MockTransportFactory $factory): UploadLinkClient
    {
        return new UploadLinkClient(new HttpTransport(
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

    public function testCreate(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/upload_link.json', 201);

        $link = $this->makeClient($factory)->create(
            130,
            name: 'Pièces du dossier',
            expiresAt: new DateTimeImmutable('2026-12-31T23:59:59+01:00'),
            flags: [UploadLinkFlag::DepositReceipt],
            password: 's3cret',
        );

        $request = $factory->getLastRequest();
        self::assertSame('POST', $request?->getMethod());
        self::assertSame('https://tenant.example.test/api/ulink', (string) $request?->getUri());
        self::assertSame([
            'folder_id' => 130,
            'name' => 'Pièces du dossier',
            'expiration_date' => '2026-12-31T23:59:59+01:00',
            'flags' => 5,
            'password' => 's3cret',
        ], self::jsonBody($request));

        self::assertSame(47, $link->getId());
        self::assertSame('https://plateforme.voltn.app/ulink/emMC3e7v0IkI', $link->getUrl());
        self::assertSame(130, $link->getFolderId());
        self::assertSame('Dépôt externe', $link->getFolderName());
        self::assertTrue($link->isValid());
        self::assertTrue($link->hasFlag(UploadLinkFlag::Password));
        self::assertSame([UploadLinkFlag::Password, UploadLinkFlag::DepositReceipt], $link->getFlags());
    }

    public function testUpdateGetListAndDelete(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/upload_link.json');
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/upload_link.json');
        $factory->queueJson(200, ['offset_start' => 0, 'nb_objects' => 30, 'nb_total_objects' => 1, 'objects' => [['id' => 47, 'key' => 'emMC3e7v0IkI']]]);
        $factory->queueResponse(204);
        $client = $this->makeClient($factory);

        $client->update(47, folderId: 131, name: 'Nouveau nom');
        self::assertSame('https://tenant.example.test/api/ulink/47', (string) $factory->getLastRequest()?->getUri());
        self::assertSame(['name' => 'Nouveau nom', 'folder_id' => 131], self::jsonBody($factory->getLastRequest()));

        self::assertSame('emMC3e7v0IkI', $client->getByKey('emMC3e7v0IkI')->getKey());
        self::assertSame('https://tenant.example.test/api/ulink/key/emMC3e7v0IkI', (string) $factory->getLastRequest()?->getUri());

        $page = $client->list();
        self::assertSame('https://tenant.example.test/api/ulinks?offset_start=0&nb_objects=30', (string) $factory->getLastRequest()?->getUri());
        self::assertFalse($page->hasMore());
        self::assertSame(47, $page->getItems()[0]->getId());

        $client->delete(47);
        self::assertSame('DELETE', $factory->getLastRequest()?->getMethod());
    }

    public function testSendByEmail(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/upload_link_email.json');

        $sent = $this->makeClient($factory)->sendByEmail(
            130,
            [new ShareRecipient('client@example.test')],
            'Déposez vos pièces',
            'Bonjour, merci de déposer vos pièces.',
        );

        $request = $factory->getLastRequest();
        self::assertSame('https://tenant.example.test/api/ulink/email', (string) $request?->getUri());
        self::assertSame([
            'folder_id' => 130,
            'flags' => 0,
            'object' => 'Déposez vos pièces',
            'content' => 'Bonjour, merci de déposer vos pièces.',
            'recipients' => [['email' => 'client@example.test']],
        ], self::jsonBody($request));

        self::assertSame(47, $sent->getUploadLinkId());
        self::assertSame(130, $sent->getFolderId());
        self::assertSame(['client@example.test'], $sent->getRecipients());
    }

    public function testSendByEmailRejectsNoRecipient(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeClient(new MockTransportFactory())->sendByEmail(130, [], 'Objet', 'Message');
    }

    public function testEmailReadUpdateListAndDelete(): void
    {
        $factory = new MockTransportFactory();
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/upload_link_email.json');
        $factory->queueJsonFixture(self::FIXTURES_DIR . '/upload_link_email.json');
        $factory->queueJson(200, ['offset_start' => 0, 'nb_total_objects' => 0, 'objects' => []]);
        $factory->queueJson(200, []);
        $client = $this->makeClient($factory);

        self::assertSame('Déposez vos pièces', $client->getEmail(9)->getSubject());
        self::assertSame('https://tenant.example.test/api/ulink/email/9', (string) $factory->getLastRequest()?->getUri());

        $client->updateEmail(9, expiresAt: new DateTimeImmutable('2027-01-01T00:00:00+00:00'));
        self::assertSame(['expiration_date' => '2027-01-01T00:00:00+00:00'], self::jsonBody($factory->getLastRequest()));

        self::assertSame([], $client->listEmails(search: 'pièces')->getItems());
        self::assertStringContainsString('/ulinks/emails?offset_start=0&nb_objects=30&search=', (string) $factory->getLastRequest()?->getUri());

        $client->deleteEmail(9);
        self::assertSame('DELETE', $factory->getLastRequest()?->getMethod());
    }
}
