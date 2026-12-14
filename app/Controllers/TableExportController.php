<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\TableExporter;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Exports a table already shown on screen (admin lists, stock on hand,
 * reports). The browser posts back the cells it rendered, so this exposes no
 * data the user could not already see; it only re-formats it.
 */
class TableExportController extends BaseController
{
    private const MAX_ROWS = 5000;
    private const MAX_COLS = 40;

    public function export(): ResponseInterface
    {
        $format  = (string) $this->request->getPost('format');
        $payload = json_decode((string) $this->request->getPost('payload'), true);

        if (! in_array($format, TableExporter::FORMATS, true) || ! is_array($payload)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $headers = array_slice(array_map([$this, 'text'], (array) ($payload['headers'] ?? [])), 0, self::MAX_COLS);
        $rows    = [];

        foreach (array_slice((array) ($payload['rows'] ?? []), 0, self::MAX_ROWS) as $row) {
            $cells = [];

            foreach (array_slice((array) $row, 0, count($headers)) as $cell) {
                $cells[] = is_int($cell) || is_float($cell) ? $cell : $this->text($cell);
            }

            $rows[] = $cells;
        }

        $title = $this->text($payload['title'] ?? '') ?: lang('DFMS.action.export');

        return (new TableExporter(mb_substr($title, 0, 120), $headers, $rows, mb_substr($this->text($payload['subtitle'] ?? ''), 0, 200)))->respond($format);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, 2000) : '';
    }
}
