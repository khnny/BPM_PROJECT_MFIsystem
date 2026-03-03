<?php
/**
 * Client Statement PDF – well-structured PDF (not a UI screenshot).
 * GET: client_id, start_date, end_date
 */
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/lib/fpdf.php';

if (!isLoggedIn()) {
    header('Location: ../../index.php');
    exit;
}

$clientId = (int)($_GET['client_id'] ?? 0);
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

if (!$clientId) {
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Missing client_id';
    exit;
}

require_once __DIR__ . '/../../../web_app/models/Report.php';
$database = new Database();
$db = $database->getConnection();
$report = new Report($db);
$stmt = $report->getClientStatement($clientId, $startDate, $endDate);

if (!$stmt) {
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Client or data not found.';
    exit;
}

$client = $stmt['client'];
$loans = $stmt['loans'];
$paymentsByLoan = $stmt['payments_by_loan'];

// Safe text for FPDF (Latin-1)
function pdfText($s) {
    if ($s === null || $s === '') return '';
    $s = (string) $s;
    if (function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s);
        return $t !== false ? $t : preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '?', $s);
    }
    return preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '?', $s);
}

// Flatten payments for the PDF table (with loan number)
$allPayments = [];
foreach ($paymentsByLoan as $loanId => $payments) {
    $loanNumber = null;
    foreach ($loans as $l) {
        if ((int)$l['id'] === (int)$loanId) {
            $loanNumber = $l['loan_number'];
            break;
        }
    }
    foreach ($payments as $p) {
        $p['loan_number'] = $loanNumber ?? $p['loan_number'] ?? '-';
        $allPayments[] = $p;
    }
}
// Sort by date descending for display
usort($allPayments, function ($a, $b) {
    return strcmp($b['payment_date'], $a['payment_date']);
});

class ClientStatementPDF extends FPDF
{
    public $appName = 'LenDen';
    public $periodStart = '';
    public $periodEnd = '';

    public function Header()
    {
        $this->SetFont('Helvetica', 'B', 16);
        $this->SetTextColor(40, 40, 40);
        $this->Cell(0, 10, $this->appName, 0, 1, 'L');
        $this->SetFont('Helvetica', '', 11);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(0, 6, 'Client Statement', 0, 1, 'L');
        $this->Ln(2);
    }

    public function Footer()
    {
        $this->SetY(-18);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 6, 'Generated on ' . date('d M Y H:i') . ' | ' . $this->appName . ' | Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'C');
    }

    public function sectionTitle($title)
    {
        $this->Ln(4);
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(40, 40, 40);
        $this->Cell(0, 7, $title, 0, 1, 'L');
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(0, 0, 0);
        $this->Ln(1);
    }

    public function tableHeader($headers, $widths)
    {
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(240, 240, 240);
        $this->SetDrawColor(200, 200, 200);
        for ($i = 0; $i < count($headers); $i++) {
            $w = $widths[$i] ?? 0;
            if ($w <= 0) {
                $total = array_sum($widths);
                $w = $total > 0 ? (190 - $total) : 40;
            }
            $this->Cell($w, 7, $headers[$i], 1, 0, 'L', true);
        }
        $this->Ln();
        $this->SetFont('Helvetica', '', 9);
        $this->SetFillColor(255, 255, 255);
    }

    public function tableRow($cells, $widths)
    {
        for ($i = 0; $i < count($cells); $i++) {
            $w = $widths[$i] ?? 40;
            $this->Cell($w, 6, $cells[$i], 1, 0, 'L');
        }
        $this->Ln();
    }
}

$pdf = new ClientStatementPDF();
$pdf->AliasNbPages('{nb}');
$pdf->SetAutoPageBreak(true, 22);
$pdf->AddPage();
$pdf->appName = defined('APP_NAME') ? APP_NAME : 'LenDen';
$pdf->periodStart = $startDate;
$pdf->periodEnd = $endDate;

// Client details block
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->SetTextColor(30, 30, 30);
$pdf->Cell(0, 6, 'Client Information', 0, 1, 'L');
$pdf->SetDrawColor(220, 220, 220);
$pdf->SetFillColor(248, 248, 248);
$pdf->Rect($pdf->GetX(), $pdf->GetY(), 190, 28, 'FD');
$pdf->Ln(2);
$pdf->SetFont('Helvetica', '', 10);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(95, 6, 'Code: ' . pdfText($client['client_code'] ?? '-'), 0, 0, 'L');
$pdf->Cell(95, 6, 'Period: ' . date('d M Y', strtotime($startDate)) . ' to ' . date('d M Y', strtotime($endDate)), 0, 1, 'L');
$pdf->Cell(95, 6, 'Name: ' . pdfText(trim(($client['first_name'] ?? '') . ' ' . ($client['last_name'] ?? ''))), 0, 0, 'L');
$pdf->Cell(95, 6, 'Phone: ' . pdfText($client['phone'] ?? '-'), 0, 1, 'L');
$pdf->Cell(190, 6, 'Email: ' . pdfText($client['email'] ?? '-'), 0, 1, 'L');
$pdf->Ln(2);

// Loans section
$pdf->sectionTitle('Loans');
$loanHeaders = ['Loan #', 'Principal', 'Total', 'Status', 'Applied'];
$loanWidths = [32, 38, 38, 32, 50];
$pdf->tableHeader($loanHeaders, $loanWidths);
foreach ($loans as $l) {
    $pdf->tableRow([
        pdfText($l['loan_number']),
        'PHP ' . number_format((float)$l['principal_amount'], 2),
        'PHP ' . number_format((float)$l['total_amount'], 2),
        pdfText(ucfirst($l['status'] ?? '')),
        date('d M Y', strtotime($l['application_date'] ?? 'now'))
    ], $loanWidths);
}

// Payments section
$pdf->sectionTitle('Payments');
$payHeaders = ['Receipt #', 'Loan #', 'Amount', 'Date'];
$payWidths = [45, 40, 50, 55];
$pdf->tableHeader($payHeaders, $payWidths);
if (empty($allPayments)) {
    $pdf->tableRow(['No payments in this period.', '', '', ''], $payWidths);
} else {
    foreach ($allPayments as $p) {
        $pdf->tableRow([
            pdfText($p['receipt_number'] ?? $p['payment_number'] ?? '-'),
            pdfText($p['loan_number'] ?? '-'),
            'PHP ' . number_format((float)$p['amount'], 2),
            date('d M Y', strtotime($p['payment_date'] ?? 'now'))
        ], $payWidths);
    }
}

$pdf->Ln(4);
$pdf->SetFont('Helvetica', 'I', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 6, 'This statement is computer-generated. For disputes, contact the office with your client code and period.', 0, 1, 'L');

$filename = 'Client_Statement_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $client['client_code'] ?? 'client') . '_' . date('Y-m-d') . '.pdf';
$pdf->Output('D', $filename);
