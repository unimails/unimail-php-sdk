<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Unimails\UnimailPhpSdk\Client;
use Unimails\UnimailPhpSdk\Result;
use Unimails\UnimailPhpSdk\UnimailReq;

/** @var Client */
$globalClient = new Client((string) (getenv('UNIMAIL_TEST_KEY') ?: 'demo-key'));

function getGlobalClient(): Client
{
    global $globalClient;
    return $globalClient;
}

function logInfo(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}


function assertSameValue($expected, $actual, $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $label . ' failed. expected=' . var_export($expected, true) . ', actual=' . var_export($actual, true)
        );
    }
}

function testSetLanguage(): void
{
    $client = getGlobalClient();
    logInfo('running testSetLanguage');
    logInfo('default language: ' . $client->getLanguage());
    assertSameValue(true, $client->setLanguage('zh'), 'setLanguage zh');
    logInfo('current language (zh): ' . $client->getLanguage());
    assertSameValue(true, $client->setLanguage('en'), 'setLanguage en');
    logInfo('current language (en): ' . $client->getLanguage());
    assertSameValue(true, $client->setLanguage('vi'), 'setLanguage vi');
    logInfo('current language (vi): ' . $client->getLanguage());
    assertSameValue(true, $client->setLanguage('th'), 'setLanguage th');
    logInfo('current language (th): ' . $client->getLanguage());
    assertSameValue(true, $client->setLanguage('id'), 'setLanguage id');
    logInfo('current language (id): ' . $client->getLanguage());
    assertSameValue(true, $client->setLanguage('gu'), 'setLanguage gu');
    logInfo('current language (gu): ' . $client->getLanguage());
    assertSameValue(false, $client->setLanguage('fr'), 'setLanguage fr');
    logInfo('current language (fr faile gu): ' . $client->getLanguage());
}

function testSendEmailValidationErrors(): void
{
    $client = getGlobalClient();

    $req = new UnimailReq();
    $result = $client->sendEmail($req);
    logInfo('sendEmail validation result: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
    assertSameValue(400, $result->code, 'validation receivers');
    assertSameValue('receivers is required', $result->msg, 'validation receivers msg');

    $req->receivers = ['dev@example.com'];
    $result = $client->sendEmail($req);
    logInfo('sendEmail validation result: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
    assertSameValue(400, $result->code, 'validation subject');
    assertSameValue('subject is required', $result->msg, 'validation subject msg');

    $req->subject = 'hello';
    $result = $client->sendEmail($req);
    logInfo('sendEmail validation result: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
    assertSameValue(400, $result->code, 'validation content');
    assertSameValue('txt_content or html_content is required', $result->msg, 'validation content msg');
}

function testAppendFileAttachment(): void
{
    $req = new UnimailReq();
    $req->appendFile('attachment.txt', __DIR__ . '/attachment.txt');
    $req->appendUri('att2.txt', 'https://example.com/att2.txt');

    assertSameValue(2, count($req->attachments), 'append file count');
    assertSameValue('attachment.txt', $req->attachments[0]->name, 'append file name');
    assertSameValue('att2.txt', $req->attachments[1]->name, 'append uri name');
    if ($req->attachments[0]->fileAttachment === null) {
        throw new RuntimeException('append file content failed.');
    }
}

function testLocalHttpRequests(): void
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if ($socket === false) {
        throw new RuntimeException('failed to allocate local test port: ' . $error);
    }
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    if ($address === false) {
        throw new RuntimeException('failed to determine local test port');
    }

    $process = proc_open(
        [PHP_BINARY, '-d', 'enable_post_data_reading=0', '-S', $address, __DIR__ . '/http-router.php'],
        [
            ['pipe', 'r'],
            ['pipe', 'w'],
            ['pipe', 'w'],
        ],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('failed to start local HTTP server');
    }
    fclose($pipes[0]);

    try {
        $ready = false;
        for ($i = 0; $i < 100; $i++) {
            $connection = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
            if ($connection !== false) {
                fclose($connection);
                $ready = true;
                break;
            }
            if (!proc_get_status($process)['running']) {
                break;
            }
            usleep(50000);
        }
        if (!$ready) {
            throw new RuntimeException('local HTTP server did not start');
        }

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
                throw new ErrorException($message, 0, $severity, $file, $line);
            }
            return false;
        });
        try {
            $client = new Client('test-key', 'http://' . $address);
            $client->setLanguage('en');
            assertSameValue(true, $client->checkConnect(), 'local checkConnect');

            $req = new UnimailReq();
            $req->receivers = ['one@example.com', 'two@example.com'];
            $req->subject = 'test subject';
            $req->txtContent = 'test content';
            $req->from = 'sender@example.com';
            $req->nickname = 'unimail';
            $req->appendFile('attachment.txt', __DIR__ . '/attachment.txt');
            $req->appendUri('remote.txt', 'https://example.com/remote.txt');
            $result = $client->sendEmail($req);

            assertSameValue(0, $result->code, 'local sendEmail code');
            assertSameValue('POST', $result->data['method'], 'local sendEmail method');
            assertSameValue('en', $result->data['language'], 'local sendEmail language');
            assertSameValue(true, strpos($result->data['contentType'], 'multipart/form-data;') === 0, 'local sendEmail content type');
            $body = base64_decode($result->data['body'], true);
            if ($body === false) {
                throw new RuntimeException('invalid local sendEmail body');
            }
            $fields = [
                'authorization' => 'test-key',
                'receiver' => 'one@example.com;two@example.com',
                'subject' => 'test subject',
                'txtContent' => 'test content',
                'from' => 'sender@example.com',
                'nickname' => 'unimail',
                'attachments[1].urlAttachment' => 'https://example.com/remote.txt',
            ];
            foreach ($fields as $name => $value) {
                assertSameValue(true, strpos($body, 'name="' . $name . "\"\r\n\r\n" . $value . "\r\n") !== false, 'local sendEmail ' . $name);
            }
            assertSameValue(true, strpos($body, 'name="attachments[0].fileAttachment"; filename="attachment.txt"') !== false, 'local sendEmail attachment name');
            assertSameValue(true, strpos($body, file_get_contents(__DIR__ . '/attachment.txt')) !== false, 'local sendEmail attachment content');

            foreach ([['', ''], ['sender@example.com', ''], ['', 'unimail']] as [$from, $nickname]) {
                $req->from = $from;
                $req->nickname = $nickname;
                $result = $client->sendEmail($req);
                assertSameValue(0, $result->code, 'optional sender fields sendEmail code');
                $body = base64_decode($result->data['body'], true);
                if ($body === false) {
                    throw new RuntimeException('invalid optional sender fields body');
                }
                foreach (['from' => $from, 'nickname' => $nickname] as $name => $value) {
                    $field = 'name="' . $name . "\"\r\n\r\n";
                    assertSameValue($value !== '', strpos($body, $field) !== false, 'optional sender field ' . $name);
                    if ($value !== '') {
                        assertSameValue(true, strpos($body, $field . $value . "\r\n") !== false, 'optional sender value ' . $name);
                    }
                }
            }
        } finally {
            restore_error_handler();
        }
    } finally {
        proc_terminate($process);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
    }
}

function testCheckConnectioExampleSendEmail(): void
{
    $key = getenv('UNIMAIL_TEST_KEY');
    $receiver = getenv('UNIMAIL_TEST_RECEIVER');

    if (!$key || !$receiver) {
        echo "[SKIP] integration test: set UNIMAIL_TEST_KEY and UNIMAIL_TEST_RECEIVER" . PHP_EOL;
        return;
    }
    $client = new Client($key);
    $client->setLanguage('en');
    $status = $client->checkConnect();
    assertSameValue(true, $status, 'checkConnect');
}

function testIntegrationExampleSendEmail(): void
{
    $key = getenv('UNIMAIL_TEST_KEY');
    $receiver = getenv('UNIMAIL_TEST_RECEIVER');

    if (!$key || !$receiver) {
        echo "[SKIP] integration test: set UNIMAIL_TEST_KEY and UNIMAIL_TEST_RECEIVER" . PHP_EOL;
        return;
    }

    $client = getGlobalClient();
    $client->setLanguage('en');
    $req = new UnimailReq();
    $req->route = 'test';
    $req->nickname = 'unimail';
    $req->receivers = [$receiver];
    $req->subject = 'test';
    $req->htmlContent = 'test from php sdk';
    $req->appendFile('attachment.txt', __DIR__ . '/attachment.txt');

    $result = $client->sendEmail($req);
    logInfo('integration sendEmail result: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
    if (!$result instanceof Result) {
        throw new RuntimeException('integration result type failed');
    }
    assertSameValue(0, $result->code, 'integration sendEmail');
}

/**
 * @param string[] $argv
 * @return array{list: bool, filter: string, names: string[]}
 */
function parseArgs(array $argv): array
{
    $list = false;
    $filter = '';
    $names = [];

    $count = count($argv);
    for ($i = 1; $i < $count; $i++) {
        $arg = $argv[$i];

        if ($arg === '--list') {
            $list = true;
            continue;
        }

        if ($arg === '--filter') {
            if ($i + 1 >= $count) {
                throw new InvalidArgumentException('missing value for --filter');
            }
            $filter = (string) $argv[$i + 1];
            $i++;
            continue;
        }

        if (strpos($arg, '--filter=') === 0) {
            $filter = substr($arg, 9);
            continue;
        }

        if ($arg === '-h' || $arg === '--help') {
            echo "Usage:" . PHP_EOL;
            echo "  php tests/client.php" . PHP_EOL;
            echo "  php tests/client.php --list" . PHP_EOL;
            echo "  php tests/client.php --filter testSetLanguage" . PHP_EOL;
            echo "  php tests/client.php testSetLanguage" . PHP_EOL;
            echo "  php tests/client.php testSetLanguage testAppendFileAttachment" . PHP_EOL;
            exit(0);
        }

        $names[] = $arg;
    }

    return ['list' => $list, 'filter' => $filter, 'names' => $names];
}

/**
 * @param string[] $tests
 */
function printTests(array $tests): void
{
    echo "Available tests:" . PHP_EOL;
    foreach ($tests as $test) {
        echo "- " . $test . PHP_EOL;
    }
}

/**
 * @param string[] $tests
 * @param string[] $names
 * @return string[]
 */
function selectByNames(array $tests, array $names): array
{
    if (count($names) === 0) {
        return $tests;
    }

    $selected = [];
    foreach ($names as $name) {
        if (!in_array($name, $tests, true)) {
            throw new InvalidArgumentException('unknown test: ' . $name);
        }
        $selected[] = $name;
    }

    return $selected;
}

/**
 * @param string[] $tests
 * @return string[]
 */
function selectByFilter(array $tests, string $filter): array
{
    if ($filter === '') {
        return $tests;
    }

    $selected = [];
    foreach ($tests as $test) {
        if (stripos($test, $filter) !== false) {
            $selected[] = $test;
        }
    }

    return $selected;
}

try {
    $allTests = [
        'testSetLanguage',
        'testSendEmailValidationErrors',
        'testAppendFileAttachment',
        'testLocalHttpRequests',
        'testCheckConnectioExampleSendEmail',
        'testIntegrationExampleSendEmail',
    ];

    $args = parseArgs($_SERVER['argv']);
    if ($args['list']) {
        printTests($allTests);
        exit(0);
    }

    $selectedByFilter = selectByFilter($allTests, $args['filter']);
    $selectedTests = selectByNames($selectedByFilter, $args['names']);

    if (count($selectedTests) === 0) {
        fwrite(STDERR, "No tests selected." . PHP_EOL);
        exit(1);
    }

    echo 'Running ' . count($selectedTests) . ' test(s)...' . PHP_EOL;
    foreach ($selectedTests as $testName) {
        $testName();
    }

    echo "All selected tests passed." . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Test failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
