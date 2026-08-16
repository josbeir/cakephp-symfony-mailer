<?php
declare(strict_types=1);

namespace CakeSymfonyMailer\Test\Fixtures;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

final class RecordingTransport implements TransportInterface
{
    public ?RawMessage $message = null;

    public ?Envelope $envelope = null;

    public bool $reject = false;

    public ?string $failureMessage = null;

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $this->message = $message;
        $this->envelope = $envelope;

        if ($this->failureMessage !== null) {
            throw new TransportException($this->failureMessage);
        }

        if ($this->reject) {
            return null;
        }

        $sent = new SentMessage($message, $envelope ?? Envelope::create($message));
        $sent->setMessageId('provider-message-id');

        return $sent;
    }

    public function __toString(): string
    {
        return 'recording://transport';
    }
}
