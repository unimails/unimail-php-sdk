<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

/**
 * @package Unimails\UnimailPhpSdk
 * 邮件发送的响应体
 */
class Result
{
    /**
     * 响应码: 成为功为0，失败为非0 
     * @var int
     */
    public $code;

    /**
     * 相应消息, 可以通过这个判断具体失败原因 
     * @var string 
     */
    public $msg;

    /**
     * 响应数据, 具体内容根据不同的请求而不同 
     * @var mixed
     */
    public $data;

    /** @var array<string, mixed> */
    private $extra = [];

    /**
     * 构造函数
     * @param int $code 响应码
     * @param string $msg 响应消息
     * @param mixed $data 响应数据
     * @param array<string, mixed> $payload 额外的响应数据
     */
    public function __construct(int $code = 0, string $msg = 'success', $data = null, array $payload = [])
    {
        $this->code = $code;
        $this->msg = $msg;
        $this->data = $data;

        foreach ($payload as $key => $value) {
            if ($key === 'code' || $key === 'msg' || $key === 'data') {
                continue;
            }
            $this->extra[$key] = $value;
        }
    }
    /**
     * 从数组创建Result对象
     * @param array<string, mixed> $payload 响应数据
     * @return self
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            isset($payload['code']) ? (int) $payload['code'] : 500,
            isset($payload['msg']) ? (string) $payload['msg'] : 'http error',
            $payload['data'] ?? null,
            $payload
        );
    }
    /**
     * 创建一个HTTP错误的Result对象
     * @return self
     */
    public static function httpError(): self
    {
        return new self(500, 'http error');
    }
    /**
     * 判断是否成功
     * @return bool
     */
    public function isSuccess(): bool
    {
        return $this->code === 0;
    }

    /** 
     * 将Result对象转换为数组
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_merge(
            [
                'code' => $this->code,
                'msg' => $this->msg,
                'data' => $this->data,
            ],
            $this->extra
        );
    }
    /**
     * 将Result对象转换为JSON字符串
     * @return string
     */
    public function toJson(): string
    {
        $json = json_encode($this->toArray(), JSON_UNESCAPED_UNICODE);
        return $json === false ? '{"code":500,"msg":"json encode error"}' : $json;
    }

    public function __toString(): string
    {
        return $this->toJson();
    }

    /** 
     * 获取额外的响应数据
     * @param string $key 键名
     * @return mixed|null 
     */
    public function get(string $key)
    {
        if ($key === 'code') {
            return $this->code;
        }
        if ($key === 'msg') {
            return $this->msg;
        }
        if ($key === 'data') {
            return $this->data;
        }

        return $this->extra[$key] ?? null;
    }
}
