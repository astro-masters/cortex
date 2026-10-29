<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Encoder\XmlEncoder;

final class UpdParser
{
    private const MAX_FILE = 20_000_000;

    /** @return array<string, mixed> */
    public function parse(string $contents): array
    {
        if (strlen($contents) > self::MAX_FILE || $contents === '') {
            throw $this->invalid('Размер файла недопустим.');
        }
        $xmls = str_starts_with($contents, "PK\x03\x04") ? $this->archive($contents) : [$contents];
        $documents = [];
        foreach ($xmls as $xml) {
            $decoded = $this->decode($xml);
            if (($decoded['@ВерсФорм'] ?? null) === '5.03' && isset($decoded['Документ']['СвСчФакт'], $decoded['Документ']['ТаблСчФакт']['СведТов'])) {
                $documents[] = $decoded;
            }
        }
        if (count($documents) !== 1) {
            throw $this->invalid(count($documents) === 0 ? 'УПД формата 5.03 не найден.' : 'В файле найдено несколько УПД; выберите отдельный документ.');
        }
        $file = $documents[0];
        $document = $file['Документ'];
        $invoice = $document['СвСчФакт'];
        $function = $document['@Функция'] ?? '';
        $date = \DateTimeImmutable::createFromFormat('!d.m.Y', (string) ($invoice['@ДатаДок'] ?? ''));
        if (!in_array($function, ['СЧФДОП', 'ДОП'], true) || !is_string($invoice['@НомерДок'] ?? null) || trim($invoice['@НомерДок']) === '' || mb_strlen($invoice['@НомерДок']) > 100 || !$date || $date->format('d.m.Y') !== ($invoice['@ДатаДок'] ?? null) || empty($invoice['СвПрод']['ИдСв']) || empty($invoice['СвПокуп']['ИдСв']) || empty($file['@ИдФайл']) || mb_strlen((string) $file['@ИдФайл']) > 500) {
            throw $this->invalid('В УПД отсутствуют обязательные реквизиты.');
        }
        $rows = $document['ТаблСчФакт']['СведТов'];
        $rows = isset($rows['@НомСтр']) ? [$rows] : $rows;
        if (!is_array($rows) || $rows === [] || count($rows) > 10000) {
            throw $this->invalid('Количество строк УПД недопустимо.');
        }
        $lines = [];
        $numbers = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw $this->invalid('Некорректная строка УПД.');
            }
            $number = (string) ($row['@НомСтр'] ?? '');
            $title = trim((string) ($row['@НаимТов'] ?? ''));
            $unit = trim((string) ($row['@НаимЕдИзм'] ?? $row['@ОКЕИ_Тов'] ?? ''));
            $quantity = (string) ($row['@КолТов'] ?? '');
            $errors = [];
            if ($number === '' || isset($numbers[$number]) || strlen($number) > 100) {
                $errors[] = 'Номер строки отсутствует, повторяется или слишком длинный.';
            }
            if ($title === '' || mb_strlen($title) > 1000) {
                $errors[] = 'Название отсутствует или слишком длинное.';
            }
            if ($unit === '' || mb_strlen($unit) > 255) {
                $errors[] = 'Единица отсутствует или слишком длинная.';
            }
            if (!is_numeric($quantity) || !preg_match('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,4})?$/D', $quantity) || bccomp($quantity, '0', 4) <= 0) {
                $errors[] = 'Количество должно быть положительным числом с точностью до 4 знаков.';
            }
            foreach (['@ЦенаТов', '@СтТовБезНДС', '@СтТовУчНал'] as $field) {
                if (isset($row[$field]) && !preg_match('/^\d{1,16}(?:\.\d{1,6})?$/D', (string) $row[$field])) {
                    $errors[] = 'Некорректное числовое значение '.$field.'.';
                }
            }
            if (mb_strlen((string) ($row['@НалСт'] ?? '')) > 100) {
                $errors[] = 'Некорректная ставка НДС.';
            }
            $numbers[$number] = true;
            $lines[] = ['sourceLineNumber' => $number, 'title' => $title, 'sourceUnit' => $unit, 'unitCode' => (string) ($row['@ОКЕИ_Тов'] ?? ''), 'quantity' => $quantity, 'price' => $row['@ЦенаТов'] ?? null, 'vat' => $row['@НалСт'] ?? null, 'validationErrors' => $errors];
        }
        return ['fileHash' => hash('sha256', $contents), 'externalId' => $file['@ИдФайл'], 'number' => $invoice['@НомерДок'], 'date' => $date->format('Y-m-d'), 'seller' => $invoice['СвПрод']['ИдСв'], 'buyer' => $invoice['СвПокуп']['ИдСв'], 'lines' => $lines, 'warnings' => ['Подпись файла не проверена.']];
    }

    /** @return list<string> */
    private function archive(string $contents): array
    {
        $path = tempnam(sys_get_temp_dir(), 'upd-');
        if ($path === false || file_put_contents($path, $contents) === false) {
            throw $this->invalid('Не удалось прочитать архив.');
        }
        $zip = new \ZipArchive();
        $opened = false;
        try {
            $opened = $zip->open($path) === true;
            if (!$opened || $zip->numFiles > 100) {
                throw $this->invalid('Архив повреждён или содержит слишком много файлов.');
            }
            $xmls = [];
            $seen = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    throw $this->invalid('Не удалось прочитать запись архива.');
                }
                $name = str_replace('\\', '/', $stat['name']);
                $parts = explode('/', $name);
                $size = $stat['size'];
                $total += $size;
                if (str_starts_with($name, '/') || preg_match('/^[a-z]:/i', $name) || in_array('..', $parts, true) || in_array('.', $parts, true) || count($parts) > 8 || isset($seen[mb_strtolower($name)]) || $stat['encryption_method'] !== 0 || $size > self::MAX_FILE || $total > self::MAX_FILE || ($size > 0 && ($stat['comp_size'] === 0 || $size / $stat['comp_size'] > 100)) || preg_match('/\.(zip|7z|rar|tar|gz)$/i', $name)) {
                    throw $this->invalid('Недопустимая запись архива.');
                }
                $seen[mb_strtolower($name)] = true;
                $prefix = $size > 0 ? $zip->getFromIndex($i, min(8, $size)) : '';
                if ($prefix === false || str_starts_with($prefix, "PK\x03\x04") || str_starts_with($prefix, "7z\xbc\xaf\x27\x1c") || str_starts_with($prefix, 'Rar!')) {
                    throw $this->invalid('Вложенные архивы запрещены.');
                }
                if (preg_match('/\.xml$/i', $name)) {
                    $xml = $zip->getFromIndex($i, self::MAX_FILE + 1);
                    if ($xml === false || strlen($xml) !== $size) {
                        throw $this->invalid('Не удалось прочитать XML из архива.');
                    }
                    $xmls[] = $xml;
                }
            }
            return $xmls;
        } finally {
            if ($opened) {
                $zip->close();
            }
            @unlink($path);
        }
    }

    /** @return array<string, mixed> */
    private function decode(string $xml): array
    {
        if (strlen($xml) > self::MAX_FILE || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $xml)) {
            throw $this->invalid('DTD и сущности в XML запрещены.');
        }
        $reader = new \XMLReader();
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            if (!$reader->XML($xml, null, LIBXML_NONET | LIBXML_NOBLANKS)) {
                throw $this->invalid('Некорректный XML.');
            }
            $candidate = false;
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->depth === 0) {
                    $candidate = $reader->localName === 'Файл' && $reader->getAttribute('ВерсФорм') === '5.03';
                }
                if ($reader->depth > 64 || in_array($reader->nodeType, [\XMLReader::DOC_TYPE, \XMLReader::ENTITY, \XMLReader::ENTITY_REF], true)) {
                    throw $this->invalid('Недопустимая структура XML.');
                }
            }
            $error = libxml_get_last_error();
            if ($error !== false && $error->level >= LIBXML_ERR_ERROR) {
                throw $this->invalid('Некорректный XML.');
            }
            if (!$candidate) {
                return [];
            }
            $data = (new XmlEncoder())->decode($xml, 'xml', [XmlEncoder::LOAD_OPTIONS => LIBXML_NONET | LIBXML_NOBLANKS, XmlEncoder::TYPE_CAST_ATTRIBUTES => false]);
            if (!is_array($data)) {
                throw $this->invalid('Некорректный XML.');
            }
            return $data;
        } catch (\Symfony\Component\Serializer\Exception\ExceptionInterface $exception) {
            throw $this->invalid('Некорректный XML.');
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function invalid(string $message): InventoryException
    {
        return new InventoryException($message, Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_invalid');
    }
}
