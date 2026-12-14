# unimail-php-sdk

This is a Php SDK for Unimail. Quickly integrate into your project

[github](https://github.com/unimails/unimail-php-sdk) [中文文档](README_zh.md)

<!-- @import "[TOC]" {cmd="toc" depthFrom=1 depthTo=6 orderedList=false} -->

<!-- code_chunk_output -->

- [unimail-php-sdk](#unimail-php-sdk)
  - [Requirements](#requirements)
  - [Usage](#usage)
  - [API](#api)
  - [support language](#support-language)

<!-- /code_chunk_output -->

## Requirements

- PHP 8.0 or later (PHP 8.x)
- ext-curl
- ext-json

## Usage

- install package

```bash
composer require unimails/unimail-php-sdk
```

- init a unimail client

you need a authorization key.

- example

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Unimails\UnimailPhpSdk\Client;
use Unimails\UnimailPhpSdk\UnimailReq;

$client = new Client('YOUR_UNIMAIL_KEY');
$client->setLanguage('en');

// test client connection;
$client->checkConnect();

// send email
$req = new UnimailReq();
$req->route = 'route';
$req->from = 'sender@example.com'; // Optional sender email address
$req->nickname = 'unimail'; // Optional sender display name
$req->receivers = ['demo@example.com'];
$req->subject = 'test';
$req->txtContent = "text content";
$req->htmlContent = '<h1>Hello</h1>';
$req->appendFile('attachment.txt', __DIR__ . '/tests/attachment.txt');

$result = $client->sendEmail($req);
echo $result->toJson() . PHP_EOL;
```

## API

- Client(key)
- client->setLanguage(lang): bool
- client->checkConnect(): bool
- client->sendEmail(UnimailReq): Result

## support language

chinese is the default language for the sdk.

- [x] english (en)
- [x] simple chinese (zh)
- [x] vietnamese (vi)
- [x] idonesian (id)
- [x] thai (th)
- [x] gujarati (gu)

if you want to support other language, please open a issue.

- tips

If you want to use this SDK, please contact the author via admin@allcloud.top.
