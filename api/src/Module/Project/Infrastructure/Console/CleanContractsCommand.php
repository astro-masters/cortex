<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Console;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'project:dev:clean-contracts', description: 'Удаляет договоры, связанные сметы, склады и попытки импорта в dev.')]
final class CleanContractsCommand extends Command
{
    public function __construct(private readonly Connection $connection, private readonly KernelInterface $kernel)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Выполнить очистку без интерактивного подтверждения.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->kernel->getEnvironment() !== 'dev') {
            $io->error('Команда не доступна');

            return Command::FAILURE;
        }

        $io->note('Будут удалены склады договоров, их документы, движения и остатки, а также все версии смет, связанные с импортами. Товары и файлы сохранятся.');

        if (!$input->getOption('force') && (!$input->isInteractive() || !$io->confirm('Удалить все договоры, связанные сметы и склады, а также все попытки импорта?', false))) {
            $io->warning('Очистка отменена. Для неинтерактивного запуска используйте --force.');

            return Command::FAILURE;
        }

        $this->connection->beginTransaction();
        try {
            $this->connection->executeStatement('LOCK TABLE estimate_import, background_task IN SHARE ROW EXCLUSIVE MODE');
            $active = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM estimate_import i JOIN background_task t ON t.id = i.task_id WHERE t.state IN ('queued', 'running') OR i.state IN ('queued', 'publishing')");
            if ($active > 0) {
                $this->connection->rollBack();
                $io->error('Есть незавершённые импорты. Дождитесь их завершения и повторите команду.');

                return Command::FAILURE;
            }

            $this->connection->executeStatement('DELETE FROM estimate_position_product WHERE estimate_position_id IN (SELECT id FROM estimate_position)');
            $this->connection->executeStatement('DELETE FROM estimate_position_work WHERE estimate_position_id IN (SELECT id FROM estimate_position)');
            $this->connection->executeStatement('DELETE FROM estimate_version');
            $this->connection->executeStatement("DELETE FROM background_task_outbox o WHERE EXISTS (SELECT 1 FROM estimate_import i WHERE o.payload LIKE '%' || CAST(i.task_id AS text) || '%')");
            $this->connection->executeStatement('DELETE FROM background_task WHERE id IN (SELECT task_id FROM estimate_import)');
            $imports = $this->connection->executeStatement('DELETE FROM estimate_import');
            $estimates = $this->connection->executeStatement('DELETE FROM estimate WHERE contract_id IS NOT NULL');
            $this->connection->executeStatement('DELETE FROM project_contract_document');
            $this->connection->executeStatement('DELETE FROM inventory_stock_movement WHERE warehouse_product_id IN (SELECT wp.id FROM inventory_warehouse_product wp JOIN inventory_warehouse w ON w.id = wp.warehouse_id WHERE w.contract_id IS NOT NULL) OR document_line_id IN (SELECT l.id FROM inventory_document_line l JOIN inventory_document d ON d.id = l.document_id JOIN inventory_warehouse w ON w.id = d.warehouse_id WHERE w.contract_id IS NOT NULL)');
            $this->connection->executeStatement('DELETE FROM inventory_stock_balance WHERE warehouse_product_id IN (SELECT wp.id FROM inventory_warehouse_product wp JOIN inventory_warehouse w ON w.id = wp.warehouse_id WHERE w.contract_id IS NOT NULL)');
            $this->connection->executeStatement('UPDATE inventory_document SET reverses_document_id = NULL WHERE warehouse_id IN (SELECT id FROM inventory_warehouse WHERE contract_id IS NOT NULL)');
            $this->connection->executeStatement('DELETE FROM inventory_document WHERE warehouse_id IN (SELECT id FROM inventory_warehouse WHERE contract_id IS NOT NULL)');
            $this->connection->executeStatement('DELETE FROM inventory_warehouse_product WHERE warehouse_id IN (SELECT id FROM inventory_warehouse WHERE contract_id IS NOT NULL)');
            $warehouses = $this->connection->executeStatement('DELETE FROM inventory_warehouse WHERE contract_id IS NOT NULL');
            $contracts = $this->connection->executeStatement('DELETE FROM project_contract');
            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }

        $io->success(sprintf('Удалено договоров: %d, смет: %d, импортов: %d, складов: %d.', $contracts, $estimates, $imports, $warehouses));

        return Command::SUCCESS;
    }
}
