<p align="center">
    <a href="https://roadrunner.dev"><picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://github.com/roadrunner-server/.github/assets/8040338/e6bde856-4ec6-4a52-bd5b-bfe78736c1ff">
        <img alt="RoadRunner" src="https://github.com/roadrunner-server/.github/assets/8040338/040fb694-1dd3-4865-9d29-8e0748c2c8b8" style="width: 6in; display: block">
    </picture></a>
</p>

<p align="center">PSR-3 logger that writes to RoadRunner's logs over RPC</p>

<div align="center">

[![Documentation](https://img.shields.io/badge/Documentation-blue?style=for-the-badge&logo=gitbook&logoColor=white)](https://docs.roadrunner.dev/docs/logging-and-observability/applogger)
[![Sponsor](https://img.shields.io/static/v1?style=for-the-badge&label=&message=Sponsor&logo=githubsponsors&logoColor=white&color=%23EA4AAA)](https://github.com/sponsors/roadrunner-server)

[![Psalm Level](https://shepherd.dev/github/roadrunner-php/psr-logger/level.svg)](https://shepherd.dev/github/roadrunner-php/psr-logger)
[![Type Coverage](https://shepherd.dev/github/roadrunner-php/psr-logger/coverage.svg)](https://shepherd.dev/github/roadrunner-php/psr-logger)
[![Codecov](https://codecov.io/gh/roadrunner-php/psr-logger/branch/1.x/graph/badge.svg)](https://app.codecov.io/gh/roadrunner-php/psr-logger/tree/1.x)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Froadrunner-php%2Fpsr-logger%2F1.x)](https://dashboard.stryker-mutator.io/reports/github.com/roadrunner-php/psr-logger/1.x)

</div>

<br />

A PSR-3 compatible logger implementation that integrates with RoadRunner's logging system via RPC calls. This package provides a bridge between PSR-3 logging standards and RoadRunner's centralized logging infrastructure.

## Get Started

### Installation

```bash
composer require roadrunner/psr-logger
```

[![PHP](https://img.shields.io/packagist/php-v/roadrunner/psr-logger.svg?style=flat-square&logo=php)](https://packagist.org/packages/roadrunner/psr-logger)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/roadrunner/psr-logger.svg?style=flat-square&logo=packagist)](https://packagist.org/packages/roadrunner/psr-logger)
[![License](https://img.shields.io/packagist/l/roadrunner/psr-logger.svg?style=flat-square)](LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/roadrunner/psr-logger.svg?style=flat-square)](https://packagist.org/packages/roadrunner/psr-logger/stats)

### Configuration

The logger sends messages over RPC to the RoadRunner AppLogger plugin, so RPC must be enabled in `.rr.yaml`. The `app` logs channel controls the output format and the minimum level:

```yaml
rpc:
  listen: tcp://127.0.0.1:6001

logs:
  channels:
    app:
      level: debug
```

### Basic Setup

```php
use RoadRunner\Logger\Logger as AppLogger;
use RoadRunner\PsrLogger\RpcLogger;

// Initialize the RoadRunner app logger
$rpc = \Spiral\Goridge\RPC\RPC::create('tcp://127.0.0.1:6001');
$appLogger = new AppLogger($rpc);

// Create the PSR-3 compatible logger
$logger = new RpcLogger($appLogger);
```

### Logging Examples

```php
// Basic logging with different levels
$logger->emergency('System is unusable');
$logger->alert('Action must be taken immediately');
$logger->critical('Critical conditions');
$logger->error('Runtime errors');
$logger->warning('Warning conditions');
$logger->notice('Normal but significant condition');
$logger->info('Informational messages');
$logger->debug('Debug-level messages');

// Logging with context data
$logger->info('User logged in', [
    'user_id' => 123,
    'ip_address' => '192.168.1.1',
    'user_agent' => 'Mozilla/5.0...'
]);

// Using the generic log method
$logger->log(\Psr\Log\LogLevel::ERROR, 'Something went wrong', [
    'exception' => $exception, // sent as class, message, code, file, line and trace
]);
```

## RPC Logger vs STDERR Logger

The RPC logger provides several advantages over RoadRunner's built-in STDERR Logger:

- **Log Level Control**: RPC Logger controls the actual log level sent to RoadRunner server, ensuring proper level filtering and display in RoadRunner logs. Messages from STDERR Logger are processed by RoadRunner with `info` level.
- **Context Support**: RPC logger sends each context value as a separate attribute of the log entry. STDERR Logger appends the whole context to the message text as JSON.

## Log Levels

### Supported Log Level Types

The logger accepts log levels in multiple formats:
- **String values**: `'error'`, `'warning'`, `'info'`, `'debug'`
- **PSR-3 constants**: `\Psr\Log\LogLevel::ERROR`, `\Psr\Log\LogLevel::WARNING`
- **Stringable objects**: Any object implementing `\Stringable` interface
- **BackedEnum values**: PHP 8.1+ backed enums with string values
- **RoadRunner levels**: `\RoadRunner\Logger\LogLevel` enum cases from `roadrunner/app-logger`

```php
// String levels
$logger->log('error', 'Error message');

// PSR-3 constants
$logger->log(\Psr\Log\LogLevel::WARNING, 'Warning message');

// BackedEnum example
enum LogLevel: string
{
    case Error = 'error';
    case Warning = 'warning';
    case Info = 'info';
    case Debug = 'debug';
}

$logger->log(LogLevel::Error, 'Error via enum');
```

### Log Level Mapping

The logger maps PSR-3 log levels to RoadRunner logging methods as follows:

| PSR-3 Level | RoadRunner Method |
|-------------|-------------------|
| emergency   | error             |
| alert       | error             |
| critical    | error             |
| error       | error             |
| warning     | warning           |
| notice      | info              |
| info        | info              |
| debug       | debug             |
| log         | log               |

## Context Handling

The logger supports structured logging with context arrays. Context data is processed by a context processor before being passed to the underlying RoadRunner logger.

A value that cannot be encoded never costs you the entry: the app-logger client replaces it. Invalid UTF-8 in the message and in context strings, keys and arrays at any depth becomes `U+FFFD`, and a `NAN`, `INF` or `-INF` value is sent as a string. With a custom processor, what JSON cannot hold inside an array is replaced as well: a reference cycle or a resource becomes `null`, a non-finite float or a pure enum becomes `0`. If `jsonSerialize()` or `__toString()` of a value throws, the attribute holds the type of the value and the exception message.

Context keys `time`, `level`, `msg` and `logger` are sent as `context.time`, `context.level` and so on: RoadRunner prints attributes next to its own fields with these names, and a duplicate key would override the real time, level or message in JSON readers.

### Default Context Processor

By default, `RpcLogger` uses `DefaultProcessor` which can handle:

- Scalar values (string, int, float, bool)
- Arrays and nested arrays
- Resources (converted to resource type description)
- Objects via built-in object processors, tried in this order (the first one that accepts the object wins):
  - **DateTimeProcessor**: Converts `\DateTimeInterface` objects to ISO 8601 format (ATOM)
  - **ThrowableProcessor**: Converts exceptions/errors to structured arrays with class, message, code, file, line, trace and the `previous` exception. The trace is one string with a line per frame as in `getTraceAsString()`, without arguments, cut to 8 frames by default and then ending with `... N more` for the dropped ones: pass another number to `new ThrowableProcessor(...)` and add it with `withObjectProcessors()` to change it
  - **JsonSerializableProcessor**: Converts `\JsonSerializable` objects to the data their `jsonSerialize()` returns, without the `@class` marker. The data goes through the same processors, so a date in it is formatted as above rather than as `json_encode()` would do it. An object that is also `\Stringable` is logged as this data, not as its string
  - **StringableProcessor**: Converts `\Stringable` objects to their string representation
  - **FallbackProcessor**: Converts any other objects to arrays with class name and public properties. Reference cycles are cut: a property pointing back to the object itself or to an object that contains it is left out, and an object reached again through an array is exported as its class name only

Arrays and objects nested deeper than 10 levels, counting the context array itself as the first one, are replaced with the notice `Over 10 levels deep, aborting normalization`, and an array keeps its first 1000 items, followed by a `...` key with the notice `Over 1000 items (N total), aborting normalization`. This keeps large object graphs and arrays that reference themselves from flooding the log. A `\JsonSerializable` object takes one level, and one more for the array if its `jsonSerialize()` returns one. Both limits can be changed:

```php
$processor = DefaultProcessor::createDefault()
    ->withMaxDepth(5)
    ->withMaxItems(100);
```

```php
$logger->info('Order processed', [
    'order_id' => 12345,
    'customer' => [
        'id' => 67890,
        'email' => 'customer@example.com'
    ],
    'amount' => 99.99,
    'processed_at' => new \DateTime(),
    'metadata' => [
        'source' => 'web',
        'campaign' => 'summer_sale'
    ]
]);
```

### Flat Context

RoadRunner gets every context value as a string, so a nested array arrives as one JSON string: `customer={"id":67890,"email":"customer@example.com"}`. `FlattenProcessor` runs another processor, `DefaultProcessor` by default, and turns nested maps into dot-separated keys, so each value becomes an attribute of its own:

```php
use RoadRunner\PsrLogger\Context\FlattenProcessor;

$logger = new RpcLogger($appLogger, new FlattenProcessor());

// customer.id=67890 customer.email=customer@example.com tags=["new","vip"]
$logger->info('Order processed', [
    'customer' => ['id' => 67890, 'email' => 'customer@example.com'],
    'tags' => ['new', 'vip'],
]);
```

An array whose first key is an integer stays JSON: a list, including one with gaps after `array_filter()` or cut by the item limit. When two keys collide, as `a.b` and `['a' => ['b' => …]]` do, the first one wins. To flatten a customized processor, pass it in: `new FlattenProcessor($processor)`.

### Extending DefaultProcessor

The recommended approach is to extend `DefaultProcessor` with custom object processors using the `withObjectProcessors()` method. This allows you to add your own object handling while keeping all the built-in processors.

```php
use RoadRunner\PsrLogger\Context\DefaultProcessor;
use RoadRunner\PsrLogger\Context\ObjectProcessor;

/**
 * @implements ObjectProcessor<ActiveRecord>
 */
class EntityProcessor implements ObjectProcessor
{
    public function canProcess(object $value): bool
    {
        return $value instanceof ActiveRecord;
    }

    public function process(object $value, callable $processor): mixed
    {
        return $processor($value->toArray());
    }
}

// Extend default processor with your custom processor
$processor = DefaultProcessor::createDefault()
    ->withObjectProcessors(new EntityProcessor());

$logger = new RpcLogger($appLogger, $processor);

// Now entity objects will be automatically converted to arrays with essential data
$logger->info('Order created', [
    'user' => $user,     // User entity instance
    'order' => $order,   // Order entity instance
]);
```

> [!NOTE]
> Custom processors added via `withObjectProcessors()` are placed **before** the built-in processors.
> This means your custom processors take precedence and can override the default behavior for specific object types.

```php
// Add multiple custom processors at once
$processor = DefaultProcessor::createDefault()
    ->withObjectProcessors(
        new EntityProcessor(),
        new MoneyProcessor(),
        new CustomValueObjectProcessor(),
    );

$logger = new RpcLogger($appLogger, $processor);
```

You can also start with an empty processor and add only the processors you need:

```php
use RoadRunner\PsrLogger\Context\ObjectProcessor\DateTimeProcessor;

// Create empty processor and add only specific processors
$processor = DefaultProcessor::create()
    ->withObjectProcessors(
        new DateTimeProcessor(),
        new EntityProcessor()
    );

$logger = new RpcLogger($appLogger, $processor);
```

### Custom Context Processor

For advanced use cases, you can provide a completely custom context processor to the `RpcLogger` constructor:

```php
use RoadRunner\Logger\Logger as AppLogger;
use RoadRunner\PsrLogger\RpcLogger;

// Using a completely custom processor
$customProcessor = function (mixed $context): mixed {
    // Your custom processing logic
    return $context;
};
$logger = new RpcLogger($appLogger, $customProcessor);
```
