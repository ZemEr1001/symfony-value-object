<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Command;


use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle;

#[AsCommand(
    name: 'debug:value-object:types',
    description: 'Debug mapping types ValueObject to doctrine type',
)]
final class DebugValueObjectTypesCommand extends Command
{
    public function __construct(
        #[Autowire(param: DoctrineValueObjectBundle::PARAM_VALUE_OBJECT_TYPES)]
        private readonly array $types,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Маппинг');
        $table = new Table($output);
        $table->setHeaders(['Название типа', 'класс Value Object', 'класс Doctrine Type']);
        foreach ($this->types as $name => $types) {
            $table->addRow([$name, $types['value_object_class'], $types['type_class']]);
        }

        $table->render();

        return Command::SUCCESS;
    }
}

