<?php

declare(strict_types=1);

use Initearth\ThinkResponse\Response;

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/tools/public-api.php';

/**
 * 公开类型 → 文档页的映射，一个类型可以出现在多个文档页。
 *
 * @return array<class-string, list<string>>
 */
function apiDocTargets(): array
{
    $targets = [];
    foreach (publicApiTypes() as $type) {
        $targets[$type['class']] = [$type['doc']];
    }

    // README 的 API 段落同样展示 Response 的方法签名，两处必须保持一致。
    $targets[Response::class][] = 'README.md';

    return $targets;
}

/**
 * 公开签名里可能出现的外部类型：短名 → FQCN。
 *
 * 本包依赖 think-enums，公开签名的默认值会引用上游契约常量。
 *
 * @return array<string, class-string>
 */
function apiDocExternalClasses(): array
{
    return [
        'EnhancedEnum' => \Initearth\ThinkEnums\contract\EnhancedEnum::class,
    ];
}

/**
 * @return array<string, class-string>
 */
function apiDocClassMap(): array
{
    $map = [];
    foreach (array_keys(apiDocTargets()) as $class) {
        $map[(new ReflectionClass($class))->getShortName()] = $class;
    }

    foreach (apiDocExternalClasses() as $shortName => $class) {
        $map[$shortName] ??= $class;
    }

    return $map;
}

function apiDocResolveClass(string $name, ?string $contextClass): ?string
{
    $name = ltrim($name, '\\');
    if (($name === 'self' || $name === 'static') && $contextClass !== null) {
        return $contextClass;
    }
    if (class_exists($name) || interface_exists($name) || enum_exists($name)) {
        return $name;
    }

    return apiDocClassMap()[$name] ?? null;
}

function apiDocCanonicalValue(mixed $value): string
{
    if ($value instanceof UnitEnum) {
        return (new ReflectionClass($value))->getShortName() . '::' . $value->name;
    }
    if (is_array($value)) {
        $parts = [];
        foreach ($value as $key => $item) {
            $parts[] = apiDocCanonicalValue($key) . ' => ' . apiDocCanonicalValue($item);
        }

        return '[' . implode(', ', $parts) . ']';
    }

    return var_export($value, true);
}

function apiDocEvaluateDefault(string $expression, ?string $contextClass): ?string
{
    $expression = trim($expression);
    if ($expression === '') {
        return null;
    }

    if (preg_match("/^(['\"])(.*)\\1$/s", $expression, $matches) === 1) {
        $value = $matches[2];
        if ($matches[1] === "'") {
            $value = str_replace(["\\'", '\\\\'], ["'", '\\'], $value);
        }

        return apiDocCanonicalValue($value);
    }

    if (preg_match('/^(true|false|null)$/i', $expression, $matches) === 1) {
        return apiDocCanonicalValue(match (strtolower($matches[1])) {
            'true' => true,
            'false' => false,
            default => null,
        });
    }

    if (preg_match('/^-?\d+$/', $expression) === 1) {
        return apiDocCanonicalValue((int) $expression);
    }
    if (preg_match('/^-?\d+\.\d+$/', $expression) === 1) {
        return apiDocCanonicalValue((float) $expression);
    }
    if ($expression === '[]') {
        return '[]';
    }

    if (preg_match('/^\\\\?([A-Za-z_][A-Za-z0-9_\\\\]*)::([A-Za-z_]\w*)$/', $expression, $matches) === 1) {
        $class = apiDocResolveClass($matches[1], $contextClass);
        if ($class === null) {
            return null;
        }

        $constant = $class . '::' . $matches[2];

        return defined($constant) ? apiDocCanonicalValue(constant($constant)) : null;
    }

    return null;
}

function apiDocIsEscaped(string $text, int $index): bool
{
    $slashes = 0;
    for ($cursor = $index - 1; $cursor >= 0 && $text[$cursor] === '\\'; $cursor--) {
        $slashes++;
    }

    return $slashes % 2 === 1;
}

/**
 * @return list<string>
 */
function apiDocSplitParameters(string $parameterText): array
{
    $parts = [];
    $current = '';
    $depth = 0;
    $angle = 0;
    $quote = null;
    $length = strlen($parameterText);

    for ($index = 0; $index < $length; $index++) {
        $char = $parameterText[$index];
        if ($quote !== null) {
            $current .= $char;
            if ($char === $quote && !apiDocIsEscaped($parameterText, $index)) {
                $quote = null;
            }

            continue;
        }

        if ($char === "'" || $char === '"') {
            $quote = $char;
            $current .= $char;

            continue;
        }
        if ($char === '(' || $char === '[' || $char === '{') {
            $depth++;
        }
        if ($char === ')' || $char === ']' || $char === '}') {
            $depth--;
        }
        // 泛型参数里的逗号不是参数分隔符：array<string, mixed> 是一个参数。
        if ($char === '<' && ($parameterText[$index + 1] ?? '') !== '=') {
            $angle++;
        }
        if ($char === '>' && $angle > 0 && ($parameterText[$index - 1] ?? '') !== '=') {
            $angle--;
        }

        if ($char === ',' && $depth === 0 && $angle === 0) {
            $parts[] = trim($current);
            $current = '';

            continue;
        }

        $current .= $char;
    }

    $parts[] = trim($current);

    return array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
}

/**
 * 从左括号之后开始扫描，返回参数文本、返回类型与结束位置。
 *
 * 括号配对扫描：参数里出现嵌套括号（如 private(set)）时不会被提前截断。
 *
 * @return array{0: string, 1: string, 2: int}|null
 */
function apiDocExtractBalanced(string $text, int $position): ?array
{
    // 位置指向左括号之后，深度从 1 开始：只关心与左括号配对的右括号。
    $depth = 1;
    $quote = null;
    $length = strlen($text);

    for ($index = $position; $index < $length; $index++) {
        $char = $text[$index];
        if ($quote !== null) {
            if ($char === $quote && !apiDocIsEscaped($text, $index)) {
                $quote = null;
            }

            continue;
        }
        if ($char === "'" || $char === '"') {
            $quote = $char;

            continue;
        }
        if ($char === '(' || $char === '[' || $char === '{') {
            $depth++;

            continue;
        }
        if ($char === ')' || $char === ']' || $char === '}') {
            $depth--;
            if ($depth !== 0) {
                continue;
            }

            $paramText = substr($text, $position, $index - $position);
            $returnType = '';
            if (preg_match('/^\s*:\s*([^;{\r\n]+)/', substr($text, $index + 1), $matches) === 1) {
                $returnType = trim($matches[1]);
            }

            return [$paramText, $returnType, $index + 1];
        }
    }

    return null;
}

/**
 * @return array{name: string, type: string, default: string|null}|null
 */
function apiDocParseParameter(string $parameter, ?string $contextClass): ?array
{
    $expression = null;
    if (preg_match('/^(.*?)\s*=\s*(.+)$/s', trim($parameter), $matches) === 1) {
        $parameter = $matches[1];
        $expression = $matches[2];
    }

    if (preg_match('/(?:^|\s)\$([A-Za-z_]\w*)\s*$/', $parameter, $matches) !== 1) {
        return null;
    }

    $type = trim(substr($parameter, 0, strlen($parameter) - strlen($matches[0])));

    return [
        'name' => $matches[1],
        'type' => $type === '' ? 'mixed' : apiDocNormalizeParamType($type),
        'default' => $expression === null
            ? null
            : (apiDocEvaluateDefault($expression, $contextClass) ?? trim($expression)),
    ];
}

/**
 * 类型归一：去掉命名空间与泛型参数，只保留短名并排序。
 */
function apiDocNormalizeType(string $type): string
{
    $type = trim($type);
    if (str_starts_with($type, '?')) {
        $type = substr($type, 1) . '|null';
    }

    // 泛型参数不参与比较：array<string, mixed> 与 array 视为同一种类型。
    $type = (string) preg_replace('/<[^<>]*>/', '', $type);

    $parts = [];
    foreach (explode('|', $type) as $part) {
        $part = trim($part);
        if (str_contains($part, '\\')) {
            $segments = explode('\\', ltrim($part, '\\'));

            $part = end($segments);
        }

        $parts[] = $part;
    }

    $parts = array_values(array_unique($parts));
    sort($parts, SORT_STRING);

    return implode('|', $parts);
}

/**
 * 参数类型归一：额外去掉可见性与 set/get 修饰符。
 */
function apiDocNormalizeParamType(string $type): string
{
    $type = trim((string) preg_replace('/^\.\.\.\s*/', '', trim($type)));
    $type = (string) preg_replace(
        '/\b(?:public|protected|private|readonly)\b(?:\s*\(\s*(?:set|get)\s*\))?/',
        ' ',
        $type
    );
    $type = trim((string) preg_replace('/\s+/', ' ', $type));

    return apiDocNormalizeType($type);
}

/**
 * @param list<array{name: string, type: string, default: string|null}> $parameters
 */
function apiDocFormatSignature(string $name, array $parameters, string $returnType): string
{
    $parts = [];
    foreach ($parameters as $parameter) {
        $part = $parameter['type'] . ' $' . $parameter['name'];
        if ($parameter['default'] !== null) {
            $part .= ' = ' . $parameter['default'];
        }
        $parts[] = $part;
    }

    $signature = $name . '(' . implode(', ', $parts) . ')';

    return $returnType === '' ? $signature : $signature . ': ' . apiDocNormalizeType($returnType);
}

function apiDocTypeToString(?ReflectionType $type): string
{
    return $type === null ? 'mixed' : (string) $type;
}

/**
 * 把 self / static / parent 归一为声明类的短名。
 *
 * PHP 8.5 起 ReflectionMethod::getReturnType() 会把 self 解析为真实类名，
 * 归一后不同 PHP 版本得到同一份签名，门禁不会随运行时版本漂移。
 *
 * @param class-string|null $contextClass
 */
function apiDocResolveSelfType(string $type, ?string $contextClass): string
{
    $type = trim($type);
    if ($contextClass === null || $type === '') {
        return $type;
    }

    $reflection = new ReflectionClass($contextClass);
    $parent = $reflection->getParentClass();

    $parts = array_map(static function (string $part) use ($reflection, $parent): string {
        $trimmed = trim($part);
        $nullable = str_starts_with($trimmed, '?');
        $key = strtolower($nullable ? substr($trimmed, 1) : $trimmed);

        if ($key === 'self' || $key === 'static') {
            $resolved = $reflection->getShortName();
        } elseif ($key === 'parent') {
            $resolved = $parent === false ? $key : $parent->getShortName();
        } else {
            return $trimmed;
        }

        return $nullable ? '?' . $resolved : $resolved;
    }, explode('|', $type));

    return implode('|', $parts);
}

function apiDocReflectionSignature(ReflectionMethod $method): string
{
    $parameters = [];
    foreach ($method->getParameters() as $parameter) {
        $parameters[] = [
            'name' => $parameter->getName(),
            'type' => apiDocNormalizeType(apiDocTypeToString($parameter->getType())),
            'default' => $parameter->isDefaultValueAvailable()
                ? apiDocCanonicalValue($parameter->getDefaultValue())
                : null,
        ];
    }

    if ($method->isConstructor()) {
        return apiDocFormatSignature($method->getName(), $parameters, '');
    }

    $returnType = apiDocResolveSelfType(
        apiDocTypeToString($method->getReturnType()),
        $method->getDeclaringClass()->getName()
    );

    return apiDocFormatSignature($method->getName(), $parameters, $returnType);
}

/**
 * 记录签名。同名方法允许存在多种写法：多个类型共用同一文档页时，
 * 各自的构造器与工厂方法都叫 fromArray()/__construct()。
 *
 * @param array<string, list<string>> $signatures
 */
function apiDocRememberSignature(array &$signatures, string $name, string $signature): void
{
    if (!isset($signatures[$name])) {
        $signatures[$name] = [];
    }
    if (!in_array($signature, $signatures[$name], true)) {
        $signatures[$name][] = $signature;
    }
}

/**
 * @return list<array{name: string, type: string, default: string|null}>|null
 */
function apiDocParseParameters(string $parameterText, ?string $contextClass): ?array
{
    $parameters = [];
    foreach (apiDocSplitParameters($parameterText) as $parameter) {
        $parsed = apiDocParseParameter($parameter, $contextClass);
        if ($parsed === null) {
            return null;
        }

        $parameters[] = $parsed;
    }

    return $parameters;
}

/**
 * 解析文档里的方法签名，按方法名归集，允许同名多写法。
 *
 * @param class-string|null $contextClass
 * @return array<string, list<string>>
 */
function apiDocParseSignatures(string $markdown, ?string $contextClass = null): array
{
    $signatures = [];

    if (preg_match_all('/`([^`\r\n]+)`/', $markdown, $matches) > 0) {
        foreach ($matches[1] as $candidate) {
            $candidate = str_replace('\\|', '|', $candidate);
            if (preg_match('/\A([A-Za-z_]\w*)\s*\(/', $candidate, $nameMatch) !== 1) {
                continue;
            }
            $name = $nameMatch[1];
            $extracted = apiDocExtractBalanced($candidate, strlen($nameMatch[0]));
            if ($extracted === null) {
                continue;
            }
            [$paramText, $returnType] = $extracted;
            if (trim($paramText) !== '' && !str_contains($paramText, '$')) {
                continue;
            }

            $parameters = apiDocParseParameters($paramText, $contextClass);
            if ($parameters === null) {
                continue;
            }

            $returnType = apiDocResolveSelfType($returnType, $contextClass);
            apiDocRememberSignature($signatures, $name, apiDocFormatSignature($name, $parameters, $returnType));
        }
    }

    if (preg_match_all('/\bfunction\s+([A-Za-z_]\w*)\s*\(/', $markdown, $matches, PREG_OFFSET_CAPTURE) > 0) {
        foreach ($matches[1] as $index => $nameMatch) {
            $name = $nameMatch[0];
            // 整个匹配以左括号结尾，其后一位即参数列表起点。
            $openPosition = $matches[0][$index][1] + strlen($matches[0][$index][0]);
            $extracted = apiDocExtractBalanced($markdown, $openPosition);
            if ($extracted === null) {
                continue;
            }
            [$paramText, $returnType] = $extracted;

            $parameters = apiDocParseParameters($paramText, $contextClass);
            if ($parameters === null) {
                continue;
            }

            $returnType = apiDocResolveSelfType($returnType, $contextClass);
            apiDocRememberSignature($signatures, $name, apiDocFormatSignature($name, $parameters, $returnType));
        }
    }

    return $signatures;
}

/**
 * @param ReflectionClass<object> $reflection
 * @return list<string>
 */
function apiDocEnumErrors(ReflectionClass $reflection, string $doc, string $relativeDoc): array
{
    if (!$reflection->isEnum()) {
        return [];
    }

    /** @var class-string<UnitEnum> $enumClass */
    $enumClass = $reflection->getName();
    $enum = new ReflectionEnum($enumClass);
    $shortName = $enum->getShortName();
    $cases = array_map(static fn (ReflectionEnumUnitCase $case): string => $case->getName(), $enum->getCases());
    $errors = [];

    if (count($cases) <= 10) {
        foreach ($cases as $case) {
            if (preg_match('/\b' . preg_quote($case, '/') . '\b/', $doc) !== 1) {
                $errors[] = sprintf('%s 的枚举成员 %s 未出现在 %s', $shortName, $case, $relativeDoc);
            }
        }
    }

    if (preg_match_all('/\b' . preg_quote($shortName, '/') . '::([A-Z][A-Z0-9_]*)\b/', $doc, $matches) > 0) {
        foreach (array_unique($matches[1]) as $case) {
            if (!in_array($case, $cases, true)) {
                $errors[] = sprintf('%s 引用了未知枚举成员 %s::%s', $relativeDoc, $shortName, $case);
            }
        }
    }

    return $errors;
}

/**
 * @param array<class-string, list<string>>|null $targets
 * @return list<string>
 */
function collectApiDocErrors(string $root, ?array $targets = null): array
{
    $targets ??= apiDocTargets();
    $errors = [];

    foreach ($targets as $class => $docPaths) {
        $documentedByDoc = [];
        foreach ($docPaths as $relativeDoc) {
            $path = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDoc);
            $doc = is_file($path) ? file_get_contents($path) : '';
            $doc = $doc === false ? '' : $doc;
            $documentedByDoc[$relativeDoc] = apiDocParseSignatures($doc, $class);

            $reflection = new ReflectionClass($class);
            $shortName = $reflection->getShortName();
            if (!str_contains($doc, $shortName)) {
                $errors[] = sprintf('%s: 类 %s 未出现在 %s', $class, $shortName, $relativeDoc);
            }

            foreach ($reflection->getReflectionConstants() as $constant) {
                if ($reflection->isEnum() || !$constant->isPublic()) {
                    continue;
                }
                if ($constant->getDeclaringClass()->getName() !== $reflection->getName()) {
                    continue;
                }
                if (preg_match('/\b' . preg_quote($constant->getName(), '/') . '\b/', $doc) !== 1) {
                    $errors[] = sprintf('%s::%s 常量未出现在 %s', $class, $constant->getName(), $relativeDoc);
                }
            }

            array_push($errors, ...apiDocEnumErrors($reflection, $doc, $relativeDoc));
        }

        $reflection = new ReflectionClass($class);
        $classFile = $reflection->getFileName();

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            $name = $method->getName();
            if (str_starts_with($name, '__') && $name !== '__construct') {
                continue;
            }

            $methodFile = $method->getFileName();
            if ($classFile !== false && $methodFile !== false && realpath($methodFile) !== realpath($classFile)) {
                continue;
            }
            if ($reflection->isEnum() && in_array($name, ['cases', 'from', 'tryFrom'], true)) {
                continue;
            }

            $missing = [];
            $drift = [];
            foreach ($documentedByDoc as $relativeDoc => $documented) {
                if (!array_key_exists($name, $documented)) {
                    $missing[] = $relativeDoc;

                    continue;
                }
                if (!in_array(apiDocReflectionSignature($method), $documented[$name], true)) {
                    $drift[$relativeDoc] = $documented[$name];
                }
            }

            if ($missing !== []) {
                $errors[] = sprintf('%s::%s() 未出现在 %s', $class, $name, implode('、', $missing));

                continue;
            }
            if ($drift === []) {
                continue;
            }

            $expected = apiDocReflectionSignature($method);
            $withoutDefaults = static fn (string $signature): string => (string) preg_replace('/\s*=\s*[^,)]+/', '', $signature);
            foreach ($drift as $relativeDoc => $candidates) {
                $kind = '签名漂移';
                foreach ($candidates as $candidate) {
                    if ($withoutDefaults($candidate) === $withoutDefaults($expected)) {
                        $kind = '默认值漂移';

                        break;
                    }
                }
                $errors[] = sprintf(
                    '%s::%s() %s：文档 %s，实际 %s（%s）',
                    $class,
                    $name,
                    $kind,
                    implode(' / ', $candidates),
                    $expected,
                    $relativeDoc
                );
            }
        }
    }

    return $errors;
}

/**
 * @param array<class-string, list<string>>|null $targets
 * @return list<string>
 */
function collectMissingApiDocs(string $root, ?array $targets = null): array
{
    return collectApiDocErrors($root, $targets);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if (PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__) {
    $errors = collectApiDocErrors(dirname(__DIR__));
    if ($errors !== []) {
        fwrite(STDERR, "API 文档与代码不一致：\n - " . implode("\n - ", $errors) . "\n");
        exit(1);
    }

    echo "API docs are in sync.\n";
}
