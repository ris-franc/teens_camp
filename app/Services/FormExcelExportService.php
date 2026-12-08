<?php

namespace App\Services;

use App\Models\Form;
use ZipArchive;

class FormExcelExportService
{
    /**
     * Generate a styled .xlsx Excel workbook for a Form's submissions and return the temp file path.
     */
    public function generate(Form $form, string $generatedBy, string $generatedAt): string
    {
        $form->loadMissing(['campSeason', 'fields', 'submissions.user', 'submissions.teen', 'submissions.values']);

        $headers = ['#', 'Participant Name', 'Participant Email', 'Role', 'Camper Name', 'Status'];
        foreach ($form->fields as $field) {
            $headers[] = $field->label;
        }
        $headers[] = 'Submitted At';
        $headers[] = 'Parent Feedback';
        $headers[] = 'Admin Feedback';

        $colCount = count($headers);
        $lastColLetter = $this->colLetter($colCount);

        // Build rows data & track column widths
        $colWidths = array_map(fn($h) => max(12, min(42, mb_strlen((string) $h) + 4)), $headers);
        $colWidths[0] = 6; // '#' column

        $dataRows = [];
        foreach ($form->submissions as $idx => $sub) {
            $vals = $sub->values->keyBy('form_field_id');
            $statusLabel = match ($sub->status) {
                'submitted' => 'Submitted',
                'pending_parent_review' => 'Pending Parent Review',
                'returned' => 'Returned',
                default => ucfirst(str_replace('_', ' ', $sub->status)),
            };

            $row = [
                (string) ($idx + 1),
                $sub->user?->name ?? 'N/A',
                $sub->user?->email ?? '',
                ucfirst($sub->user?->role ?? ''),
                $sub->teen?->name ?? ($sub->user?->isTeen() ? $sub->user->name : '—'),
                $statusLabel,
            ];

            foreach ($form->fields as $field) {
                $v = $vals->get($field->id);
                if (!$v) {
                    $row[] = '—';
                } elseif ($v->file_path) {
                    $url = SupabaseStorageService::getUrl($v->file_path);
                    $row[] = ($v->value ?: 'Uploaded File') . " ({$url})";
                } else {
                    $raw = $v->value;
                    if (is_string($raw) && str_starts_with(trim($raw), '[')) {
                        $decoded = json_decode($raw, true);
                        $row[] = is_array($decoded) ? implode(', ', $decoded) : (string) $raw;
                    } else {
                        $row[] = (string) ($raw ?? '—');
                    }
                }
            }

            $row[] = $sub->submitted_at ? $sub->submitted_at->format('M d, Y h:i A') : $sub->updated_at->format('M d, Y h:i A');
            $row[] = (string) ($sub->parent_feedback ?? '');
            $row[] = (string) ($sub->admin_feedback ?? '');

            foreach ($row as $cIdx => $val) {
                $len = mb_strlen((string) $val);
                if ($len + 3 > ($colWidths[$cIdx] ?? 12)) {
                    $colWidths[$cIdx] = min(45, $len + 3);
                }
            }

            $dataRows[] = [
                'status' => $sub->status,
                'cells' => $row,
            ];
        }

        // Build worksheet XML
        $sheetXml = $this->buildSheetXml(
            $form,
            $headers,
            $dataRows,
            $colWidths,
            $lastColLetter,
            $generatedBy,
            $generatedAt
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'form_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create Excel workbook.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($form->title));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tmpFile;
    }

    protected function buildSheetXml(
        Form $form,
        array $headers,
        array $dataRows,
        array $colWidths,
        string $lastColLetter,
        string $generatedBy,
        string $generatedAt
    ): string {
        $seasonName = $form->campSeason?->name ?? 'Active Season';
        $total = count($dataRows);
        $submitted = collect($dataRows)->where('status', 'submitted')->count();
        $pending = collect($dataRows)->where('status', 'pending_parent_review')->count();
        $returned = collect($dataRows)->where('status', 'returned')->count();

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $w) {
            $colNum = $idx + 1;
            $colsXml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $rowsXml = '';

        // Row 1: Title Banner (style 1)
        $titleText = $this->esc("CHURCH TEEN CAMP — OFFICIAL FORM RESPONSES: " . mb_strtoupper($form->title));
        $rowsXml .= "<row r=\"1\" ht=\"30\" customHeight=\"1\">";
        $rowsXml .= "<c r=\"A1\" t=\"inlineStr\" s=\"1\"><is><t>{$titleText}</t></is></c>";
        for ($c = 2; $c <= count($headers); $c++) {
            $rowsXml .= "<c r=\"" . $this->colLetter($c) . "1\" s=\"1\"/>";
        }
        $rowsXml .= "</row>";

        // Row 2: Metadata Subtitle (style 2)
        $metaText = $this->esc("Season: {$seasonName}   |   Audience: " . ucfirst($form->target_role) . "   |   Generated: {$generatedAt}   |   Prepared By: {$generatedBy}");
        $rowsXml .= "<row r=\"2\" ht=\"20\" customHeight=\"1\">";
        $rowsXml .= "<c r=\"A2\" t=\"inlineStr\" s=\"2\"><is><t>{$metaText}</t></is></c>";
        for ($c = 2; $c <= count($headers); $c++) {
            $rowsXml .= "<c r=\"" . $this->colLetter($c) . "2\" s=\"2\"/>";
        }
        $rowsXml .= "</row>";

        // Row 3: Summary KPIs (style 3)
        $kpiText = $this->esc("Total Responses: {$total}   |   Submitted: {$submitted}   |   Awaiting Parent Review: {$pending}   |   Returned: {$returned}");
        $rowsXml .= "<row r=\"3\" ht=\"20\" customHeight=\"1\">";
        $rowsXml .= "<c r=\"A3\" t=\"inlineStr\" s=\"3\"><is><t>{$kpiText}</t></is></c>";
        for ($c = 2; $c <= count($headers); $c++) {
            $rowsXml .= "<c r=\"" . $this->colLetter($c) . "3\" s=\"3\"/>";
        }
        $rowsXml .= "</row>";

        // Row 4: Blank spacer
        $rowsXml .= "<row r=\"4\" ht=\"8\" customHeight=\"1\"/>";

        // Row 5: Table Header (style 4)
        $rowsXml .= "<row r=\"5\" ht=\"24\" customHeight=\"1\">";
        foreach ($headers as $cIdx => $h) {
            $ref = $this->colLetter($cIdx + 1) . '5';
            $rowsXml .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"4\"><is><t>" . $this->esc((string) $h) . "</t></is></c>";
        }
        $rowsXml .= "</row>";

        // Data Rows starting at Row 6
        $rowNum = 6;
        if (empty($dataRows)) {
            $rowsXml .= "<row r=\"{$rowNum}\" ht=\"22\" customHeight=\"1\">";
            $rowsXml .= "<c r=\"A{$rowNum}\" t=\"inlineStr\" s=\"5\"><is><t>No submissions recorded for this form yet.</t></is></c>";
            for ($c = 2; $c <= count($headers); $c++) {
                $rowsXml .= "<c r=\"" . $this->colLetter($c) . "{$rowNum}\" s=\"5\"/>";
            }
            $rowsXml .= "</row>";
            $mergeEmpty = "<mergeCell ref=\"A{$rowNum}:{$lastColLetter}{$rowNum}\"/>";
        } else {
            $mergeEmpty = '';
            foreach ($dataRows as $i => $dRow) {
                $isAlt = ($i % 2 === 1);
                $baseStyle = $isAlt ? 6 : 5;
                $rowsXml .= "<row r=\"{$rowNum}\">";
                foreach ($dRow['cells'] as $cIdx => $val) {
                    $ref = $this->colLetter($cIdx + 1) . $rowNum;
                    $style = $baseStyle;
                    if ($cIdx === 0) {
                        $style = $isAlt ? 8 : 7; // centered index
                    } elseif ($cIdx === 5) {
                        $style = match ($dRow['status']) {
                            'submitted' => 9,
                            'pending_parent_review' => 10,
                            'returned' => 11,
                            default => $baseStyle,
                        };
                    }
                    $rowsXml .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t>" . $this->esc((string) $val) . "</t></is></c>";
                }
                $rowsXml .= "</row>";
                $rowNum++;
            }
        }

        $mergeCells = "<mergeCells count=\"" . ($mergeEmpty ? 4 : 3) . "\">"
            . "<mergeCell ref=\"A1:{$lastColLetter}1\"/>"
            . "<mergeCell ref=\"A2:{$lastColLetter}2\"/>"
            . "<mergeCell ref=\"A3:{$lastColLetter}3\"/>"
            . $mergeEmpty
            . "</mergeCells>";

        $autoFilter = "<autoFilter ref=\"A5:{$lastColLetter}" . max(5, $rowNum - 1) . "\"/>";

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
            . '<pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $autoFilter
            . $mergeCells
            . '<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    protected function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="8">'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF111827"/></font>' // 0: default
            . '<font><b/><sz val="13"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>' // 1: title
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF374151"/></font>' // 2: meta
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF991B1B"/></font>' // 3: KPI
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>' // 4: table header
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF166534"/></font>' // 5: submitted
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF92400E"/></font>' // 6: pending
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF991B1B"/></font>' // 7: returned
            . '</fonts>'
            . '<fills count="9">'
            . '<fill><patternFill patternType="none"/></fill>' // 0
            . '<fill><patternFill patternType="gray125"/></fill>' // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF991B1B"/></patternFill></fill>' // 2: crimson title
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/></patternFill></fill>' // 3: light grey
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF2F2"/></patternFill></fill>' // 4: soft red KPI
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F2937"/></patternFill></fill>' // 5: dark slate header
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>' // 6: zebra row
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>' // 7: green badge
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>' // 8: amber badge
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD1D5DB"/></left>'
            . '<right style="thin"><color rgb="FFD1D5DB"/></right>'
            . '<top style="thin"><color rgb="FFD1D5DB"/></top>'
            . '<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: default
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left" indent="1"/></xf>' // 1: title
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left" indent="1"/></xf>' // 2: meta
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left" indent="1"/></xf>' // 3: KPI
            . '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left" wrapText="1"/></xf>' // 4: table header
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="left" wrapText="1"/></xf>' // 5: data row
            . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="left" wrapText="1"/></xf>' // 6: zebra row
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="center"/></xf>' // 7: centered index
            . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="center"/></xf>' // 8: centered index zebra
            . '<xf numFmtId="0" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="center"/></xf>' // 9: submitted
            . '<xf numFmtId="0" fontId="6" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="center"/></xf>' // 10: pending
            . '<xf numFmtId="0" fontId="7" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" horizontal="center"/></xf>' // 11: returned
            . '</cellXfs>'
            . '</styleSheet>';
    }

    protected function workbookXml(string $title): string
    {
        $sheetName = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $title) ?: 'Form Responses', 0, 31);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->esc($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    protected function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    protected function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    protected function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    protected function colLetter(int $col): string
    {
        $letter = '';
        while ($col > 0) {
            $rem = ($col - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $col = intdiv($col - 1, 26);
        }
        return $letter;
    }

    protected function esc(string $text): string
    {
        // Strip invalid XML 1.0 control characters and escape entities
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
