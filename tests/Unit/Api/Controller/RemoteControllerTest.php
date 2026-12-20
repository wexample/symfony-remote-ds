<?php

namespace Wexample\SymfonyRemoteDs\Tests\Unit\Api\Controller;

use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Wexample\PhpRemote\Class\RemoteRegistry;
use Wexample\PhpRemote\Class\RemoteReporter;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\SymfonyRemoteDs\Api\Controller\RemoteController;
use Wexample\SymfonyRemoteDs\Tests\Fixtures\FixedRemote;

class RemoteControllerTest extends TestCase
{
    private RemoteRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new RemoteRegistry([
            new FixedRemote('billing', RemoteStatus::up()),
            new FixedRemote('mailer', RemoteStatus::unconfigured('Missing: base_url.')),
        ]);
    }

    public function testACheckAnswersTheStatusInTheEnvelope(): void
    {
        $envelope = $this->call('billing');

        $this->assertSame('success', $envelope['type']);
        $this->assertSame('billing', $envelope['data']['key']);
        $this->assertSame('Billing', $envelope['data']['label']);
        $this->assertSame('up', $envelope['data']['state']);
        $this->assertIsFloat($envelope['data']['latency']);
    }

    public function testAnUnconfiguredRemoteSaysWhatIsMissing(): void
    {
        $envelope = $this->call('mailer');

        $this->assertSame('unconfigured', $envelope['data']['state']);
        $this->assertSame('Missing: base_url.', $envelope['data']['message']);
    }

    public function testLookingAtARemoteThatIsDownTellsNobody(): void
    {
        $dispatcher = new class () implements EventDispatcherInterface {
            /** @var list<object> */
            public array $events = [];

            public function dispatch(object $event): object
            {
                $this->events[] = $event;

                return $event;
            }
        };
        $this->registry = new RemoteRegistry([new FixedRemote('billing', RemoteStatus::down('No answer.'))], new RemoteReporter($dispatcher));

        $envelope = $this->call('billing');

        $this->assertSame('down', $envelope['data']['state']);
        $this->assertSame('No answer.', $envelope['data']['message']);
        // The registry's own check would have reported it, and the page opened an incident.
        $this->assertSame([], $dispatcher->events);
    }

    public function testAnUnknownRemoteIsAnError(): void
    {
        $this->assertSame('error', $this->call('missing')['type']);
    }

    private function call(string $key): array
    {
        $response = (new RemoteController())->check($key, $this->registry);

        return json_decode((string) $response->toJsonResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
