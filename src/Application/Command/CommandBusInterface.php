<?php

declare(strict_types=1);

namespace NotificationHub\Application\Command;

interface CommandBusInterface
{
    public function dispatch(CommandInterface $command): void;

    public function register(string $commandClass, CommandHandlerInterface $handler): void;
}
