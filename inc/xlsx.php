<?php
declare(strict_types=1);

/*
 * Minimal Excel (.xlsx) writer – no extensions needed beyond zlib (ZipArchive is often missing on hosting).
 * xlsx_download('file.xlsx', ['Sheet name' => [['Header', …], [row…], …]]);
 * First row of each sheet is bold, frozen and has an autofilter. Ints/floats are stored as numbers.
 */

function xlsx_download(string $filename, array $sheets): never
{
    $x = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $files = [];
    $sheetXml = [];
    $i = 0;
    foreach ($sheets as $name => $rows) {
        $i++;
        $rows = array_values($rows);
        $cols = max(1, ...array_map('count', $rows ?: [[]]));
        // column widths from the longest value (capped)
        $widths = array_fill(0, $cols, 8);
        foreach ($rows as $row) {
            foreach (array_values($row) as $c => $v) {
                $widths[$c] = min(60, max($widths[$c], mb_strlen((string) $v) + 2));
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
             . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach ($widths as $c => $w) {
            $xml .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        foreach ($rows as $r => $row) {
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $v) {
                $ref = xlsx_col($c) . ($r + 1);
                $style = $r === 0 ? ' s="1"' : '';
                if ((is_int($v) || is_float($v)) && $r > 0) {
                    $xml .= '<c r="' . $ref . '"' . $style . '><v>' . $v . '</v></c>';
                } elseif ((string) $v !== '') {
                    // control characters are not allowed in XML
                    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v);
                    $xml .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $x($s) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';
        if (count($rows) > 1) {
            $xml .= '<autoFilter ref="A1:' . xlsx_col($cols - 1) . count($rows) . '"/>';
        }
        $files["xl/worksheets/sheet$i.xml"] = $xml . '</worksheet>';
        // sheet names: max 31 chars, no []:*?/\
        $sheetXml[] = '<sheet name="' . $x(mb_substr(preg_replace('~[\[\]:*?/\\\\]~', '', (string) $name), 0, 31)) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
    }
    $n = count($sheetXml);
    $files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . implode('', array_map(fn($k) => '<Override PartName="/xl/worksheets/sheet' . $k . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>', range(1, $n)))
        . '</Types>';
    $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . implode('', $sheetXml) . '</sheets></workbook>';
    $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . implode('', array_map(fn($k) => '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $k . '.xml"/>', range(1, $n)))
        . '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE6ECFE"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '</styleSheet>';

    $zip = zip_build($files);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($zip));
    echo $zip;
    exit;
}

/** 0 -> A, 25 -> Z, 26 -> AA */
function xlsx_col(int $i): string
{
    $s = '';
    for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
        $s = chr(65 + ($i - 1) % 26) . $s;
    }
    return $s;
}

/** Tiny ZIP writer (deflate), enough for .xlsx. */
function zip_build(array $files): string
{
    $data = '';
    $central = '';
    [$time, $date] = [0, (1 << 5) | 1 | ((2020 - 1980) << 9)]; // fixed timestamp 1. 1. 2020
    foreach ($files as $name => $content) {
        $deflated = gzdeflate($content, 6);
        $crc = crc32($content);
        // version, flags (UTF-8 names), method (deflate), time, date, crc, sizes, name length, extra length = 26 bytes
        $head = pack('vvvvvVVVvv', 20, 0x0800, 8, $time, $date, $crc, strlen($deflated), strlen($content), strlen($name), 0);
        $offset = strlen($data);
        $data .= "PK\x03\x04" . $head . $name . $deflated;
        // central entry: version made by + the same fields without extra length, then extra/comment/disk/attrs/offset
        $central .= "PK\x01\x02" . pack('v', 20) . substr($head, 0, 24) . pack('vvvvVV', 0, 0, 0, 0, 0, $offset) . $name;
    }
    return $data . $central . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($central), strlen($data), 0);
}
