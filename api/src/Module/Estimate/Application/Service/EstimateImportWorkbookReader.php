<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class EstimateImportWorkbookReader
{
    /** @param resource $stream */
    public function load(mixed $stream): Spreadsheet
    {
        $temporaryFile = tmpfile();
        if (!is_resource($temporaryFile)) {
            throw new \RuntimeException('Не удалось подготовить файл сметы к разбору.');
        }
        try {
            if (stream_copy_to_stream($stream, $temporaryFile) === false) {
                throw new \RuntimeException('Не удалось подготовить файл сметы к разбору.');
            }
            $metadata = stream_get_meta_data($temporaryFile);
            $path = $metadata['uri'] ?? null;
            if (!is_string($path)) {
                throw new \RuntimeException('Не удалось определить временный путь файла сметы.');
            }

            $reader = new Xlsx();
            $reader->setReadDataOnly(true);

            return $reader->load($path);
        } finally {
            fclose($temporaryFile);
        }
    }
}
