<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

/**
 * @package Unimails\UnimailPhpSdk
 * 邮件发送的客户端
 */
class Client
{
    private const DOMAIN = 'https://uniapi.allcloud.top/unimail';
    private const TIMEOUT_SECONDS = 120;

    /** @var string[] */
    private static $supportLang = ['zh', 'en', 'vi', 'th', 'id', 'gu'];

    /** @var string */
    private $host;

    /** @var string */
    private $key;

    /** @var string */
    private $lang = 'zh';

    /** @var int */
    private $timeout;
    /**
     * 构造函数
     * @param string $key API Key
     */
    public function __construct(string $key, string $host = self::DOMAIN, int $timeout = self::TIMEOUT_SECONDS)
    {
        $this->host = rtrim($host, '/');
        $this->key = $key;
        $this->timeout = $timeout;
    }
    /**
     * 设置相应msg语言
     * @param string $lang 语言代码, 支持的语言代码有: zh, en, vi, th, id, gu
     * @return bool 设置成功返回true, 否则返回false
     */
    public function setLanguage(string $lang): bool
    {
        if (!in_array($lang, self::$supportLang, true)) {
            return false;
        }

        $this->lang = $lang;
        return true;
    }
    /**
     * 获取当前设置的语言
     * @return string 语言代码
     */
    public function getLanguage(): string
    {
        return $this->lang;
    }

    /**
     * 检查连接是否以及key是否验证成功
     * @return bool 连接成功返回true, 否则返回false
     */
    public function checkConnect(): bool
    {
        $payload = ['authorization' => $this->key];
        $headers = [
            'Content-Type: application/json',
            'Accept-Language: ' . $this->lang,
        ];

        $response = $this->postJson('/v2/checkConnection', $payload, $headers);
        if ($response === null) {
            return false;
        }

        return isset($response['code']) && (int) $response['code'] === 0;
    }

    /**
     * 发送邮件
     * @param UnimailReq $req 邮件请求对象
     * @return Result 邮件发送结果对象
     */
    public function sendEmail(UnimailReq $req): Result
    {
        if (count($req->receivers) === 0) {
            return new Result(400, 'receivers is required');
        }
        if ($req->subject === '') {
            return new Result(400, 'subject is required');
        }
        if ($req->txtContent === '' && $req->htmlContent === '') {
            return new Result(400, 'txt_content or html_content is required');
        }

        $formData = [
            'authorization' => $this->key,
            'receiver' => implode(';', $req->receivers),
            'subject' => $req->subject,
        ];

        if ($req->from !== '') {
            $formData['from'] = $req->from;
        }
        if ($req->nickname !== '') {
            $formData['nickname'] = $req->nickname;
        }
        if ($req->route !== '') {
            $formData['route'] = $req->route;
        }
        if ($req->cc !== '') {
            $formData['cc'] = $req->cc;
        }
        if ($req->bcc !== '') {
            $formData['bcc'] = $req->bcc;
        }
        if ($req->txtContent !== '') {
            $formData['txtContent'] = $req->txtContent;
        }
        if ($req->htmlContent !== '') {
            $formData['htmlContent'] = $req->htmlContent;
        }

        foreach ($req->attachments as $index => $attachment) {
            $prefix = 'attachments[' . $index . ']';
            $formData[$prefix . '.name'] = $attachment->name;

            if ($attachment->fileAttachment !== null) {
                $tempFile = tempnam(sys_get_temp_dir(), 'unimail_');
                if ($tempFile === false) {
                    return Result::httpError();
                }

                $bytes = file_put_contents($tempFile, $attachment->fileAttachment);
                if ($bytes === false) {
                    @unlink($tempFile);
                    return Result::httpError();
                }

                $formData[$prefix . '.fileAttachment'] = curl_file_create(
                    $tempFile,
                    'application/octet-stream',
                    $attachment->name
                );
            } elseif ($attachment->urlAttachment !== '') {
                $formData[$prefix . '.urlAttachment'] = $attachment->urlAttachment;
            }
        }

        $headers = ['Accept-Language: ' . $this->lang];
        $response = $this->postMultipart('/v2/sendEmail', $formData, $headers);
        $this->cleanupTempFiles($formData);

        if ($response === null) {
            return Result::httpError();
        }

        return Result::fromArray($response);
    }

    /** @param array<string, mixed> $formData */
    private function cleanupTempFiles(array $formData): void
    {
        foreach ($formData as $value) {
            if ($value instanceof \CURLFile) {
                $filename = $value->getFilename();
                if (is_file($filename)) {
                    @unlink($filename);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @param string[] $headers
     * @return array<string, mixed>|null
     */
    private function postJson(string $path, array $payload, array $headers)
    {
        $body = json_encode($payload);
        if ($body === false) {
            return null;
        }

        $ch = curl_init($this->host . $path);
        if ($ch === false) {
            return null;
        }

        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);

        $raw = curl_exec($ch);

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $formData
     * @param string[] $headers
     * @return array<string, mixed>|null
     */
    private function postMultipart(string $path, array $formData, array $headers)
    {
        $ch = curl_init($this->host . $path);
        if ($ch === false) {
            return null;
        }

        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $formData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);

        $raw = curl_exec($ch);

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
