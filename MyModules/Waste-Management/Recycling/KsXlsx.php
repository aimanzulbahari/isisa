<?php
declare(strict_types=1);

/**
 * Penjana fail Excel (.xlsx) ringkas tanpa pustaka luar (tidak memerlukan sambungan PHP zip).
 * Menyokong: beberapa helaian, gaya (tajuk, kepala jadual, nombor, RM, peratus, jumlah), lebar lajur,
 * gabung sel, bekukan baris kepala.
 *
 * Penggunaan:
 *   $x = new KsXlsx();
 *   $h = $x->helaian('Ringkasan', [30, 14, 14]);
 *   $h->baris([['Tajuk', 'tajuk']]); $h->gabung(3);  // sel A..C digabung
 *   $h->baris([['Bahan', 'kepala'], ['Berat (kg)', 'kepala']]);
 *   $h->baris(['Kertas', [1234.5, 'nombor']]);
 *   $x->hantar('laporan.xlsx');
 */
class KsXlsx
{
    /** Indeks gaya (mesti sepadan dengan susunan cellXfs dalam styles()) */
    const GAYA = [
        'biasa' => 0, 'tajuk' => 1, 'subtajuk' => 2, 'kepala' => 3, 'teks' => 4, 'nombor' => 5, 'nombor3' => 6,
        'integer' => 7, 'peratus' => 8, 'rm' => 9, 'jumlah_teks' => 10, 'jumlah' => 11, 'jumlah_rm' => 12,
        'jumlah_peratus' => 13, 'seksyen' => 14, 'nota' => 15, 'label' => 16, 'kpi' => 17, 'kpi_rm' => 18, 'kpi_peratus' => 19,
        'jumlah_integer' => 20, 'jumlah3' => 21, 'kpi_integer' => 22,
    ];
    /** @var KsXlsxSheet[] */
    private array $helaian = [];
    public string $pencipta = 'ISISA MBSA';

    public function helaian(string $nama, array $lebar = []): KsXlsxSheet
    {
        $nama = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $nama), 0, 31);
        return $this->helaian[] = new KsXlsxSheet($nama, $lebar);
    }

    public static function e(string $s): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function styles(): string
    {
        $hijau = 'FF1E7A34'; $hijauMuda = 'FFE7F5E8'; $kelabu = 'FFF3F5F4'; $garis = 'FFC9D1CC';
        $fmt = '<numFmts count="5">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.000"/>'
            . '<numFmt numFmtId="166" formatCode="0.0&quot;%&quot;"/>'
            . '<numFmt numFmtId="167" formatCode="&quot;RM &quot;#,##0.00"/>'
            . '<numFmt numFmtId="168" formatCode="#,##0"/></numFmts>';
        $fonts = '<fonts count="8">'
            . '<font><sz val="10"/><name val="Calibri"/><family val="2"/></font>'                              // 0 biasa
            . '<font><b/><sz val="15"/><color rgb="' . $hijau . '"/><name val="Calibri"/><family val="2"/></font>' // 1 tajuk
            . '<font><i/><sz val="9"/><color rgb="FF5B6470"/><name val="Calibri"/><family val="2"/></font>'    // 2 subtajuk / nota
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'   // 3 kepala
            . '<font><b/><sz val="10"/><name val="Calibri"/><family val="2"/></font>'                          // 4 tebal
            . '<font><b/><sz val="12"/><color rgb="' . $hijau . '"/><name val="Calibri"/><family val="2"/></font>' // 5 seksyen
            . '<font><sz val="9"/><color rgb="FF5B6470"/><name val="Calibri"/><family val="2"/></font>'        // 6 label kpi
            . '<font><b/><sz val="14"/><name val="Calibri"/><family val="2"/></font>'                          // 7 nilai kpi
            . '</fonts>';
        $fills = '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $hijau . '"/></patternFill></fill>'      // 2 kepala
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $hijauMuda . '"/></patternFill></fill>'  // 3 jumlah
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $kelabu . '"/></patternFill></fill>'     // 4 kpi
            . '</fills>';
        $b = fn($s) => "<left style=\"$s\"><color rgb=\"$garis\"/></left><right style=\"$s\"><color rgb=\"$garis\"/></right><top style=\"$s\"><color rgb=\"$garis\"/></top><bottom style=\"$s\"><color rgb=\"$garis\"/></bottom><diagonal/>";
        $borders = '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>' . $b('thin') . '</border>'
            . '<border><left style="thin"><color rgb="' . $garis . '"/></left><right style="thin"><color rgb="' . $garis . '"/></right><top style="medium"><color rgb="' . $hijau . '"/></top><bottom style="thin"><color rgb="' . $garis . '"/></bottom><diagonal/></border>'
            . '</borders>';
        // xf: numFmtId, fontId, fillId, borderId, align
        $xf = [
            [0, 0, 0, 0, ''],                    // 0 biasa
            [0, 1, 0, 0, ''],                    // 1 tajuk
            [0, 2, 0, 0, ''],                    // 2 subtajuk
            [0, 3, 2, 1, 'center" wrapText="1'], // 3 kepala
            [0, 0, 0, 1, 'left'],                // 4 teks
            [164, 0, 0, 1, ''],                  // 5 nombor 2 titik perpuluhan
            [165, 0, 0, 1, ''],                  // 6 nombor 3 titik perpuluhan (tan)
            [168, 0, 0, 1, ''],                  // 7 integer
            [166, 0, 0, 1, ''],                  // 8 peratus
            [167, 0, 0, 1, ''],                  // 9 RM
            [0, 4, 3, 2, 'left'],                // 10 jumlah (teks)
            [164, 4, 3, 2, ''],                  // 11 jumlah (nombor)
            [167, 4, 3, 2, ''],                  // 12 jumlah (RM)
            [166, 4, 3, 2, ''],                  // 13 jumlah (peratus)
            [0, 5, 0, 0, ''],                    // 14 seksyen
            [0, 2, 0, 0, 'left" wrapText="1'],   // 15 nota
            [0, 6, 4, 1, 'left'],                // 16 label kpi
            [165, 7, 4, 1, 'left'],              // 17 nilai kpi (tan)
            [167, 7, 4, 1, 'left'],              // 18 nilai kpi (RM)
            [166, 7, 4, 1, 'left'],              // 19 nilai kpi (%)
            [168, 4, 3, 2, ''],                  // 20 jumlah (integer)
            [165, 4, 3, 2, ''],                  // 21 jumlah (3 titik perpuluhan)
            [168, 7, 4, 1, 'left'],              // 22 nilai kpi (integer)
        ];
        $cellXfs = '<cellXfs count="' . count($xf) . '">';
        foreach ($xf as [$n, $f, $fi, $bo, $al]) {
            $cellXfs .= "<xf numFmtId=\"$n\" fontId=\"$f\" fillId=\"$fi\" borderId=\"$bo\" xfId=\"0\""
                . ($n ? ' applyNumberFormat="1"' : '') . ' applyFont="1" applyFill="1" applyBorder="1"'
                . ($al ? " applyAlignment=\"1\"><alignment horizontal=\"$al\" vertical=\"center\"/></xf>" : '><alignment vertical="center"/></xf>');
        }
        $cellXfs .= '</cellXfs>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . $fmt . $fonts . $fills . $borders
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' . $cellXfs
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    /** Bina fail .xlsx dan pulangkan laluan fail sementara */
    public function simpan(): string
    {
        $fail = tempnam(sys_get_temp_dir(), 'xlsx');
        $z = new KsXlsxZip();
        $n = count($this->helaian);
        $ct = '';
        $rels = '';
        $sheets = '';
        foreach ($this->helaian as $i => $h) {
            $k = $i + 1;
            $z->addFromString("xl/worksheets/sheet$k.xml", $h->xml());
            $ct .= "<Override PartName=\"/xl/worksheets/sheet$k.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $rels .= "<Relationship Id=\"rId$k\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$k.xml\"/>";
            $sheets .= '<sheet name="' . self::e($h->nama) . "\" sheetId=\"$k\" r:id=\"rId$k\"/>";
        }
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . $ct . '</Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '</Relationships>');
        $z->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:creator>' . self::e($this->pencipta) . '</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate('Y-m-d\TH:i:s\Z') . '</dcterms:created></cp:coreProperties>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels
            . '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $z->addFromString('xl/styles.xml', $this->styles());
        file_put_contents($fail, $z->bina());
        return $fail;
    }

    /** Hantar terus ke pelayar sebagai muat turun */
    public function hantar(string $namaFail): void
    {
        $fail = $this->simpan();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFail . '"');
        header('Content-Length: ' . filesize($fail));
        header('Cache-Control: max-age=0');
        readfile($fail);
        @unlink($fail);
    }
}

/**
 * Penulis ZIP minimum (kaedah "store" + CRC32) supaya .xlsx boleh dijana walaupun sambungan PHP zip tidak diaktifkan
 * (cth. XAMPP lalai). Fail Office Open XML sah walaupun tanpa mampatan.
 */
class KsXlsxZip
{
    private string $data = '';
    private string $pusat = '';
    private int $bil = 0;

    public function addFromString(string $nama, string $isi): void
    {
        $crc = crc32($isi);
        $saiz = strlen($isi);
        [$masa, $tarikh] = [0, (2026 - 1980) << 9 | 1 << 5 | 1];
        $offset = strlen($this->data);
        $this->data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $masa, $tarikh, $crc, $saiz, $saiz, strlen($nama), 0) . $nama . $isi;
        $this->pusat .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $masa, $tarikh, $crc, $saiz, $saiz, strlen($nama), 0, 0, 0, 0, 0, $offset) . $nama;
        $this->bil++;
    }

    public function bina(): string
    {
        return $this->data . $this->pusat
            . pack('VvvvvVVv', 0x06054b50, 0, 0, $this->bil, $this->bil, strlen($this->pusat), strlen($this->data), 0);
    }
}

class KsXlsxSheet
{
    public string $nama;
    private array $lebar;
    private array $baris = [];
    private array $gabung = [];
    private ?int $beku = null;
    private array $tinggi = [];

    public function __construct(string $nama, array $lebar)
    {
        $this->nama = $nama;
        $this->lebar = $lebar;
    }

    public static function lajur(int $i): string   // 0 -> A
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
        return $s;
    }

    /**
     * Tambah satu baris. Setiap sel: nilai biasa, atau [nilai, 'gaya'].
     * Nombor tanpa gaya -> 'nombor'; teks tanpa gaya -> 'teks'. null -> sel kosong (gaya dikekalkan jika diberi).
     */
    public function baris(array $sel = [], ?float $tinggi = null): int
    {
        $this->baris[] = $sel;
        $n = count($this->baris);
        if ($tinggi) $this->tinggi[$n] = $tinggi;
        return $n;
    }

    /** Gabung sel dalam baris terakhir dari lajur $dari sebanyak $bil lajur */
    public function gabung(int $bil, int $dari = 0, ?int $baris = null): void
    {
        $r = $baris ?? count($this->baris);
        $this->gabung[] = self::lajur($dari) . $r . ':' . self::lajur($dari + $bil - 1) . $r;
    }

    /** Bekukan semua baris sehingga baris semasa (kepala jadual kekal semasa skrol) */
    public function bekuSini(): void
    {
        $this->beku = count($this->baris);
    }

    public function xml(): string
    {
        $g = KsXlsx::GAYA;
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $x .= '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>';   // cetak muat selebar satu muka surat
        $x .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0">';
        if ($this->beku) $x .= '<pane ySplit="' . $this->beku . '" topLeftCell="A' . ($this->beku + 1) . '" activePane="bottomLeft" state="frozen"/>';
        $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';
        if ($this->lebar) {
            $x .= '<cols>';
            foreach ($this->lebar as $i => $w) $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            $x .= '</cols>';
        }
        $x .= '<sheetData>';
        foreach ($this->baris as $ri => $sel) {
            $r = $ri + 1;
            $x .= "<row r=\"$r\"" . (isset($this->tinggi[$r]) ? ' ht="' . $this->tinggi[$r] . '" customHeight="1"' : '') . '>';
            foreach (array_values($sel) as $ci => $c) {
                [$v, $gaya] = is_array($c) ? [$c[0], $c[1] ?? null] : [$c, null];
                $gaya ??= (is_int($v) || is_float($v)) ? 'nombor' : 'teks';
                $s = $g[$gaya] ?? 0;
                $ref = self::lajur($ci) . $r;
                if ($v === null || $v === '') {
                    $x .= "<c r=\"$ref\" s=\"$s\"/>";
                } elseif (is_int($v) || is_float($v)) {
                    $x .= "<c r=\"$ref\" s=\"$s\"><v>" . (is_finite((float)$v) ? $v + 0 : 0) . '</v></c>';
                } else {
                    $x .= "<c r=\"$ref\" s=\"$s\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . KsXlsx::e((string)$v) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';
        if ($this->gabung) {
            $x .= '<mergeCells count="' . count($this->gabung) . '">';
            foreach ($this->gabung as $m) $x .= "<mergeCell ref=\"$m\"/>";
            $x .= '</mergeCells>';
        }
        $x .= '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
        return $x;
    }
}
