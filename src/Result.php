<?php

declare(strict_types=1);

namespace Unimails\UnimailPhpSdk;

class Result
{
    /** @var int */
    public $code;

    /** @var string */
    public $msg;

    /** @var mixed */
    public $data;

    /** @var array<string, mixed> */
    private $extra = [];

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

    public static function fromArray(array $payload): self
    {
        return new self(
            isset($payload['code']) ? (int) $payload['code'] : 500,
            isset($payload['msg']) ? (string) $payload['msg'] : 'http error',
            $payload['data'] ?? null,
            $payload
        );
    }

    public static function httpError(): self
    {
        return new self(500, 'http error');
    }

    public function isSuccess(): bool
    {
        return $this->code === 0;
    }

    /** @return array<string, mixed> */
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

    public function toJson(): string
    {
        $json = json_encode($this->toArray(), JSON_UNESCAPED_UNICODE);
        return $json === false ? '{"code":500,"msg":"json encode error"}' : $json;
    }

    public function __toString(): string
    {
        return $this->toJson();
    }

    /** @return mixed|null */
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
