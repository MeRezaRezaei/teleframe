<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Notify;

use InvalidArgumentException;
use MeRezaRezaei\Teleframe\Bot\Services\BotClient;
use MeRezaRezaei\Teleframe\Message\FilesystemCache;
use MeRezaRezaei\Teleframe\Message\MessageCompiler;
use MeRezaRezaei\Teleframe\Message\MessageFactory;
use MeRezaRezaei\Teleframe\Message\MessagePlanValidator;
use MeRezaRezaei\Teleframe\Store\ResilientCall;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * THE ONE shared send process (design §0/§5, spec G5/G11): builds the message
 * through the existing `src/Teleframe/Message/` pipeline — MessageFactory →
 * MessageCompiler (FilesystemCache-backed) → MessagePlanValidator as the plan
 * gate — then sends through the bot transport (Bot API) wrapped in
 * ResilientCall (flood cap 120s, rethrow beyond; the queue/worker owns long
 * waits). Whether the send was triggered by a bot service or the notifier,
 * this process is byte-identical past the facade.
 *
 * Pipeline calls (per wave contract):
 *   - `MessageFactory::media()`  → `MessageCompiler::compileFrom()` — the Q14
 *     closure fallback: a dynamic notification text can never be a named
 *     template artifact, so the plan is built (validated, uncached) per send.
 *   - `MessagePlanValidator::assertPlanValid()` — the plan gate: NotifySender
 *     feeds assertPlanValid-compatible plans only (design §12).
 *   - `FilesystemCache`          — the compiler's PSR-16 store, reachable via
 *     `cacheStore()` (the same store named-template sends share).
 *
 * Failure posture (spec §7): every failure is logged through the PSR-3 logger
 * at `error` and ALWAYS rethrown — logging never swallows; the notify queue's
 * retry/dead-letter owns recovery, never a silent drop.
 *
 * Plain-PHP constructible: constructor wires the compiler, the transport and
 * the resilience wrapper; no container calls inside.
 */
final class NotificationSender
{
    private readonly MessageFactory $messages;

    private readonly ResilientCall $resilient;

    public function __construct(
        private readonly MessageCompiler $compiler,
        private readonly BotClient $bot,
        private readonly ?LoggerInterface $logger = null,
        int $maxFloodWaitSeconds = 120,
        int $maxAttempts = 3,
        ?callable $sleep = null,
    ) {
        $this->messages = new MessageFactory($compiler);

        $this->resilient = new ResilientCall(
            fn (string $method, array $params): array => $this->bot->call($method, $params),
            null,
            $maxFloodWaitSeconds,
            $maxAttempts,
            $sleep,
        );
    }

    /**
     * Build the entity plan for one notification text through the message
     * pipeline and return the validated plan.
     *
     * @return array{text: string, entities: list<array<string, mixed>>, reply_markup?: array<string, mixed>}
     */
    public function plan(string $text, string $label = 'notify'): array
    {
        $plan = $this->messages->media(
            $label,
            static fn (array $data): array => ['text' => (string) $data['text']],
            ['text' => $text],
        );

        return MessagePlanValidator::assertPlanValid($plan);
    }

    /**
     * Send one notification: build the message via the pipeline, then ship it
     * through the bot transport. With an attachment the send becomes
     * `sendDocument` (caption = the brief message, design §7); without one it
     * is `sendMessage` with the parsed entity plan. Both route through the
     * ResilientCall wrapper.
     *
     * @param  array{chat?: int|string, thread_id?: int|null}  $target
     * @param  array{name: string, path: string, mime: string, bytes: int}|null  $attachment
     * @return array<string, mixed> the Bot API response; the sender rethrows on failure
     *
     * @throws InvalidArgumentException when the target has no chat
     * @throws Throwable ALWAYS — failures are logged at `error` and rethrown
     */
    public function send(string $text, array $target, ?array $attachment = null, string $label = 'notify'): array
    {
        if (! array_key_exists('chat', $target)) {
            throw new InvalidArgumentException('Notification target needs a chat (int|string).');
        }

        $chat = $target['chat'];
        $threadId = $target['thread_id'] ?? null;

        try {
            $params = [
                'chat_id' => $chat,
                'message_thread_id' => $threadId,
            ];

            if ($attachment !== null) {
                $params['document'] = $attachment['path'];
                $params['caption'] = $text;

                return ($this->resilient)('sendDocument', $params);
            }

            $plan = $this->plan($text, $label);
            $params['text'] = $plan['text'];
            if ($plan['entities'] !== []) {
                $params['entities'] = $plan['entities'];
            }

            return ($this->resilient)('sendMessage', $params);
        } catch (Throwable $throwable) {
            $this->logger?->error('teleframe.notify: send failed', [
                'exception' => $throwable,
                'chat' => $chat,
                'text_length' => strlen($text),
                'attachment' => $attachment !== null,
            ]);

            throw $throwable;
        }
    }

    /** The FilesystemCache store backing this sender's message compiler. */
    public function cacheStore(): FilesystemCache
    {
        return $this->compiler->cacheStore();
    }
}
