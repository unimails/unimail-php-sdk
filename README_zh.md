# unimail-php-sdk

unimail 的 php 语言 sdk, 快速集成到你的项目

[github](https://github.com/unimails/unimail-php-sdk) [英文文档](README.md)

<!-- @import "[TOC]" {cmd="toc" depthFrom=1 depthTo=6 orderedList=false} -->

<!-- code_chunk_output -->

- [unimail-php-sdk](#unimail-php-sdk)
  - [Requirements](#requirements)
  - [使用](#使用)
  - [api docs](#api-docs)
  - [支持的语言](#支持的语言)

<!-- /code_chunk_output -->

## Requirements

- PHP 8.0 及以上（PHP 8.x）
- ext-curl
- ext-json

## 使用

- composer 安装依赖

```bash
composer require unimails/unimail-php-sdk
```

- 初始化客户端

你需要申请一个 key

- 用法

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Unimails\UnimailPhpSdk\Client;
use Unimails\UnimailPhpSdk\UnimailReq;

$client = new Client('YOUR_UNIMAIL_KEY');
$client->setLanguage('zh');

// 连接
$client->checkConnect();

// 发送邮件
$req = new UnimailReq();
$req->route = 'route';
$req->from = 'sender@example.com'; // 可选：发件人邮箱
$req->nickname = 'unimail'; // 可选：发件人昵称
$req->receivers = ['demo@example.com'];
$req->subject = 'test';
$req->txtContent = "text content";
$req->htmlContent = '<h1>Hello</h1>';
$req->appendFile('attachment.txt', __DIR__ . '/tests/attachment.txt');

$result = $client->sendEmail($req);
echo $result->toJson() . PHP_EOL;
```

## api docs

- Client(key)
- client->setLanguage(lang): bool
- client->checkConnect(): bool
- client->sendEmail(UnimailReq): Result

please see usage

## 支持的语言

sdk 默认返回的 msg 为中文

- [x] english (en)
- [x] simple chinese (zh)
- [x] vietnamese (vi)
- [x] idonesian (id)
- [x] thai (th)
- [x] gujarati (gu)

如果你需要添加了更多语言，欢迎提 issue

- 提示

如果想要使用 unimail sdk, 请通过邮件联系作者 admin@allcloud.top
