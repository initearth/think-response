<?php

declare(strict_types=1);

test('formatter keeps the fixed five-field schema', function (): void {
    $formatter = formatter([], pestTranslationProvider());

    $result = $formatter->format([], 'ok', 200);

    expect(array_keys($result))
        ->toBe(['status', 'code', 'message', 'data', 'error'])
        ->and($result['message'])
        ->toBe('ok')
        ->and($result['data'])
        ->toEqual((object) [])
        ->and($result['error'])
        ->toEqual((object) []);
});

test('formatter resolves configured messages before built-in status messages', function (): void {
    $formatter = formatter(
        ['messages' => [200101 => '登录成功']],
        pestTranslationProvider()
    );

    expect($formatter->format(null, '', 200101)['message'])->toBe('登录成功');
});

test('formatter reads messages from the injected translation provider', function (): void {
    $formatter = formatter(
        ['enum' => Initearth\ThinkResponse\Tests\Support\FormatterTestCode::class],
        pestTranslationProvider('语言包消息')
    );

    expect($formatter->format(null, '', 200101)['message'])->toBe('语言包消息');
});
