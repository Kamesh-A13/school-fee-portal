<?php
/**
 * PDF Receipt Generator using FPDF
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../vendor/fpdf/fpdf.php';

function generateReceiptPDF(array $p): void {
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(false);

    // ── Background / border ────────────────────────────────────
    $pdf->SetFillColor(245, 247, 255);
    $pdf->Rect(10, 10, 190, 277, 'F');

    // ── Header bar ────────────────────────────────────────────
    $pdf->SetFillColor(108, 99, 255);
    $pdf->Rect(10, 10, 190, 45, 'F');

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 22);
    $pdf->SetXY(15, 20);
    $pdf->Cell(180, 10, APP_FULL_NAME, 0, 1, 'C');

    $pdf->SetFont('Arial', '', 12);
    $pdf->SetXY(15, 33);
    $pdf->Cell(180, 8, 'Payment Receipt', 0, 1, 'C');

    // ── Receipt number badge ───────────────────────────────────
    $pdf->SetFillColor(72, 199, 116);
    $pdf->RoundedRect(65, 52, 80, 12, 3, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetXY(65, 54);
    $pdf->Cell(80, 8, 'Receipt: ' . $p['receipt_number'], 0, 0, 'C');

    // ── Student info section ───────────────────────────────────
    $pdf->SetTextColor(60, 60, 80);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetXY(15, 72);
    $pdf->Cell(180, 8, 'Student Information', 0, 1, 'L');

    $pdf->SetDrawColor(200, 200, 220);
    $pdf->Line(15, 81, 205, 81);

    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(80, 80, 100);
    $y = 85;
    $fields = [
        ['Student Name',   $p['student_name']],
        ['Reg. Number',    $p['regno']],
        ['Class',          $p['class_name']],
        ['Email',          $p['student_email'] ?? '—'],
    ];
    foreach ($fields as [$label, $value]) {
        $pdf->SetXY(15, $y);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(60, 7, $label . ':', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(120, 7, $value, 0, 1, 'L');
        $y += 8;
    }

    // ── Payment details section ────────────────────────────────
    $y += 5;
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(60, 60, 80);
    $pdf->SetXY(15, $y);
    $pdf->Cell(180, 8, 'Payment Details', 0, 1, 'L');
    $y += 9;
    $pdf->Line(15, $y, 205, $y);
    $y += 5;

    $mode = ucfirst($p['payment_mode']);
    $paidAt = $p['paid_at'] ? date('d M Y, h:i A', strtotime($p['paid_at'])) : '—';
    $paymentFields = [
        ['Installment',    $p['installment_label']],
        ['Amount Paid',    CURRENCY_SYMBOL . number_format($p['amount'], 2)],
        ['Payment Mode',   $mode],
        ['Payment Date',   $paidAt],
        ['Transaction ID', $p['razorpay_payment_id'] ?: ($p['offline_note'] ?: 'Offline Payment')],
        ['Status',         'PAID'],
    ];
    foreach ($paymentFields as [$label, $value]) {
        $pdf->SetXY(15, $y);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(80, 80, 100);
        $pdf->Cell(60, 7, $label . ':', 0, 0, 'L');
        if ($label === 'Amount Paid') {
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->SetTextColor(108, 99, 255);
        } elseif ($label === 'Status') {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->SetTextColor(72, 199, 116);
        } else {
            $pdf->SetFont('Arial', '', 10);
            $pdf->SetTextColor(40, 40, 60);
        }
        $pdf->Cell(120, 7, $value, 0, 1, 'L');
        $y += 8;
    }

    // ── Amount box ────────────────────────────────────────────
    $y += 10;
    $pdf->SetFillColor(108, 99, 255);
    $pdf->Rect(40, $y, 130, 22, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetXY(40, $y + 4);
    $pdf->Cell(130, 14, 'Amount Paid: ' . CURRENCY_SYMBOL . number_format($p['amount'], 2), 0, 0, 'C');

    // ── Footer ────────────────────────────────────────────────
    $pdf->SetFillColor(108, 99, 255);
    $pdf->Rect(10, 265, 190, 22, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetXY(15, 270);
    $pdf->Cell(180, 6, 'This is a computer-generated receipt and does not require a signature.', 0, 1, 'C');
    $pdf->SetXY(15, 277);
    $pdf->Cell(180, 6, APP_FULL_NAME . ' | Generated on ' . date('d M Y'), 0, 0, 'C');

    $pdf->Output('D', 'Receipt_' . $p['receipt_number'] . '.pdf');
    exit;
}

// ── FPDF Helper for Rounded Rectangle ─────────────────────────
if (!function_exists('fpdf_rounded_rect_helper')) {
    function fpdf_rounded_rect_helper() {} // marker
}
// Monkey-patch RoundedRect onto FPDF if not present
if (!method_exists('FPDF', 'RoundedRect')) {
    class FPDF extends \FPDF {
        public function RoundedRect(float $x, float $y, float $w, float $h, float $r, string $style = ''): void {
            $k = $this->k;
            $hp = $this->h;
            if ($style === 'F') $op = 'f';
            elseif ($style === 'FD' || $style === 'DF') $op = 'B';
            else $op = 'S';
            $MyArc = 4 / 3 * (sqrt(2) - 1);
            $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
            $xc = $x + $w - $r;
            $yc = $y + $r;
            $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
            $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
            $xc = $x + $w - $r;
            $yc = $y + $h - $r;
            $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
            $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
            $xc = $x + $r;
            $yc = $y + $h - $r;
            $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
            $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
            $xc = $x + $r;
            $yc = $y + $r;
            $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
            $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
            $this->_out($op);
        }
        private function _Arc(float $x1, float $y1, float $x2, float $y2, float $x3, float $y3): void {
            $h = $this->h;
            $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c',
                $x1 * $this->k, ($h - $y1) * $this->k,
                $x2 * $this->k, ($h - $y2) * $this->k,
                $x3 * $this->k, ($h - $y3) * $this->k));
        }
    }
}
