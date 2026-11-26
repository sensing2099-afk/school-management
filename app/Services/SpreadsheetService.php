<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Excel import / export using PhpSpreadsheet, with Khmer font. */
class SpreadsheetService
{
    public const STUDENT_HEADERS = [
        'អត្តលេខ', 'នាមត្រកូល', 'នាមខ្លួន', 'ភេទ', 'ថ្ងៃខែឆ្នាំកំណើត (dd-mm-yyyy)', 'អាយុ', 'ថ្នាក់',
        'ភូមិកំណើត', 'ឃុំកំណើត', 'ស្រុកកំណើត', 'ខេត្តកំណើត', 'ឈ្មោះឪពុក', 'មុខរបរឪពុក', 'ឈ្មោះម្ដាយ', 'មុខរបរម្ដាយ',
        'អាណាព្យាបាល', 'លេខទូរស័ព្ទ', 'មកពីសាលា',
    ];

    public function download(string $filename, string $sheetTitle, array $headers, array $rows)
    {
        $book = new Spreadsheet;
        $book->getDefaultStyle()->getFont()->setName('Khmer OS Battambang')->setSize(11);
        $ws = $book->getActiveSheet();
        $ws->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', '', $sheetTitle), 0, 31));
        $ws->fromArray($headers, null, 'A1');
        $ws->fromArray($rows, null, 'A2', true);
        $last = $ws->getHighestColumn();
        $ws->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $ws->getStyle("A1:{$last}1")->getFill()->setFillType('solid')->getStartColor()->setRGB('DCE6F1');
        $ws->getStyle("A1:{$last}".(count($rows) + 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range(1, count($headers)) as $i) {
            $ws->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        $ws->freezePane('A2');

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Returns data rows (header row removed) */
    public function read(string $path): array
    {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        array_shift($rows);

        return $rows;
    }

    public static function parseDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return XlDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        $value = strtr(trim((string) $value), ['០' => '0', '១' => '1', '២' => '2', '៣' => '3', '៤' => '4', '៥' => '5', '៦' => '6', '៧' => '7', '៨' => '8', '៩' => '9', '/' => '-', '.' => '-']);
        foreach (['d-m-Y', 'Y-m-d', 'd-m-y'] as $fmt) {
            $d = \DateTime::createFromFormat($fmt, $value);
            if ($d && $d->format($fmt) === $value) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }
}
