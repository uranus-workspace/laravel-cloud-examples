<?php

namespace App\Tests;

use App\Message\GenerateReport;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class ReportTest extends WebTestCase
{
    public function test_a_report_request_is_queued_not_built_in_the_request(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $tool = new SchemaTool($em);
        $tool->dropSchema($em->getMetadataFactory()->getAllMetadata());
        $tool->createSchema($em->getMetadataFactory()->getAllMetadata());

        $client->request('POST', '/reports');

        self::assertResponseStatusCodeSame(202);
        self::assertSame('queued', json_decode($client->getResponse()->getContent(), true)['status']);

        /** @var InMemoryTransport $transport */
        $transport = static::getContainer()->get('messenger.transport.cloud');
        self::assertCount(1, $transport->getSent());
        self::assertInstanceOf(GenerateReport::class, $transport->getSent()[0]->getMessage());
    }
}
