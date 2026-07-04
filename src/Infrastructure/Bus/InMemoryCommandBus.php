<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Bus;

use NotificationHub\Application\Command\CommandBusInterface;
use NotificationHub\Application\Command\CommandHandlerInterface;
use NotificationHub\Application\Command\CommandInterface;

final class InMemoryCommandBus implements CommandBusInterface
{
    /** @var array<class-string<CommandInterface>, CommandHandlerInterface> */
    private array $handlers = [];

    public function dispatch(CommandInterface $command): void
    {
        $commandClass = get_class($command);
        
        if (!isset($this->handlers[$commandClass])) {
            throw new \InvalidArgumentException("No handler registered for command {$commandClass}");
        }

        $this->handlers[$commandClass]->handle($command);
    }

    public function register(string $commandClass, CommandHandlerInterface $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }
}
