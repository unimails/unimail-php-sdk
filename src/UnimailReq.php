<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

use RuntimeException;
use InvalidArgumentException;

/**
 * @package Unimails\UnimailPhpSdk
 * 邮件发送的请求体
 */
class UnimailReq
{
    /** 
     * 请求路由 (可选)
     * @var string 
     */
    public $route = '';
    /**
     * 发件人邮箱（可选）
     * @var string
     */
    public $from = '';

    /**
     * 邮件昵称（可选）
     * @var string
     */
    public $nickname = '';

    /**
     * 收件人列表 
     * @var string[] 
     */
    public $receivers = [];

    /**
     * 抄送人 (可选)
     * @var string 
     */
    public $cc = '';

    /** 
     * 密送人 (可选)
     * @var string 
     */
    public $bcc = '';

    /**
     * 邮件主题 
     * @var string 
     */
    public $subject = '';

    /** 
     * 文本内容
     * @var string 
     */
    public $txtContent = '';

    /** 
     * HTML内容
     * @var string 
     */
    public $htmlContent = '';

    /**
     * 邮件附件, 支持本地文件和网络文件
     * 请通过 appendFile appendUri 方法添加附件
     * @var EmailAttachment[] 
     */
    public $attachments = [];

    /**
     * 添加附件
     * @param EmailAttachment $attachment
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function appendAttachment(EmailAttachment $attachment): void
    {
        if ($attachment->fileAttachment === null && $attachment->urlAttachment === '') {
            throw new InvalidArgumentException('unimail: attachment is empty');
        }

        $this->attachments[] = $attachment;
    }
    /**
     * 添加本地文件附件
     * @param string $name 附件名称
     * @param string $path 本地文件路径
     * @throws RuntimeException
     */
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
    /**
     * 添加网络文件附件
     * @param string $name 附件名称
     * @param string $url 网络文件URL
     * @throws InvalidArgumentException
     */
    public function appendUri(string $name, string $url): void
    {
        $this->appendAttachment(new EmailAttachment($name, null, $url));
    }
}
