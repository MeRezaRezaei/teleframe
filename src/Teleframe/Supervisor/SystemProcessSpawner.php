<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Supervisor;

use RuntimeException;

/**
 * The shipped REAL process seam: proc_open + pipes, no shell.
 *
 * argv is passed as an array (PHP 7.4+ proc_open), so a process name or
 * argument containing shell metacharacters is never interpreted by a shell —
 * the supervisor runs commands, it does not evaluate them.
 *
 * Construction is INERT: the constructor allocates an id counter and nothing
 * else. proc_open happens only inside spawn(), which is only reached once the
 * Supervisor has decided a process should be running — so this class is safe
 * to bind at container boot and the standalone-smoke gate can construct it
 * without opening anything.
 *
 * Child stdio is /dev/null (a supervised worker is a daemon, not a terminal;
 * nothing is piped back to the supervisor — the ops surface reads the Redis
 * state instead, see OpsReadModel).
 */
final class SystemProcessSpawner implements ProcessSpawnerContract
{
    private int $nextId = 1;

    /**
     * Handle id => bookkeeping. Populated only by spawn(); isAlive() refreshes
     * the liveness bit from proc_get_status() and caches the exit code the
     * first time the child is seen down (proc_get_status() reports exitcode
     * -1 after the first call, so a single capture is deliberate).
     *
     * @var array<int, array{resource: mixed, running: bool, exitCode: int|null}>
     */
    private array $processes = [];

    public function spawn(ProcessSpec $spec): ProcessHandle
    {
        $descriptors = [
            0 => ['file', '/dev/null', 'r'],
            1 => ['file', '/dev/null', 'a'],
            2 => ['file', '/dev/null', 'a'],
        ];

        $env = $spec->env === [] ? null : [...$this->inheritedEnv(), ...$spec->env];

        $pipes = [];
        $resource = @proc_open($spec->command, $descriptors, $pipes, null, $env);

        if (! is_resource($resource)) {
            throw new RuntimeException(
                'Cannot start supervised process "'.$spec->name.'" ('.implode(' ', $spec->command).'): proc_open failed.'
            );
        }

        $handle = new ProcessHandle(
            id: $this->nextId++,
            name: $spec->name,
            pid: $this->status($resource)['pid'],
            opaque: $resource,
        );

        $this->processes[$handle->id] = [
            'resource' => $resource,
            'running' => true,
            'exitCode' => null,
        ];

        return $handle;
    }

    public function isAlive(ProcessHandle $handle): bool
    {
        $entry = $this->processes[$handle->id] ?? null;
        if ($entry === null || $entry['running'] === false) {
            return false;
        }

        $status = $this->status($entry['resource']);
        if ($status['running']) {
            return true;
        }

        $this->processes[$handle->id]['running'] = false;
        $this->processes[$handle->id]['exitCode'] = $this->exitCodeFrom($status['exitcode']);

        return false;
    }

    public function kill(ProcessHandle $handle): void
    {
        $entry = $this->processes[$handle->id] ?? null;
        if ($entry === null || $entry['running'] === false) {
            return;
        }

        // status() first: it refreshes the cached running bit, and a second
        // proc_get_status() call would report exitcode -1.
        $this->status($entry['resource']);
        @proc_terminate($entry['resource']);

        $deadline = microtime(true) + 5.0;
        $status = $this->status($entry['resource']);
        while ($status['running'] && microtime(true) < $deadline) {
            usleep(50_000);
            $status = $this->status($entry['resource']);
        }

        if ($status['running']) {
            @proc_terminate($entry['resource'], 9); // SIGKILL: last resort, then reap.
            $status = $this->status($entry['resource']);
        }

        $this->processes[$handle->id]['running'] = false;
        $this->processes[$handle->id]['exitCode'] = $this->exitCodeFrom($status['exitcode']);
        $this->reap($handle->id);
    }

    public function exitCode(ProcessHandle $handle): ?int
    {
        $entry = $this->processes[$handle->id] ?? null;
        if ($entry === null) {
            return null;
        }

        if ($entry['running'] === true) {
            $this->isAlive($handle);
            $entry = $this->processes[$handle->id];
        }

        if ($entry['running'] === true) {
            return null;
        }

        $this->reap($handle->id);

        return $entry['exitCode'];
    }

    /**
     * One normalized read of proc_get_status(). A dead or already-reaped
     * resource reports as not running with no exit code, so a caller never has
     * to re-check the resource it was handed.
     *
     * @return array{pid: int, running: bool, exitcode: int}
     */
    private function status(mixed $resource): array
    {
        if (! is_resource($resource)) {
            return ['pid' => 0, 'running' => false, 'exitcode' => -1];
        }

        $status = @proc_get_status($resource);

        return [
            'pid' => (int) $status['pid'],
            'running' => (bool) $status['running'],
            'exitcode' => (int) $status['exitcode'],
        ];
    }

    /**
     * proc_get_status() reports -1 for "unknown"; normalize to null so the ops
     * row can say "the exit code was not observed" instead of printing -1.
     */
    private function exitCodeFrom(int $code): ?int
    {
        return $code >= 0 ? $code : null;
    }

    /**
     * Reap an exited child exactly once (proc_close on an already-reaped
     * resource is a warning, not a no-op).
     */
    private function reap(int $id): void
    {
        $entry = $this->processes[$id] ?? null;
        if ($entry === null || $entry['resource'] === null) {
            return;
        }

        if (is_resource($entry['resource'])) {
            @proc_close($entry['resource']);
        }

        $this->processes[$id]['resource'] = null;
    }

    /**
     * @return array<string, string>
     */
    private function inheritedEnv(): array
    {
        $env = [];
        foreach ($_SERVER as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $env[$key] = $value;
            }
        }

        return $env;
    }
}
