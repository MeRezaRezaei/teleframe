<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel;

use MeRezaRezaei\Teleframe\Laravel\Console\TstoreCommand;
use MeRezaRezaei\Teleframe\Laravel\StoreBackupServiceProvider;
use MeRezaRezaei\Teleframe\Store\Queue\AmqpUploadQueue;
use MeRezaRezaei\Teleframe\Store\Queue\SyncUploadQueue;
use MeRezaRezaei\Teleframe\Store\Queue\UploadQueueContract;
use Orchestra\Testbench\TestCase;
use RuntimeException;

/**
 * Cycle 19 follow-up: `teleframe.store.backup.queue` was DECLARED and
 * documented ("sync|amqp — reuses the tstore upload queue seams") and read by
 * NOTHING. An operator set TELEFRAME_STORE_BACKUP_QUEUE, saw it in the
 * published config, and reasonably believed their backups became async
 * uploads. They did not.
 *
 * There is exactly ONE upload queue: DatabaseBackupService is built over the
 * tstore StoreService seam, and StoreService takes the UploadQueueContract in
 * its constructor. So the key decides which driver builds the shared
 * teleclient.tstore.queue — that is what these tests pin.
 */
final class BackupQueueDriverTest extends TestCase
{
    protected function getPackageProviders(mixed $app): array
    {
        return [StoreBackupServiceProvider::class];
    }

    private function resolveQueue(): UploadQueueContract
    {
        return $this->app->make(TstoreCommand::QUEUE_KEY);
    }

    public function test_the_declared_default_defers_to_the_tstore_queue_key(): void
    {
        // The shipped default ('sync') must not change behaviour for a host
        // that already picked a driver on the tstore key — the backup module
        // must NOT bind over that key, or a host's amqp tstore queue would be
        // silently swapped for an inline sync upload.
        //
        // The binding below stands in for the one TstoreCommand installs; the
        // provider is then registered over it, and the sentinel is asserted to
        // SURVIVE. (Binding the sentinel after registering would clobber the
        // provider's own binding and prove nothing about it.)
        $sentinel = new AmqpUploadQueue;
        $this->app['config']->set('teleframe.store.backup.queue', 'sync');
        $this->app['config']->set('teleframe.tstore.queue', 'amqp');
        $this->app->bind(TstoreCommand::QUEUE_KEY, static fn (): UploadQueueContract => $sentinel);

        (new StoreBackupServiceProvider($this->app))->register();

        self::assertSame($sentinel, $this->resolveQueue(), 'the sync default must leave the tstore queue binding untouched');
    }

    public function test_the_configured_amqp_driver_actually_builds_the_amqp_queue(): void
    {
        // Before the fix this key was read by nothing: the queue stayed sync
        // no matter what the operator configured.
        $this->app['config']->set('teleframe.store.backup.queue', 'amqp');
        $this->app['config']->set('teleframe.tstore.queue', 'sync');
        $this->app['config']->set('teleframe.tstore.amqp.host', '10.0.0.9');
        (new StoreBackupServiceProvider($this->app))->register();

        $queue = $this->resolveQueue();

        self::assertInstanceOf(AmqpUploadQueue::class, $queue, 'the declared queue driver must reach the queue — this is the key that was read by nothing');
        self::assertNotInstanceOf(SyncUploadQueue::class, $queue);
    }

    public function test_an_unknown_queue_driver_fails_loudly(): void
    {
        $this->app['config']->set('teleframe.store.backup.queue', 'carrier-pigeon');
        (new StoreBackupServiceProvider($this->app))->register();

        // Silently degrading to sync would leave the host believing backups
        // are queued while the dump uploads inline on the triggering request.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('expected sync|amqp');

        $this->resolveQueue();
    }
}
