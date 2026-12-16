<?php

declare(strict_types=1);

namespace RoadRunner\PsrLogger;

use Psr\Log\InvalidArgumentException as PsrInvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerTrait;
use Psr\Log\LogLevel as PsrLogLevel;
use RoadRunner\Logger\Logger as AppLogger;
use RoadRunner\Logger\LogLevel;
use RoadRunner\PsrLogger\Context\DefaultProcessor;

/**
 * @api
 * @psalm-suppress ImmutableDependency Psalm charges `Stringable::__toString()` and app-logger calls with
 *     `write-refs`, a capability the psr/log stub leaves out of `LoggerInterface::log()`.
 */
class RpcLogger implements LoggerInterface
{
    use LoggerTrait;

    private readonly AppLogger $logger;
    private readonly \Closure $processor;

    public function __construct(AppLogger $logger, ?callable $processor = null)
    {
        $this->logger = $logger;
        $this->processor = ($processor ?? DefaultProcessor::createDefault())(...);
    }

    /**
     * @param mixed $level
     * @param array<array-key, mixed> $context
     * @psalm-assert non-empty-string|\Stringable|\BackedEnum|LogLevel $level
     *
     * @link https://www.php-fig.org/psr/psr-3/#5-psrlogloglevel
     */
    #[\Override]
    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $normalizedLevel = \strtolower(match (true) {
            \is_string($level) => $level,
            $level instanceof \Stringable => (string) $level,
            $level instanceof \BackedEnum => (string) $level->value,
            $level instanceof LogLevel => $level->name,
            default => throw new PsrInvalidArgumentException('Invalid log level type provided.'),
        });

        // Process context data for structured logging using the processor manager
        /** @var array<array-key, mixed> $processed A processor maps the context array to an array. */
        $processed = ($this->processor)($context);
        $processedContext = self::renameReservedKeys($processed);

        match ($normalizedLevel) {
            PsrLogLevel::EMERGENCY,
            PsrLogLevel::ALERT,
            PsrLogLevel::CRITICAL,
            PsrLogLevel::ERROR => $this->logger->error($message, $processedContext),
            PsrLogLevel::WARNING => $this->logger->warning($message, $processedContext),
            PsrLogLevel::NOTICE, PsrLogLevel::INFO => $this->logger->info($message, $processedContext),
            'log' => $this->logger->log($message, $processedContext),
            PsrLogLevel::DEBUG => $this->logger->debug($message, $processedContext),
            default => throw new PsrInvalidArgumentException("Invalid log level `$normalizedLevel` provided."),
        };
    }

    /**
     * RoadRunner writes attributes next to its own fields without deduplication, so a `level` attribute
     * would make a second `level` key, and JSON readers keep the last one.
     *
     * @param array<array-key, mixed> $context
     * @return array<array-key, mixed>
     */
    private static function renameReservedKeys(array $context): array
    {
        $result = [];
        /** @var mixed $value */
        foreach ($context as $key => $value) {
            $key = match ($key) {
                'time', 'level', 'msg', 'logger' => 'context.' . $key,
                default => $key,
            };
            /** @var mixed */
            $result[$key] = $value;
        }

        return $result;
    }
}
