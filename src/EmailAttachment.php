<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

class EmailAttachment
{
    /** @var string */
    public $name;

    /** @var string|null Raw file bytes */
    public $fileAttachment;

    /** @var string */
    public $urlAttachment;

    public function __construct(string $name, ?string $fileAttachment = null, string $urlAttachment = '')
    {
        $this->name = $name;
        $this->fileAttachment = $fileAttachment;
        $this->urlAttachment = $urlAttachment;
    }
}
