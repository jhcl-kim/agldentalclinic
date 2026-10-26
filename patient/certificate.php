<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_patient();

$appointmentId = Sanitizer::int($_GET['id'] ?? 0);
if (!$appointmentId) {
    redirect(BASE_URL . '/patient/appointments.php');
}

$userId = current_user()['id'];

$stmt = db()->prepare(
    'SELECT
    a.*, 
    s.name AS service_name, 
    s.price, 
    s.duration_minutes, 
    u.first_name, 
    u.last_name, 
    u.date_of_birth, 
    u.gender, 
    u.address, 
    u.blood_type, 
    u.allergies, 
    u.medical_conditions, 
    d.first_name AS dentist_first, 
    d.last_name AS dentist_last 
    FROM appointments a 
    JOIN services s ON s.id = a.service_id 
    JOIN users u ON u.id = a.patient_id 
    LEFT JOIN users d ON d.role = "dentist" 
    WHERE a.id = ? AND a.patient_id = ? AND a.a_status = "completed"'
);
$stmt->execute([$appointmentId, $userId]);
$data = $stmt->fetch();

if (!$data) {
    redirect(BASE_URL . '/patient/appointments.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Certificate - <?= e(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }
        body{
            font-family:'DM Sans',sans-serif;
            color:#1B3A6B;
            background:#f0f4f8;
            padding:24px;
        }
        .cert{
            max-width:700px;
            margin:0 auto;
            background:#fff;
            border-radius:16px;
            box-shadow:0 8px 40px rgba(27,58,107,.15);
            overflow:hidden;
        }
        .cert-header{
            background:linear-gradient(135deg,#0F2447,#2A5298);
            padding:32px 40px;
            display:flex;
            align-items:center;
            gap:20px;
        }
        .cert-logo{
            width:100px;
            height:58px;
            display:flex;
            align-items:center;
            justify-content:center;
            overflow:hidden;
            flex-shrink:0;
        }
        .cert-logo img{
            width:100%;
            height:100%;
            object-fit:contain;
        }
        .cert-header h1{
            font-family:'Playfair Display',serif;
            font-size:22px;
            color:#fff;
            margin-bottom:4px;
        }
        .cert-header p{
            font-size:12px;
            color:rgba(255,255,255,.6);
        }
        .cert-body{
            padding:36px 40px;
        }
        .cert-title{
            font-family:'Playfair Display',serif;
            font-size:20px;
            text-align:center;
            margin-bottom:28px;
            color:#1B3A6B;
            font-weight:700;
            padding-bottom:16px;
            border-bottom:2px solid #EBF0FA;
        }
        .cert-section{
            margin-bottom:24px;
        }
        .cert-section-title{
            font-size:10px;
            font-weight:600;
            color:#6B7FA3;
            text-transform:uppercase;
            letter-spacing:.1em;
            margin-bottom:12px;
        }
        .cert-grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:12px;
        }
        .cert-field label{
            font-size:11px;
            color:#6B7FA3;
            display:block;
            margin-bottom:3px;
        }
        .cert-field span{
            font-size:14px;
            font-weight:500;
            color:#1B3A6B;
        }
        .cert-notes{
            background:#EBF0FA;
            border-radius:10px;
            padding:16px;
            font-size:13px;
            color:#1B3A6B;
            line-height:1.7;
            white-space:pre-wrap;
        }
        .cert-footer{
            padding:24px 40px;
            border-top:1px solid #EBF0FA;
            display:flex;
            justify-content:space-between;
            align-items:flex-end;
            flex-wrap:wrap;
            gap:16px;
        }
        .cert-sign{
            text-align:center;
        }
        .cert-sign-line{
            width:160px;
            border-top:1.5px solid #1B3A6B;
            margin:0 auto 6px;
        }
        .cert-sign p{
            font-size:12px;
            color:#1B3A6B;
            font-weight:500;
        }
        .cert-sign small{
            font-size:10px;
            color:#6B7FA3;
        }
        .cert-id{
            font-size:11px;
            color:#6B7FA3;
        }
        .print-btn{
            display:block;
            margin:20px auto;
            padding:12px 28px;
            background:linear-gradient(180deg,#2A5298,#1B3A6B);
            color:#fff;
            border:none;
            border-radius:12px;
            cursor:pointer;
            font-size:14px;
            font-weight:500;
            font-family:'DM Sans',sans-serif;
        }
        @media print{
            body{
                background:#fff;
                padding:0;
            }
            .cert{
                box-shadow:none;
                border-radius:0;
            }
            .print-btn{
                display:none;
            }
        }
    </style>
</head>
<body>

<button class="print-btn" onclick="window.print()">Print / Save as PDF</button>

<div class="cert">
    <div class="cert-header">
        <div class="cert-logo">
            <img src="<?= BASE_URL ?>/assets/img/logo-full.svg" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='Clinic'">
        </div>
        <div>
            <h1><?= e(APP_NAME) ?></h1>
            <p><?= e(get_setting('clinic_address', 'Philippines')) ?></p>
        </div>
    </div>

    <div class="cert-body">
        <div class="cert-title">Medical Certificate</div>

        <div class="cert-section">
            <div class="cert-section-title">Patient Information</div>
            <div class="cert-grid">
                <div class="cert-field">
                    <label>Full Name</label>
                    <span><?= e($data['first_name'] . ' ' . $data['last_name']) ?></span>
                </div>
                <?php if ($data['date_of_birth']): ?>
                <div class="cert-field">
                    <label>Date of Birth</label>
                    <span><?= format_date($data['date_of_birth']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($data['gender']): ?>
                <div class="cert-field">
                    <label>Gender</label>
                    <span><?= ucfirst(e($data['gender'])) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($data['blood_type']): ?>
                <div class="cert-field">
                    <label>Blood Type</label>
                    <span><?= e($data['blood_type']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($data['address']): ?>
                <div class="cert-field" style="grid-column:1/-1;">
                    <label>Address</label>
                    <span><?= e($data['address']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="cert-section">
            <div class="cert-section-title">Treatment Details</div>
            <div class="cert-grid">
                <div class="cert-field">
                    <label>Service / Procedure</label>
                    <span><?= e($data['service_name']) ?></span>
                </div>
                <div class="cert-field">
                    <label>Date of Treatment</label>
                    <span><?= format_date($data['appointment_date']) ?></span>
                </div>
                <div class="cert-field">
                    <label>Time</label>
                    <span><?= format_time($data['start_time']) ?> - <?= format_time($data['end_time']) ?></span>
                </div>
                <div class="cert-field">
                    <label>Duration</label>
                    <span><?= e($data['duration_minutes']) ?> minutes</span>
                </div>
            </div>
        </div>

        <?php if ($data['dentist_notes']): ?>
        <div class="cert-section">
            <div class="cert-section-title">Clinical Notes / Prescription</div>
            <div class="cert-notes"><?= e($data['dentist_notes']) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($data['allergies'] || $data['medical_conditions']): ?>
        <div class="cert-section">
            <div class="cert-section-title">Medical Notes</div>
            <div class="cert-grid">
                <?php if ($data['allergies']): ?>
                <div class="cert-field">
                    <label>Known Allergies</label>
                    <span><?= e($data['allergies']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($data['medical_conditions']): ?>
                <div class="cert-field">
                    <label>Medical Conditions</label>
                    <span><?= e($data['medical_conditions']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="cert-footer">
        <div class="cert-id">
            Certificate No.: AGL-<?= str_pad($appointmentId, 6, '0', STR_PAD_LEFT) ?><br>
            Issued: <?= format_date(date('Y-m-d')) ?>
        </div>
        <div class="cert-sign">
            <div class="cert-sign-line"></div>
            <p>Dr. <?= e($data['dentist_first'] . ' ' . $data['dentist_last']) ?></p>
            <small>Attending Dentist</small>
        </div>
    </div>
</div>

<button class="print-btn" onclick="window.print()">Print / Save as PDF</button>

</body>
</html>
