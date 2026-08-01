<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

use RuntimeException;
use InvalidArgumentException;

class UnimailReq
{
    /** @var string */
    public $route = '';

    /** @var string */
    public $from = '';

    /** @var string[] */
    public $receivers = [];

    /** @var string */
    public $cc = '';

    /** @var string */
    public $bcc = '';

    /** @var string */
    public $subject = '';

    /** @var string */
    public $txtContent = '';

    /** @var string */
    public $htmlContent = '';

    /** @var EmailAttachment[] */
    public $attachments = [];

    public function appendAttachment(EmailAttachment $attachment): void
    {
        if ($attachment->fileAttachment === null && $attachment->urlAttachment === '') {
            throw new InvalidArgumentException('unimail: attachment is empty');
        }

        $this->attachments[] = $attachment;
    }

    public function appendFile(string $name, string $path): void
    {
        if (!is_file($path)) {
            throw new RuntimeException('unimail: attachment file not found: ' . $path);
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('unimail: failed to read attachment file: ' . $path);
        }

        $this->appendAttachment(new EmailAttachment($name, $content));
    }

    public function appendUri(string $name, string $url): void
    {
        $this->appendAttachment(new EmailAttachment($name, null, $url));
    }
}
