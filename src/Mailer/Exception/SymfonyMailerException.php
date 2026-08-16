<?php
declare(strict_types=1);

namespace CakeSymfonyMailer\Mailer\Exception;

use Cake\Core\Exception\CakeException;
use Throwable;

/**
 * Raised when Symfony Mailer cannot be configured or accept a message.
 */
final class SymfonyMailerException extends CakeException
{
    /**
     * Create a safe exception without copying provider credentials into the message.
     *
     * @param string $message Safe diagnostic message.
     * @param \Throwable $previous Original provider/configuration exception.
     */
    public static function fromThrowable(string $message, Throwable $previous): self
    {
        return new self($message, 0, $previous);
    }
}
