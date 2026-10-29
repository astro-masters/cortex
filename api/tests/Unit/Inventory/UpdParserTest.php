<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Inventory;

use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\UpdParser;
use PHPUnit\Framework\TestCase;

final class UpdParserTest extends TestCase
{
    public static function xml(string $rows = '<СведТов НомСтр="1" НаимТов="Кабель" ОКЕИ_Тов="018" НаимЕдИзм="м" КолТов="2.500"/>'): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Файл ИдФайл="UPD-1" ВерсФорм="5.03"><Документ Функция="СЧФДОП"><СвСчФакт НомерДок="123" ДатаДок="26.02.2026"><СвПрод><ИдСв><СвЮЛУч НаимОрг="Продавец"/></ИдСв></СвПрод><СвПокуп><ИдСв><СвЮЛУч НаимОрг="Покупатель"/></ИдСв></СвПокуп></СвСчФакт><ТаблСчФакт>'.$rows.'</ТаблСчФакт></Документ></Файл>';
    }

    public function testSingleAndMultipleRowsPreserveAttributes(): void
    {
        $parser = new UpdParser();
        $single = $parser->parse(self::xml());
        self::assertSame('018', $single['lines'][0]['unitCode']);
        self::assertSame('2.500', $single['lines'][0]['quantity']);
        $multiple = $parser->parse(self::xml('<СведТов НомСтр="1" НаимТов="A" НаимЕдИзм="м" КолТов="1"/><СведТов НомСтр="2" НаимТов="B" НаимЕдИзм="м" КолТов="2"/>'));
        self::assertCount(2, $multiple['lines']);
    }

    public function testRejectsDtd(): void
    {
        $this->expectException(InventoryException::class);
        (new UpdParser())->parse('<!DOCTYPE Файл [<!ENTITY x SYSTEM "file:///etc/passwd">]>'.self::xml());
    }

    public function testRejectsDuplicateLineNumbers(): void
    {
        $result = (new UpdParser())->parse(self::xml('<СведТов НомСтр="1" НаимТов="A" НаимЕдИзм="м" КолТов="1"/><СведТов НомСтр="1" НаимТов="B" НаимЕдИзм="м" КолТов="2"/>'));
        self::assertNotEmpty($result['lines'][1]['validationErrors']);
    }

    public function testRejectsArchiveTraversal(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zip-test-');
        self::assertIsString($path);
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path, \ZipArchive::OVERWRITE));
        $zip->addFromString('../document.xml', self::xml());
        $zip->close();
        try {
            $this->expectException(InventoryException::class);
            (new UpdParser())->parse((string) file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    public function testRejectsMultipleDocuments(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zip-test-');
        self::assertIsString($path);
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path, \ZipArchive::OVERWRITE));
        $zip->addFromString('first.xml', self::xml());
        $zip->addFromString('second.xml', self::xml());
        $zip->close();
        try {
            $this->expectException(InventoryException::class);
            (new UpdParser())->parse((string) file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    public function testRejectsCorruptArchive(): void
    {
        $this->expectException(InventoryException::class);
        (new UpdParser())->parse("PK\x03\x04broken");
    }
}
