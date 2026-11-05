<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Console;

use Cortex\Module\Inventory\Application\Service\UpdParser;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\When;
use XMLWriter;
use ZipArchive;

#[When(env: 'dev')]
#[AsCommand(name: 'inventory:generate-upd-fixtures', description: 'Создать тестовые УПД для загрузки остатков')]
final class GenerateUpdFixturesCommand extends Command
{
    /** @var array<string, list<array{string, string, int}>> */
    private const array PRODUCTS = [
        'materials' => [
            ['Кабель ВВГнг 3х2,5', 'пог. м', 240],
            ['Труба полипропиленовая 25 мм', 'пог. м', 90],
            ['Гипсокартон 12,5 мм', 'м2', 65],
            ['Штукатурка гипсовая', 'кг', 400],
            ['Грунтовка глубокого проникновения', 'л', 80],
            ['Плиточный клей', 'кг', 300],
            ['Утеплитель минеральная вата', 'м2', 120],
            ['Доска обрезная 50х150 мм', 'пог. м', 75],
            ['Профиль направляющий 27х28 мм', 'пог. м', 110],
            ['Краска водоэмульсионная', 'л', 60],
        ],
        'consumables' => [
            ['Перчатки строительные с ПВХ покрытием', 'шт', 100],
            ['Круг отрезной по металлу 125 мм', 'шт', 80],
            ['Круг шлифовальный 125 мм', 'шт', 55],
            ['Болт М8х40', 'шт', 250],
            ['Гайка М8', 'шт', 300],
            ['Саморез по металлу 3,5х25', 'шт', 500],
            ['Дюбель 6х40', 'шт', 400],
            ['Сверло по бетону 8 мм', 'шт', 30],
            ['Лента малярная 48 мм', 'шт', 45],
            ['Наждачная бумага Р120', 'шт', 90],
        ],
        'tools' => [
            ['Пила циркулярная 190 мм', 'шт', 3],
            ['Болгарка 125 мм', 'шт', 5],
            ['Шпатель фасадный 450 мм', 'шт', 12],
            ['Шпатель малярный 100 мм', 'шт', 18],
            ['Шуруповерт аккумуляторный', 'шт', 7],
            ['Перфоратор SDS-plus', 'шт', 4],
            ['Уровень строительный 600 мм', 'шт', 9],
            ['Рулетка 5 м', 'шт', 15],
            ['Ключ разводной 250 мм', 'шт', 6],
            ['Ножовка по дереву 450 мм', 'шт', 8],
        ],
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
        private readonly UpdParser $parser,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('documents-per-type', null, InputOption::VALUE_REQUIRED, 'Число документов каждого типа (от 1 до 20).', '3');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $option = $input->getOption('documents-per-type');
        if (!is_string($option) || !preg_match('/^(?:[1-9]|1[0-9]|20)$/D', $option)) {
            $output->writeln('<error>Укажите --documents-per-type от 1 до 20.</error>');

            return self::INVALID;
        }

        $directory = $this->projectDir.'/var/storage/upd-fixtures/'.date('Ymd-His').'-'.bin2hex(random_bytes(4));
        if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
            $output->writeln('<error>Не удалось создать каталог для тестовых УПД.</error>');

            return self::FAILURE;
        }

        $runId = basename($directory);
        foreach (self::PRODUCTS as $type => $products) {
            for ($index = 1; $index <= (int)$option; ++$index) {
                $name = sprintf('%s-%02d', $type, $index);
                $xml = $this->buildXml($runId, $type, $index, $products);
                $this->parser->parse($xml);
                $xmlPath = $directory.'/'.$name.'.xml';
                if (file_put_contents($xmlPath, $xml) === false) {
                    $output->writeln('<error>Не удалось записать XML: '.$xmlPath.'</error>');

                    return self::FAILURE;
                }

                $zipPath = $directory.'/'.$name.'.zip';
                $zip = new ZipArchive();
                if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    $output->writeln('<error>Не удалось создать архив: '.$zipPath.'</error>');

                    return self::FAILURE;
                }
                try {
                    if (!$zip->addFromString($name.'.xml', $xml)) {
                        $output->writeln('<error>Не удалось добавить XML в архив: '.$zipPath.'</error>');

                        return self::FAILURE;
                    }
                } finally {
                    $zip->close();
                }
                $contents = file_get_contents($zipPath);
                if ($contents === false) {
                    $output->writeln('<error>Не удалось проверить архив: '.$zipPath.'</error>');

                    return self::FAILURE;
                }
                $this->parser->parse($contents);
            }
        }

        $output->writeln(sprintf('Создано %d УПД в XML и ZIP: %s', count(self::PRODUCTS) * (int)$option, $directory));

        return self::SUCCESS;
    }

    /** @param list<array{string, string, int}> $products */
    private function buildXml(string $runId, string $type, int $index, array $products): string
    {
        $selectedProducts = $products;
        shuffle($selectedProducts);
        $lineCount = random_int(10, 20);
        while (count($selectedProducts) < $lineCount) {
            $selectedProducts[] = $products[array_rand($products)];
        }
        shuffle($selectedProducts);
        $testNumbers = [];

        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('Файл');
        $xml->writeAttribute('ИдФайл', 'CORTEX-DEV-'.$runId.'-'.$type.'-'.$index);
        $xml->writeAttribute('ВерсФорм', '5.03');
        $xml->startElement('Документ');
        $xml->writeAttribute('Функция', 'ДОП');
        $xml->startElement('СвСчФакт');
        $xml->writeAttribute('НомерДок', 'DEV-'.$runId.'-'.$type.'-'.$index);
        $xml->writeAttribute('ДатаДок', date('d.m.Y'));
        foreach (['СвПрод' => 'Тестовый поставщик', 'СвПокуп' => 'Тестовый покупатель'] as $element => $title) {
            $xml->startElement($element);
            $xml->startElement('ИдСв');
            $xml->startElement('СвЮЛУч');
            $xml->writeAttribute('НаимОрг', $title);
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
        $xml->startElement('ТаблСчФакт');
        foreach ($selectedProducts as $position => [$title, $unit, $quantity]) {
            do {
                $testNumber = random_int(100000, 999999999);
            } while (isset($testNumbers[$testNumber]));
            $testNumbers[$testNumber] = true;

            $xml->startElement('СведТов');
            $xml->writeAttribute('НомСтр', (string)($position + 1));
            $xml->writeAttribute('НаимТов', $title.' TEST-'.$testNumber);
            $xml->writeAttribute('НаимЕдИзм', $unit);
            $xml->writeAttribute('КолТов', (string)($quantity + $index - 1));
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
