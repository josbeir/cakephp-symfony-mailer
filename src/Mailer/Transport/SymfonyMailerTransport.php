<?php
declare(strict_types=1);

namespace CakeSymfonyMailer\Mailer\Transport;

use Cake\Mailer\AbstractTransport;
use Cake\Mailer\Message;
use CakeSymfonyMailer\Mailer\Exception\SymfonyMailerException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\RawMessage;
use Throwable;

/**
 * Send CakePHP messages through any Symfony Mailer transport.
 *
 * CakePHP owns MIME rendering while Symfony Mailer owns provider delivery. This
 * keeps inline attachments, multipart alternatives, and Cake's headers intact.
 */
class SymfonyMailerTransport extends AbstractTransport
{
    /**
     * @var array<string, mixed>
     */
    protected array $_defaultConfig = [
        'dsn' => null,
    ];

    protected ?TransportInterface $transport;

    /**
     * @param array<string, mixed> $config Transport configuration.
     * @param \Symfony\Component\Mailer\Transport\TransportInterface|null $transport Optional transport for tests or programmatic use.
     */
    public function __construct(array $config = [], ?TransportInterface $transport = null)
    {
        parent::__construct($config);
        $this->transport = $transport;
    }

    /**
     * Deliver a CakePHP message through Symfony Mailer.
     *
     * @param \Cake\Mailer\Message $message Message to deliver.
     * @return array{headers: string, message: string, messageId: string}
     */
    public function send(Message $message): array
    {
        $this->checkRecipient($message);

        $headers = $this->headers($message);
        $body = $message->getBodyString();
        $rawMessage = new RawMessage($headers . "\r\n\r\n" . $body);
        $envelope = $this->envelope($message);
        $transport = $this->transport();

        try {
            $sentMessage = $transport->send($rawMessage, $envelope);
        } catch (Throwable $throwable) {
            throw SymfonyMailerException::fromThrowable(
                'Symfony Mailer could not accept the email for delivery.',
                $throwable,
            );
        }

        if (!$sentMessage instanceof SentMessage) {
            throw new SymfonyMailerException('Symfony Mailer rejected the email for delivery.');
        }

        return $this->result($headers, $body, $message, $sentMessage);
    }

    /**
     * Build the RFC-compliant headers Cake's SMTP transport would submit.
     * Bcc is intentionally omitted because it is represented by the envelope.
     *
     * @param \Cake\Mailer\Message $message Cake message.
     */
    protected function headers(Message $message): string
    {
        return $message->getHeadersString(
            [
                'from',
                'sender',
                'replyTo',
                'readReceipt',
                'to',
                'cc',
                'subject',
                'returnPath',
            ],
            "\r\n",
            static fn(string $value): string => str_replace(["\r", "\n"], '', $value),
        );
    }

    /**
     * Build the SMTP envelope independently of the MIME headers.
     *
     * @param \Cake\Mailer\Message $message Cake message.
     */
    protected function envelope(Message $message): Envelope
    {
        $from = $message->getFrom();
        if ($from === []) {
            throw new SymfonyMailerException('The email has no sender address.');
        }

        $returnPath = $message->getReturnPath();
        $sender = $this->address($returnPath !== [] ? $returnPath : $from);
        $recipients = [];
        foreach ([$message->getTo(), $message->getCc(), $message->getBcc()] as $addresses) {
            foreach ($addresses as $email => $name) {
                $recipientName = is_string($name) ? $name : '';
                $recipients[] = new Address((string)$email, $recipientName);
            }
        }

        return new Envelope($sender, $recipients);
    }

    /**
     * Get the first address from a Cake address map.
     *
     * @param mixed $addresses Address map.
     */
    protected function address(mixed $addresses): Address
    {
        if (!is_array($addresses) || $addresses === []) {
            throw new SymfonyMailerException('The email has no valid sender address.');
        }

        $emailKey = array_key_first($addresses);
        if (!is_string($emailKey) || $emailKey === '') {
            throw new SymfonyMailerException('The email has no valid sender address.');
        }

        $email = $emailKey;
        $value = $addresses[$email];
        $name = is_string($value) ? $value : $email;

        if ($name === $email) {
            return new Address($email);
        }

        return new Address($email, $name);
    }

    /** Lazily construct the configured Symfony transport. */
    protected function transport(): TransportInterface
    {
        if ($this->transport instanceof TransportInterface) {
            return $this->transport;
        }

        $dsn = $this->getConfig('dsn');
        if (!is_string($dsn) || trim($dsn) === '') {
            throw new SymfonyMailerException('A Symfony Mailer DSN is required.');
        }

        try {
            $this->transport = Transport::fromDsn($dsn);
        } catch (Throwable $throwable) {
            throw SymfonyMailerException::fromThrowable(
                'The Symfony Mailer DSN could not be configured.',
                $throwable,
            );
        }

        return $this->transport;
    }

    /**
     * @param string $headers Serialized headers.
     * @param string $body Serialized body.
     * @param \Cake\Mailer\Message $message Cake message.
     * @param \Symfony\Component\Mailer\SentMessage $sentMessage Symfony result.
     * @return array{headers: string, message: string, messageId: string}
     */
    protected function result(string $headers, string $body, Message $message, SentMessage $sentMessage): array
    {
        try {
            $messageId = $sentMessage->getMessageId();
        } catch (Throwable) {
            $cakeMessageId = $message->getMessageId();
            $messageId = is_string($cakeMessageId) ? $cakeMessageId : '';
        }

        return [
            'headers' => $headers,
            'message' => $body,
            'messageId' => $messageId,
        ];
    }
}
