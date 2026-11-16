<?php
declare(strict_types=1);

namespace CakeSymfonyMailer\Test\TestCase\Mailer\Transport;

use Cake\Mailer\Mailer;
use Cake\Mailer\Message;
use Cake\Mailer\TransportFactory;
use Cake\TestSuite\TestCase;
use CakeSymfonyMailer\Mailer\Exception\SymfonyMailerException;
use CakeSymfonyMailer\Mailer\Transport\SymfonyMailerTransport;
use CakeSymfonyMailer\Test\Fixtures\RecordingTransport;
use ReflectionMethod;
use Symfony\Component\Mime\Address;

final class SymfonyMailerTransportTest extends TestCase
{
    public function testSendsCakeMimeAndSymfonyEnvelope(): void
    {
        $recording = new RecordingTransport();
        $transport = new SymfonyMailerTransport([], $recording);
        $message = $this->message();

        $result = $transport->send($message);

        self::assertSame('provider-message-id', $result['messageId']);
        self::assertStringContainsString('Subject: Delivery test', $result['headers']);
        self::assertStringContainsString('Content-Type: multipart/', $result['message']);
        self::assertStringContainsString('cid:all-colors-email-mark', $result['message']);
        self::assertStringContainsString('plain body', $result['message']);
        self::assertNotNull($recording->message);
        $serializedMessage = $recording->message->toString();
        self::assertStringContainsString(base64_encode('mark-data'), $serializedMessage);
        self::assertStringContainsString(base64_encode('report-data'), $serializedMessage);

        self::assertNotNull($recording->envelope);
        $envelope = $recording->envelope;
        self::assertSame('bounces@example.com', $envelope->getSender()->getAddress());
        self::assertSame(
            ['to@example.com', 'cc@example.com', 'bcc@example.com'],
            array_map(
                static fn(Address $address): string => $address->getAddress(),
                $envelope->getRecipients(),
            ),
        );
        self::assertStringNotContainsString('Bcc:', $serializedMessage);
    }

    public function testUsesFromWhenReturnPathIsMissing(): void
    {
        $recording = new RecordingTransport();
        $transport = new SymfonyMailerTransport([], $recording);
        $message = (new Message())
            ->setFrom(['from@example.com' => 'From'])
            ->setTo('to@example.com')
            ->setSubject('Subject');

        $transport->send($message);

        self::assertSame('from@example.com', $recording->envelope?->getSender()->getAddress());
    }

    public function testCanOverrideProtectedAddressHook(): void
    {
        $recording = new RecordingTransport();
        $transport = new class ([], $recording) extends SymfonyMailerTransport {
            protected function address(mixed $addresses): Address
            {
                return new Address('override@example.com');
            }
        };

        $transport->send($this->message());

        self::assertSame('override@example.com', $recording->envelope?->getSender()->getAddress());
    }

    public function testWrapsTransportFailureWithoutLeakingDsnOrProviderMessage(): void
    {
        $recording = new RecordingTransport();
        $recording->failureMessage = 'provider secret and smtp://api:key@example.test';

        $transport = new SymfonyMailerTransport([], $recording);

        try {
            $transport->send($this->message());
            self::fail('Expected the transport failure to be wrapped.');
        } catch (SymfonyMailerException $symfonyMailerException) {
            self::assertSame('Symfony Mailer could not accept the email for delivery.', $symfonyMailerException->getMessage());
            self::assertSame($recording->failureMessage, $symfonyMailerException->getPrevious()?->getMessage());
            self::assertStringNotContainsString('smtp://', $symfonyMailerException->getMessage());
        }
    }

    public function testRejectingTransportIsAFailure(): void
    {
        $recording = new RecordingTransport();
        $recording->reject = true;

        $transport = new SymfonyMailerTransport([], $recording);

        $this->expectException(SymfonyMailerException::class);
        $this->expectExceptionMessage('Symfony Mailer rejected the email for delivery.');
        $transport->send($this->message());
    }

    public function testMissingDsnFailsBeforeNetworkActivity(): void
    {
        $transport = new SymfonyMailerTransport();

        $this->expectException(SymfonyMailerException::class);
        $this->expectExceptionMessage('A Symfony Mailer DSN is required.');
        $transport->send($this->message());
    }

    public function testInvalidDsnIsSafe(): void
    {
        $transport = new SymfonyMailerTransport(['dsn' => 'not-a-dsn']);

        $this->expectException(SymfonyMailerException::class);
        $this->expectExceptionMessage('The Symfony Mailer DSN could not be configured.');
        $transport->send($this->message());
    }

    public function testBuildsConfiguredDsnLazily(): void
    {
        $transport = new SymfonyMailerTransport(['dsn' => 'null://null']);

        $result = $transport->send($this->message());

        self::assertNotSame('', $result['messageId']);
    }

    public function testResolvesThroughCakeTransportFactory(): void
    {
        TransportFactory::setConfig('default', [
            'className' => 'CakeSymfonyMailer.SymfonyMailer',
            'dsn' => 'null://null',
        ]);

        try {
            self::assertInstanceOf(SymfonyMailerTransport::class, TransportFactory::get('default'));

            $mailer = new Mailer([
                'transport' => 'default',
                'from' => 'from@example.com',
                'to' => 'to@example.com',
                'subject' => 'CakePHP delivery',
            ]);
            $result = $mailer->deliver('Delivered through CakePHP');

            self::assertStringContainsString('Subject: CakePHP delivery', $result['headers']);
            self::assertStringContainsString('Delivered through CakePHP', $result['message']);
        } finally {
            TransportFactory::drop('default');
        }
    }

    public function testRejectsAnEmptySenderAddressMap(): void
    {
        $this->expectException(SymfonyMailerException::class);
        $this->expectExceptionMessage('The email has no valid sender address.');

        $this->invokeAddress([]);
    }

    public function testRejectsANonStringSenderAddressKey(): void
    {
        $this->expectException(SymfonyMailerException::class);
        $this->expectExceptionMessage('The email has no valid sender address.');

        $this->invokeAddress([0 => 'Invalid']);
    }

    public function testMissingSenderFailsBeforeTransport(): void
    {
        $recording = new RecordingTransport();
        $transport = new SymfonyMailerTransport([], $recording);
        $message = (new Message())
            ->setTo('to@example.com')
            ->setSubject('Subject');

        $this->expectException(SymfonyMailerException::class);
        $this->expectExceptionMessage('The email has no sender address.');
        $transport->send($message);
        self::assertNull($recording->message);
    }

    public function testCakeRecipientValidationRunsBeforeTransport(): void
    {
        $recording = new RecordingTransport();
        $transport = new SymfonyMailerTransport([], $recording);
        $message = (new Message())->setFrom('from@example.com');

        $this->expectExceptionMessage('You must specify at least one recipient.');
        $transport->send($message);
    }

    private function message(): Message
    {
        return (new Message())
            ->setFrom(['from@example.com' => 'From'])
            ->setReturnPath('bounces@example.com')
            ->setTo('to@example.com')
            ->setCc('cc@example.com')
            ->setBcc('bcc@example.com')
            ->setSubject('Delivery test')
            ->setEmailFormat('both')
            ->setBodyText('plain body')
            ->setBodyHtml('<p><img src="cid:all-colors-email-mark"></p>')
            ->setAttachments([
                'mark.png' => [
                    'data' => 'mark-data',
                    'mimetype' => 'image/png',
                    'contentId' => 'all-colors-email-mark',
                ],
                'report.txt' => [
                    'data' => 'report-data',
                    'mimetype' => 'text/plain',
                ],
            ]);
    }

    private function invokeAddress(mixed $addresses): void
    {
        $method = new ReflectionMethod(SymfonyMailerTransport::class, 'address');
        $method->invoke(new SymfonyMailerTransport(), $addresses);
    }
}
