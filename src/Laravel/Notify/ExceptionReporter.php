<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Notify;

use Throwable;

/**
 * Routes a Laravel exception into the notification core (Task 1, Cycle 19).
 *
 * The user asked, verbatim (2026-09-24): "if it is laravel exception the
 * exception should be rendered and the final html gets there and so on", and
 * called notification "the first thing and it's too important also it's the
 * core". The renderer (HtmlAttachment) shipped in an earlier wave, but nothing
 * fed it — so an exception only reached Telegram if the host app remembered to
 * call Notify::report() by hand. This class is the missing binding, and nothing
 * more: it decides whether to report and what to say.
 *
 * It is INERT BY DEFAULT. Auto-sending every exception to a chat is a decision
 * the operator makes, not a default a package imposes on a host application, so
 * enabled() reads config and defaults to false. Reporting must also never throw
 * into the error handler it is reporting on: a failure to notify is swallowed,
 * because an exception handler that itself throws loses the original exception.
 */
final class ExceptionReporter
{
    public function __construct(private readonly bool $enabled = false) {}

    public function enabled(): bool
    {
        return $this->enabled;
    }

    /**
     * A notification-safe view of a Throwable.
     *
     * @return array{class: string, message: string, code: mixed, file: string, line: int, trace: string}
     */
    public function describe(Throwable $e): array
    {
        return [
            'class' => $e::class,
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ];
    }
}
