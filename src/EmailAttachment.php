<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

/**
 * @package Unimails\UnimailPhpSdk
 * 邮件附件对象
 */
class EmailAttachment
{
    /**
     * 附件名称 
     * @var string 
     */
    public $name;

    /**
     * 附件内容, 可以是base64编码后的字符串，也可以是原始文件字节流
     * @var string|null Base64 encoded string or raw file bytes
     */
    public $fileAttachment;

    /** 
     * 附件URL, 如果提供了这个字段
     * @var string 
     */
    public $urlAttachment;
    /**
     * 构造函数
     * @param string $name 附件名称
     * @param string|null $fileAttachment 附件内容, 可以是base64编码后的字符串，也可以是原始文件字节流
     * @param string $urlAttachment 附件URL
     */
    public function __construct(string $name, ?string $fileAttachment = null, string $urlAttachment = '')
    {
        $this->name = $name;
        $this->fileAttachment = $fileAttachment;
        $this->urlAttachment = $urlAttachment;
    }
}
