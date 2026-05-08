<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ใบเสร็จ <?= e($billing['invoice_number']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .receipt-header { text-align: center; border-bottom: 2px solid #2E7D32; padding-bottom: 15px; margin-bottom: 20px; }
        .receipt-header h1 { color: #2E7D32; margin: 0; }
        .receipt-info { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .receipt-info div { flex: 1; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 8px 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #E8F5E9; color: #2E7D32; }
        .total-row { font-weight: bold; font-size: 1.2em; }
        .receipt-footer { text-align: center; margin-top: 40px; color: #666; border-top: 1px solid #ddd; padding-top: 15px; }
        .stamp-area { margin-top: 40px; display: flex; justify-content: space-around; }
        .stamp-box { text-align: center; width: 200px; }
        .stamp-line { border-top: 1px solid #333; margin-top: 60px; padding-top: 5px; }
        @media print { body { margin: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #2E7D32; color: white; border: none; border-radius: 8px; cursor: pointer; font-family: 'Sarabun';">
            🖨️ พิมพ์ใบเสร็จ
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #666; color: white; border: none; border-radius: 8px; cursor: pointer; margin-left: 10px; font-family: 'Sarabun';">
            ปิด
        </button>
    </div>

    <div class="receipt-header">
        <h1>🏥 ระบบบริหารโรงพยาบาล</h1>
        <h2>ใบเสร็จรับเงิน</h2>
        <p>Hospital Administration System - Receipt</p>
    </div>

    <div class="receipt-info">
        <div>
            <p><strong>เลขที่ใบเสร็จ:</strong> <?= e($billing['invoice_number']) ?></p>
            <p><strong>วันที่ออก:</strong> <?= toThaiDate($billing['issue_date']) ?></p>
        </div>
        <div style="text-align: right;">
            <p><strong>ผู้ป่วย:</strong> <?= e($billing['patient_name']) ?></p>
            <p><strong>HN:</strong> <?= e($billing['hn']) ?></p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>รายการ</th>
                <th style="text-align: right;">จำนวนเงิน (บาท)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ค่ารักษาพยาบาล</td>
                <td style="text-align: right;"><?= number_format($billing['total_amount'], 2) ?></td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td>ยอดรวมทั้งสิ้น</td>
                <td style="text-align: right;"><?= number_format($billing['total_amount'], 2) ?> บาท</td>
            </tr>
            <tr>
                <td>ชำระแล้ว</td>
                <td style="text-align: right;"><?= number_format($billing['paid_amount'], 2) ?> บาท</td>
            </tr>
            <?php $remaining = $billing['total_amount'] - $billing['paid_amount']; ?>
            <?php if ($remaining > 0): ?>
            <tr>
                <td>คงเหลือ</td>
                <td style="text-align: right; color: red;"><?= number_format($remaining, 2) ?> บาท</td>
            </tr>
            <?php endif; ?>
        </tfoot>
    </table>

    <?php if ($billing['payment_method']): ?>
    <p><strong>วิธีชำระเงิน:</strong> <?= e($billing['payment_method']) ?></p>
    <?php endif; ?>
    <?php if ($billing['notes']): ?>
    <p><strong>หมายเหตุ:</strong> <?= e($billing['notes']) ?></p>
    <?php endif; ?>

    <div class="stamp-area">
        <div class="stamp-box">
            <div class="stamp-line">ผู้ชำระเงิน</div>
        </div>
        <div class="stamp-box">
            <div class="stamp-line">ผู้รับเงิน</div>
        </div>
    </div>

    <div class="receipt-footer">
        <p>ขอบคุณที่ใช้บริการ</p>
        <p><small>เอกสารนี้ออกโดยระบบอัตโนมัติ</small></p>
    </div>
</body>
</html>
