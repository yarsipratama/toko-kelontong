<?php
require_once '../../config/database.php';
require_once '../../config/session.php';
require_login();

require_once '../../assets/libs/fpdf/fpdf.php';

class PDF extends FPDF
{
    protected $col_w = 190;
    protected $line_h = 3.5;

    function Header()
    {
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(0, 8, 'LAPORAN LENGKAP TOKO KELONTONG', 0, 1, 'C');
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 4, 'Dicetak: ' . date('d/m/Y H:i'), 0, 1, 'C');
        $this->Ln(5);
    }

    function Footer()
    {
        $this->SetY(-14);
        $this->SetFont('Arial', 'I', 7);
        $this->Cell(0, 8, 'Hal ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function SectionTitle($label, $width = null)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(44, 62, 80);
        $this->SetTextColor(255, 255, 255);
        if ($width) {
            $offset = ($this->col_w - $width) / 2 + $this->lMargin;
            $this->SetX($offset);
            $this->Rect($offset, $this->GetY(), $width, 7, 'F');
            $this->MultiCell($width, 7, '  ' . $label, 0, 'J');
        } else {
            $this->Rect($this->lMargin, $this->GetY(), $this->col_w, 7, 'F');
            $this->MultiCell($this->col_w, 7, '  ' . $label, 0, 'J');
        }
        $this->SetTextColor(0, 0, 0);
        $this->Ln(3);
    }

    function NbLines($w, $text)
    {
        $cw = &$this->CurrentFont['cw'];
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $words = explode(' ', $text);
        $nb = 0;
        $len = 0;
        foreach ($words as $word) {
            $word_len = 0;
            for ($i = 0; $i < strlen($word); $i++) {
                $word_len += $cw[$word[$i]] ?? 500;
            }
            if ($len + $word_len > $wmax) {
                $nb++;
                $len = $word_len;
            } else {
                $len += $word_len + ($len > 0 ? $cw[' '] : 0);
            }
        }
        return $nb + 1;
    }

    function SummaryRow($data)
    {
        $vals = [
            [$data['produk'], 'Produk', 41, 128, 185],
            [$data['kategori'], 'Kategori', 46, 204, 113],
            [$data['transaksi'], 'Transaksi', 52, 152, 219],
            [$data['pendapatan'], 'Pendapatan', 241, 196, 15],
            [$data['modal'], 'Modal', 231, 76, 60],
            [$data['laba'], 'Laba', 46, 204, 113],
            [$data['user'], 'User', 149, 165, 166],
        ];
        $w = [16, 16, 20, 34, 34, 34, 16];
        $total_w = array_sum($w);
        $offset = ($this->col_w - $total_w) / 2 + $this->lMargin;

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 8);
        $x0 = $this->GetX();
        $this->SetX($offset);
        for ($i = 0; $i < 7; $i++) {
            $this->SetFillColor($vals[$i][2], $vals[$i][3], $vals[$i][4]);
            $this->Cell($w[$i], 7, ' ' . $vals[$i][0], 'LTB', 0, 'L', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 6);
        $this->SetFillColor(248, 249, 250);
        $this->SetX($offset);
        for ($i = 0; $i < 7; $i++) {
            $this->Cell($w[$i], 4, ' ' . $vals[$i][1], 'LRB', 0, 'L', true);
        }
        $this->Ln();
        $this->SetX($offset);
        $x_end = $offset + $total_w;
        $this->SetDrawColor(189, 195, 199);
        $this->Line($offset, $this->GetY(), $x_end, $this->GetY());
        $this->Ln(5);
        $this->SetDrawColor(0, 0, 0);
    }

    function BasicTable($headers, $rows, $colWidths)
    {
        $this->_currentHeaders = $headers;
        $this->_drawHeader($headers, $colWidths);
        $i = 0;
        foreach ($rows as $row) {
            $i++;
            $fill = ($i % 2 == 0);
            $highlight = isset($row['_highlight']) && $row['_highlight'];
            $this->_drawRow($row['cells'], $colWidths, $fill, $highlight);
        }
        $this->Ln(5);
    }

    function _drawHeader($headers, $colWidths)
    {
        $total_w = array_sum($colWidths);
        $offset = ($this->col_w - $total_w) / 2 + $this->lMargin;
        $this->SetX($offset);
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(44, 62, 80);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(44, 62, 80);
        foreach ($headers as $i => $h) {
            $border = $i == 0 ? 'LTB' : ($i == count($headers) - 1 ? 'RTB' : 'TB');
            $this->Cell($colWidths[$i], 6, ' ' . $h, $border, 0, 'L', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(189, 195, 199);
        $this->SetFont('Arial', '', 7);
    }

    function _drawRow($data, $colWidths, $fill = false, $highlight = false)
    {
        $total_w = array_sum($colWidths);
        $offset = ($this->col_w - $total_w) / 2 + $this->lMargin;

        $nb = 0;
        for ($i = 0; $i < count($data); $i++) {
            $nb = max($nb, $this->NbLines($colWidths[$i], $data[$i]));
        }
        $h = $this->line_h * max($nb, 1);

        if ($this->GetY() + $h > $this->PageBreakTrigger - 2) {
            $this->AddPage();
            $this->SetX($offset);
            $this->SetFont('Arial', 'B', 7);
            $this->SetFillColor(44, 62, 80);
            $this->SetTextColor(255, 255, 255);
            $this->SetDrawColor(44, 62, 80);
            foreach ($colWidths as $i => $w) {
                $border = $i == 0 ? 'LTB' : ($i == count($colWidths) - 1 ? 'RTB' : 'TB');
                $this->Cell($w, 6, ' ' . ($this->_currentHeaders[$i] ?? ''), $border, 0, 'L', true);
            }
            $this->Ln();
            $this->SetTextColor(0, 0, 0);
            $this->SetDrawColor(189, 195, 199);
            $this->SetFont('Arial', '', 7);
        }

        $y = $this->GetY();
        $x = $offset;

        if ($highlight) $this->SetFillColor(255, 243, 205);
        elseif ($fill) $this->SetFillColor(245, 247, 250);
        else $this->SetFillColor(255, 255, 255);

        for ($i = 0; $i < count($data); $i++) {
            $align = (is_numeric(str_replace(['Rp','.',','],'', $data[$i])) && $data[$i] != '' ? 'R' : 'L');
            $this->SetXY($x, $y);
            $this->MultiCell($colWidths[$i], $this->line_h, ' ' . $data[$i], 0, $align, $fill || $highlight);
            $this->SetXY($x, $y);
            $this->Cell($colWidths[$i], $h, '', 1, 0, 'L', false);
            $x += $colWidths[$i];
        }
        $this->SetXY($offset, $y + $h);
    }

    function _niceMax($val)
    {
        if ($val <= 0) return 100000;
        $exp = floor(log10($val));
        $base = $val / pow(10, $exp);
        if ($base <= 1.5) $nice = 2;
        elseif ($base <= 3.5) $nice = 5;
        else $nice = 10;
        return $nice * pow(10, $exp);
    }

    function DrawBarChart($data, $labelKey, $series, $colors, $seriesLabels)
    {
        if (count($data) == 0) {
            $this->EmptyRow(5);
            return;
        }

        $chartW = 170;
        $chartH = 55;
        $mL = 24;
        $mR = 3;
        $mT = 12;
        $mB = 8;
        $plotW = $chartW - $mL - $mR;
        $plotH = $chartH - $mT - $mB;

        $maxVal = 0;
        foreach ($data as $d) {
            foreach ($series as $s) {
                $maxVal = max($maxVal, (float)$d[$s]);
            }
        }
        $nice = $this->_niceMax($maxVal);
        $steps = 4;
        $stepVal = $nice / $steps;

        $mid = ($this->col_w - $chartW) / 2;
        $sX = $this->lMargin + $mid;
        $sY = $this->GetY();

        if ($sY + $chartH + 5 > $this->PageBreakTrigger) {
            $this->AddPage();
            $sY = $this->GetY();
        }

        $this->SetDrawColor(44, 62, 80);
        $this->Line($sX, $sY, $sX + $chartW, $sY);
        $this->SetDrawColor(0, 0, 0);

        // Y gridlines & labels
        $this->SetFont('Arial', '', 5.5);
        $this->SetTextColor(130, 130, 130);
        $this->SetDrawColor(220, 220, 220);
        for ($i = 0; $i <= $steps; $i++) {
            $y = $sY + $mT + $plotH - ($i / $steps) * $plotH;
            $val = $i * $stepVal;
            if ($i > 0) $this->Line($sX + $mL, $y, $sX + $chartW - $mR, $y);
            $label = 'Rp' . number_format($val, 0, ',', '.');
            $this->SetXY($sX, $y - 2);
            $this->Cell($mL - 1, 4, $label, 0, 0, 'R');
        }
        $this->SetTextColor(0, 0, 0);

        // Bottom axis
        $baseY = $sY + $mT + $plotH;
        $this->SetDrawColor(150, 150, 150);
        $this->Line($sX + $mL, $baseY, $sX + $chartW - $mR, $baseY);

        // Bars
        $n = count($data);
        $barGap = $plotW * 0.05 / ($n * count($series));
        $barGroupW = $plotW / $n;
        $barTotalW = $barGroupW - $barGap * (count($series) + 1);
        $barW = $barTotalW / count($series);

        $this->SetFont('Arial', '', 5);
        for ($idx = 0; $idx < $n; $idx++) {
            $d = $data[$idx];
            $xBase = $sX + $mL + $idx * $barGroupW + $barGap;

            foreach ($series as $si => $s) {
                $val = (float)$d[$s];
                $barH = ($val / $nice) * $plotH;
                if ($barH < 0.5) $barH = 0.5;
                $x = $xBase + $si * ($barW + $barGap);
                $y = $baseY - $barH;

                $this->SetFillColor($colors[$si][0], $colors[$si][1], $colors[$si][2]);
                $this->Rect($x, $y, $barW, $barH, 'DF');
            }

            // X label
            $label = date('d/m', strtotime($d[$labelKey]));
            $this->SetXY($xBase, $baseY + 1);
            $this->Cell($barGroupW - $barGap, 4, $label, 0, 0, 'C');
        }

        // Legend
        $this->SetFont('Arial', '', 6);
        $lx = $sX + 5;
        $ly = $sY + 2;
        foreach ($series as $si => $s) {
            $this->SetFillColor($colors[$si][0], $colors[$si][1], $colors[$si][2]);
            $this->Rect($lx, $ly, 4, 4, 'DF');
            $this->SetXY($lx + 5, $ly - 1);
            $this->Cell(30, 5, $seriesLabels[$si], 0, 0, 'L');
            $lx += 40;
        }

        $this->SetY($sY + $chartH + 4);
    }

    function EmptyRow($colspan, $msg = 'Tidak ada data')
    {
        $w = $this->col_w / max($colspan, 1);
        $this->Cell($w * $colspan, 5, $msg, 1, 1, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

$total_produk = fetch_assoc(query("SELECT COUNT(*) as total FROM products"))['total'];
$total_kategori = fetch_assoc(query("SELECT COUNT(*) as total FROM categories"))['total'];
$total_transaksi = fetch_assoc(query("SELECT COUNT(*) as total FROM transactions"))['total'];
$total_pendapatan = fetch_assoc(query("SELECT SUM(total) as total FROM transactions"))['total'] ?? 0;
$total_modal = fetch_assoc(query("SELECT COALESCE(SUM(p.harga_beli * ti.qty),0) as total FROM transaction_items ti JOIN products p ON ti.produk_id = p.id_products"))['total'];
$total_laba = $total_pendapatan - $total_modal;
$total_user = fetch_assoc(query("SELECT COUNT(*) as total FROM users"))['total'];

$chart_data = fetch_all(query("SELECT DATE(t.created_at) as tgl, SUM(t.total) as pendapatan, COALESCE(SUM(p.harga_beli * ti.qty),0) as modal FROM transactions t JOIN transaction_items ti ON ti.transaksi_id = t.id JOIN products p ON ti.produk_id = p.id_products WHERE t.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(t.created_at) ORDER BY tgl ASC"));
$stok_menipis = fetch_all(query("SELECT * FROM products WHERE stok <= stok_minimum ORDER BY stok ASC"));
$produk_all = fetch_all(query("SELECT p.*, c.nama as kategori FROM products p JOIN categories c ON p.kategori_id = c.id ORDER BY p.kode ASC"));
$kategori_all = fetch_all(query("SELECT * FROM categories ORDER BY nama ASC"));
$users_all = fetch_all(query("SELECT user_id, username, nama_lengkap, role, created_at FROM users ORDER BY nama_lengkap ASC"));
$transaksi_all = fetch_all(query("SELECT t.*, u.nama_lengkap FROM transactions t JOIN users u ON t.user_id = u.user_id ORDER BY t.created_at DESC LIMIT 50"));
$produk_terlaris = fetch_all(query("SELECT p.nama,p.kode,SUM(ti.qty) as total_qty,SUM(ti.subtotal) as total_sub FROM transaction_items ti JOIN products p ON ti.produk_id=p.id_products JOIN transactions t ON ti.transaksi_id=t.id GROUP BY ti.produk_id ORDER BY total_qty DESC LIMIT 10"));

// A. Ringkasan
$pdf->SectionTitle('A. RINGKASAN');
$pdf->SummaryRow([
    'produk' => $total_produk,
    'kategori' => $total_kategori,
    'transaksi' => $total_transaksi,
    'pendapatan' => 'Rp ' . number_format($total_pendapatan, 0, ',', '.'),
    'modal' => 'Rp ' . number_format($total_modal, 0, ',', '.'),
    'laba' => 'Rp ' . number_format($total_laba, 0, ',', '.'),
    'user' => $total_user,
]);

// B. Grafik Penjualan
$pdf->SectionTitle('B. GRAFIK PENJUALAN (7 HARI TERAKHIR)', 148);
if (count($chart_data) > 0) {
    $pdf->DrawBarChart(
        $chart_data,
        'tgl',
        ['pendapatan', 'modal'],
        [[52, 152, 219], [231, 76, 60]],
        ['Pendapatan', 'Modal']
    );
} else {
    $pdf->EmptyRow(5);
}

// C. Stok Menipis
if ($pdf->GetY() > 230) $pdf->AddPage();
$pdf->SectionTitle('C. STOK MENIPIS');
if (count($stok_menipis) > 0) {
    $h = ['No', 'Kode', 'Nama Produk', 'Stok', 'Stok Min'];
    $r = [];
    $no = 1;
    foreach ($stok_menipis as $p) {
        $r[] = ['cells' => [$no++, $p['kode'], $p['nama'], $p['stok'], $p['stok_minimum']], '_highlight' => true];
    }
    $pdf->BasicTable($h, $r, [10, 30, 90, 30, 30]);
} else {
    $pdf->EmptyRow(5);
}

// D. Daftar Produk
if ($pdf->GetY() > 200) $pdf->AddPage();
$pdf->SectionTitle('D. DAFTAR PRODUK');
$h = ['No', 'Kode', 'Nama', 'Kategori', 'H. Beli', 'H. Jual', 'Stok'];
$r = [];
$no = 1;
foreach ($produk_all as $p) {
    $r[] = ['cells' => [
        $no++, $p['kode'], $p['nama'], $p['kategori'],
        'Rp ' . number_format($p['harga_beli'], 0, ',', '.'),
        'Rp ' . number_format($p['harga_jual'], 0, ',', '.'),
        $p['stok']
    ]];
}
$pdf->BasicTable($h, $r, [10, 24, 56, 34, 28, 28, 10]);

// E. Daftar Kategori
$pdf->AddPage();
$pdf->SectionTitle('E. DAFTAR KATEGORI');
$h = ['No', 'Nama Kategori'];
$r = [];
$no = 1;
foreach ($kategori_all as $k) {
    $r[] = ['cells' => [$no++, $k['nama']]];
}
$pdf->BasicTable($h, $r, [10, 180]);

// F. Daftar Pengguna
$pdf->SectionTitle('F. DAFTAR PENGGUNA');
$h = ['No', 'Nama', 'Username', 'Role', 'Bergabung'];
$r = [];
$no = 1;
foreach ($users_all as $u) {
    $r[] = ['cells' => [$no++, $u['nama_lengkap'], $u['username'], ucfirst($u['role']), date('d/m/Y', strtotime($u['created_at']))]];
}
$pdf->BasicTable($h, $r, [10, 48, 44, 30, 58]);

// G. Transaksi (50 Terakhir)
if ($pdf->GetY() > 180) $pdf->AddPage();
$pdf->SectionTitle('G. TRANSAKSI (50 TERAKHIR)');
$h = ['No', 'No. Transaksi', 'Kasir', 'Total', 'Bayar', 'Kembali', 'Waktu'];
$r = [];
$no = 1;
foreach ($transaksi_all as $t) {
    $r[] = ['cells' => [
        $no++, $t['no_transaksi'], $t['nama_lengkap'],
        'Rp ' . number_format($t['total'], 0, ',', '.'),
        'Rp ' . number_format($t['bayar'], 0, ',', '.'),
        'Rp ' . number_format($t['kembalian'], 0, ',', '.'),
        date('d/m/Y H:i', strtotime($t['created_at']))
    ]];
}
$pdf->BasicTable($h, $r, [10, 44, 32, 30, 30, 30, 14]);

// H. Produk Terlaris
$pdf->AddPage();
$pdf->SectionTitle('H. PRODUK TERLARIS');
if (count($produk_terlaris) > 0) {
    $h = ['No', 'Kode', 'Nama', 'Terjual', 'Total'];
    $r = [];
    $no = 1;
    foreach ($produk_terlaris as $p) {
        $r[] = ['cells' => [$no++, $p['kode'], $p['nama'], $p['total_qty'], 'Rp ' . number_format($p['total_sub'], 0, ',', '.')]];
    }
    $pdf->BasicTable($h, $r, [10, 28, 68, 22, 62]);
} else {
    $pdf->EmptyRow(5);
}

$pdf->Output('D', 'laporan-lengkap-toko-kelontong-' . date('Y-m-d') . '.pdf');
