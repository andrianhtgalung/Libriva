<?php
/**
 * Generator file Microsoft Excel (.xlsx / OpenXML) murni PHP tanpa dependensi eksternal.
 * Membutuhkan ekstensi PHP: zip & xml (aktif secara default di Laragon).
 */

/**
 * Mengonversi indeks kolom 0-based menjadi huruf kolom Excel (0 -> A, 25 -> Z, 26 -> AA).
 */
function xlsx_col_letter(int $index): string
{
    $letter = '';
    $n = $index;
    while ($n >= 0) {
        $letter = chr(($n % 26) + 65) . $letter;
        $n = intdiv($n, 26) - 1;
    }
    return $letter;
}

/**
 * Escape teks untuk XML SpreadsheetML + sanitasi karakter kontrol ilegal XML 1.0.
 */
function xlsx_xml_escape(string $text): string
{
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? '';
    return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat sel inline string / numeric untuk worksheet XML.
 */
function xlsx_cell_xml(string $ref, $value, int $styleId, string $type = 'str'): string
{
    if ($type === 'num' && is_numeric($value)) {
        return '<c r="' . $ref . '" s="' . $styleId . '"><v>' . (0 + $value) . '</v></c>';
    }

    $str = (string) ($value ?? '');
    // Hindari formula injection pada teks bebas dari input pengguna
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        $str = "'" . $str;
    }
    $preserve = (preg_match('/^\s|\s$/', $str) || strpos($str, "\n") !== false) ? ' xml:space="preserve"' : '';
    return '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t' . $preserve . '>' . xlsx_xml_escape($str) . '</t></is></c>';
}

/**
 * Menghasilkan dan mengirim unduhan file .xlsx terstruktur ke browser.
 *
 * Parameter $config:
 * - filename: string (tanpa atau dengan .xlsx)
 * - sheet_name: string (maks 31 karakter)
 * - title: string (judul utama banner)
 * - subtitle: string (info filter & waktu cetak)
 * - columns: array of ['label' => string, 'width' => float, 'align' => 'left'|'center'|'right', 'type' => 'str'|'num']
 * - rows: array of array of ['value' => mixed, 'style' => 'normal'|'bold'|'success'|'warning'|'danger'|'code'] | scalar
 * - summary: array of ['label' => string, 'value' => string|int]
 */
function xlsx_download(array $config): void
{
    if (!class_exists('ZipArchive')) {
        http_response_code(500);
        exit('Ekstensi PHP ZipArchive tidak tersedia untuk membuat file Excel (.xlsx).');
    }

    $filename = (string) ($config['filename'] ?? 'laporan_libriva.xlsx');
    if (substr(strtolower($filename), -5) !== '.xlsx') {
        $filename .= '.xlsx';
    }
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?? 'laporan_libriva.xlsx';

    $sheetName = (string) ($config['sheet_name'] ?? 'Laporan');
    $sheetName = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName) ?? 'Laporan';
    $sheetName = mb_substr(trim($sheetName) ?: 'Laporan', 0, 31);

    $title = (string) ($config['title'] ?? 'LAPORAN');
    $subtitle = (string) ($config['subtitle'] ?? '');
    $columns = $config['columns'] ?? [];
    $rows = $config['rows'] ?? [];
    $summary = $config['summary'] ?? [];

    $colCount = max(1, count($columns));
    $lastCol = xlsx_col_letter($colCount - 1);

    // Pemetaan index style pada xl/styles.xml (cellXfs):
    // 0: default
    // 1: title banner (pink #B03060, bold white 14pt, left/middle)
    // 2: subtitle banner (soft blush #FDEAF1, italic #5E1B37 9.5pt, left/middle)
    // 3: table header left (#5E1B37, bold white 10pt, border)
    // 4: table header center
    // 5: table header right
    // 6: data even left (#FFFFFF)
    // 7: data even center
    // 8: data even right
    // 9: data odd left (#FDF5F8)
    // 10: data odd center
    // 11: data odd right
    // 12: data bold center (even/default)
    // 13: badge success center (#E6F5EB / #166534 bold)
    // 14: badge warning center (#FEF3C7 / #92400E bold)
    // 15: badge danger center (#FEE2E2 / #991B1B bold)
    // 16: summary header (#F8EBF0 / #5E1B37 bold)
    // 17: summary label (#FFFFFF / #2D1E25)
    // 18: summary value (#FDF5F8 / #B03060 bold right)
    // 19: empty state merged italic center
    // 20: data bold left (even)
    // 21: data bold left (odd)
    // 22: data bold center (odd)

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="10">
    <font><sz val="10"/><name val="Calibri"/><color rgb="FF2D1E25"/></font>
    <font><b/><sz val="14"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>
    <font><i/><sz val="9.5"/><name val="Calibri"/><color rgb="FF5E1B37"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF2D1E25"/></font>
    <font><b/><sz val="9.5"/><name val="Calibri"/><color rgb="FF166534"/></font>
    <font><b/><sz val="9.5"/><name val="Calibri"/><color rgb="FF92400E"/></font>
    <font><b/><sz val="9.5"/><name val="Calibri"/><color rgb="FF991B1B"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF5E1B37"/></font>
    <font><b/><sz val="10.5"/><name val="Calibri"/><color rgb="FFB03060"/></font>
  </fonts>
  <fills count="10">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFB03060"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFDEAF1"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF5E1B37"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFDF5F8"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE6F5EB"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8EBF0"/></patternFill></fill>
  </fills>
  <borders count="4">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFDFC0CD"/></left>
      <right style="thin"><color rgb="FFDFC0CD"/></right>
      <top style="thin"><color rgb="FFDFC0CD"/></top>
      <bottom style="thin"><color rgb="FFDFC0CD"/></bottom>
      <diagonal/>
    </border>
    <border>
      <left style="thin"><color rgb="FF5E1B37"/></left>
      <right style="thin"><color rgb="FF5E1B37"/></right>
      <top style="thin"><color rgb="FF5E1B37"/></top>
      <bottom style="medium"><color rgb="FFB03060"/></bottom>
      <diagonal/>
    </border>
    <border>
      <left style="thin"><color rgb="FFB03060"/></left>
      <right style="thin"><color rgb="FFB03060"/></right>
      <top style="thin"><color rgb="FFB03060"/></top>
      <bottom style="thin"><color rgb="FFB03060"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="23">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="6" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="7" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="8" fillId="9" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="9" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
  </cellXfs>
</styleSheet>';

    // Bangun kolom lebar
    $colsXml = '<cols>';
    foreach ($columns as $idx => $col) {
        $colNum = $idx + 1;
        $w = number_format((float) ($col['width'] ?? 16), 2, '.', '');
        $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
    }
    $colsXml .= '</cols>';

    $sheetData = '';
    $merges = [];

    // Row 1: Banner judul
    $sheetData .= '<row r="1" ht="32" customHeight="1">';
    for ($c = 0; $c < $colCount; $c++) {
        $ref = xlsx_col_letter($c) . '1';
        $sheetData .= xlsx_cell_xml($ref, $c === 0 ? $title : '', 1, 'str');
    }
    $sheetData .= '</row>';
    if ($colCount > 1) {
        $merges[] = 'A1:' . $lastCol . '1';
    }

    // Row 2: Subtitle / info filter & tanggal ekspor
    $sheetData .= '<row r="2" ht="22" customHeight="1">';
    for ($c = 0; $c < $colCount; $c++) {
        $ref = xlsx_col_letter($c) . '2';
        $sheetData .= xlsx_cell_xml($ref, $c === 0 ? $subtitle : '', 2, 'str');
    }
    $sheetData .= '</row>';
    if ($colCount > 1) {
        $merges[] = 'A2:' . $lastCol . '2';
    }

    // Row 3: Spasi
    $sheetData .= '<row r="3" ht="10" customHeight="1"/>';

    // Row 4: Header tabel
    $headerRow = 4;
    $sheetData .= '<row r="' . $headerRow . '" ht="26" customHeight="1">';
    foreach ($columns as $idx => $col) {
        $align = $col['align'] ?? 'left';
        $styleId = $align === 'center' ? 4 : ($align === 'right' ? 5 : 3);
        $ref = xlsx_col_letter($idx) . $headerRow;
        $sheetData .= xlsx_cell_xml($ref, (string) ($col['label'] ?? ''), $styleId, 'str');
    }
    $sheetData .= '</row>';

    // Rows 5..N: Isi data
    $rNum = 5;
    if (empty($rows)) {
        $sheetData .= '<row r="' . $rNum . '" ht="28" customHeight="1">';
        for ($c = 0; $c < $colCount; $c++) {
            $ref = xlsx_col_letter($c) . $rNum;
            $sheetData .= xlsx_cell_xml($ref, $c === 0 ? 'Tidak ada data yang sesuai dengan filter yang dipilih.' : '', 19, 'str');
        }
        $sheetData .= '</row>';
        if ($colCount > 1) {
            $merges[] = 'A' . $rNum . ':' . $lastCol . $rNum;
        }
        $lastDataRow = $rNum;
        $rNum++;
    } else {
        foreach ($rows as $rowIdx => $row) {
            $isOdd = ($rowIdx % 2) === 1;
            $sheetData .= '<row r="' . $rNum . '" ht="21" customHeight="1">';
            foreach ($columns as $cIdx => $col) {
                $cell = $row[$cIdx] ?? '';
                $customStyle = null;
                $type = $col['type'] ?? 'str';
                $value = $cell;

                if (is_array($cell)) {
                    $value = $cell['value'] ?? '';
                    $customStyle = $cell['style'] ?? null;
                    if (isset($cell['type'])) {
                        $type = $cell['type'];
                    }
                }

                $align = $col['align'] ?? 'left';
                if ($customStyle === 'success') {
                    $styleId = 13;
                } elseif ($customStyle === 'warning') {
                    $styleId = 14;
                } elseif ($customStyle === 'danger') {
                    $styleId = 15;
                } elseif ($customStyle === 'bold') {
                    if ($align === 'center') {
                        $styleId = $isOdd ? 22 : 12;
                    } else {
                        $styleId = $isOdd ? 21 : 20;
                    }
                } else {
                    if ($align === 'center') {
                        $styleId = $isOdd ? 10 : 7;
                    } elseif ($align === 'right') {
                        $styleId = $isOdd ? 11 : 8;
                    } else {
                        $styleId = $isOdd ? 9 : 6;
                    }
                }

                $ref = xlsx_col_letter($cIdx) . $rNum;
                $sheetData .= xlsx_cell_xml($ref, $value, $styleId, $type);
            }
            $sheetData .= '</row>';
            $rNum++;
        }
        $lastDataRow = $rNum - 1;
    }

    // Blok Ringkasan (Summary)
    if (!empty($summary)) {
        $rNum++; // baris kosong pemisah
        $sumSpanEnd = min($colCount - 1, 3);
        $sumLabelEndCol = xlsx_col_letter(max(0, $sumSpanEnd - 1));
        $sumValCol = xlsx_col_letter($sumSpanEnd);
        $sumEndCol = xlsx_col_letter($sumSpanEnd);

        // Header Ringkasan
        $sheetData .= '<row r="' . $rNum . '" ht="23" customHeight="1">';
        for ($c = 0; $c <= $sumSpanEnd; $c++) {
            $ref = xlsx_col_letter($c) . $rNum;
            $sheetData .= xlsx_cell_xml($ref, $c === 0 ? 'RINGKASAN LAPORAN' : '', 16, 'str');
        }
        $sheetData .= '</row>';
        if ($sumSpanEnd > 0) {
            $merges[] = 'A' . $rNum . ':' . $sumEndCol . $rNum;
        }
        $rNum++;

        foreach ($summary as $item) {
            $sLabel = (string) ($item['label'] ?? '');
            $sVal = $item['value'] ?? '';
            $sType = is_int($sVal) || is_float($sVal) ? 'num' : 'str';

            $sheetData .= '<row r="' . $rNum . '" ht="21" customHeight="1">';
            for ($c = 0; $c < $sumSpanEnd; $c++) {
                $ref = xlsx_col_letter($c) . $rNum;
                $sheetData .= xlsx_cell_xml($ref, $c === 0 ? $sLabel : '', 17, 'str');
            }
            if ($sumSpanEnd > 1) {
                $merges[] = 'A' . $rNum . ':' . $sumLabelEndCol . $rNum;
            }
            $sheetData .= xlsx_cell_xml($sumValCol . $rNum, $sVal, 18, $sType);
            $sheetData .= '</row>';
            $rNum++;
        }
    }

    $mergeXml = '';
    if (!empty($merges)) {
        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $m) {
            $mergeXml .= '<mergeCell ref="' . $m . '"/>';
        }
        $mergeXml .= '</mergeCells>';
    }

    $autoFilterXml = '<autoFilter ref="A' . $headerRow . ':' . $lastCol . $lastDataRow . '"/>';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>
  <dimension ref="A1:' . $lastCol . max(1, $rNum - 1) . '"/>
  <sheetViews>
    <sheetView workbookViewId="0">
      <pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>
    </sheetView>
  </sheetViews>
  <sheetFormatPr defaultRowHeight="18"/>
  ' . $colsXml . '
  <sheetData>' . $sheetData . '</sheetData>
  ' . $autoFilterXml . '
  ' . $mergeXml . '
  <pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>
  <pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>
</worksheet>';

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

    $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="' . xlsx_xml_escape($sheetName) . '" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

    $tmpFile = tempnam(sys_get_temp_dir(), 'libriva_xlsx_');
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
        @unlink($tmpFile);
        http_response_code(500);
        exit('Gagal membuat arsip file Excel.');
    }

    $zip->addFromString('[Content_Types].xml', $contentTypesXml);
    $zip->addFromString('_rels/.rels', $rootRelsXml);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();

    // Bersihkan buffer agar file .xlsx tidak korup oleh spasi/output tak sengaja
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmpFile));
    header('Cache-Control: max-age=0, must-revalidate');
    header('Pragma: public');

    readfile($tmpFile);
    @unlink($tmpFile);
    exit;
}
