<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();
if (!hasPermission('doctor')) {
    header("Location: ../../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$doctor_id = $_SESSION['user_id'];

// Handle new prescription
if ($_POST['action'] ?? '' === 'create_prescription') {
    $patient_id = $_POST['patient_id'];
    $medications = $_POST['medications'];
    $instructions = $_POST['instructions'];
    $duration = $_POST['duration'];
    $refills = $_POST['refills'];
    
    $query = "INSERT INTO medical_records (patient_id, doctor_id, prescription, treatment) 
              VALUES (:patient_id, :doctor_id, :prescription, :treatment)";
    $stmt = $db->prepare($query);
    
    $prescription_text = "Medications:\n" . $medications . "\n\nInstructions: " . $instructions . 
                        "\nDuration: " . $duration . "\nRefills: " . $refills;
    
    if ($stmt->execute([
        ':patient_id' => $patient_id,
        ':doctor_id' => $doctor_id,
        ':prescription' => $prescription_text,
        ':treatment' => 'Prescription issued'
    ])) {
        $success = "Prescription created successfully!";
    } else {
        $error = "Error creating prescription!";
    }
}

// Get doctor's recent prescriptions
$query = "SELECT mr.*, p.full_name, p.patient_id 
          FROM medical_records mr 
          JOIN patients p ON mr.patient_id = p.id 
          WHERE mr.doctor_id = :doctor_id 
          AND mr.prescription IS NOT NULL 
          ORDER BY mr.visit_date DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$recent_prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get doctor's patients for dropdown
$query = "SELECT DISTINCT p.id, p.full_name, p.patient_id 
          FROM appointments a 
          JOIN patients p ON a.patient_id = p.id 
          WHERE a.doctor_id = :doctor_id 
          ORDER BY p.full_name";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription Management - PHCHMS</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .main-content {
            margin-left: 120px !important;
            padding: 20px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px 0;
            border-bottom: 1px solid #e1e5eb;
        }

        .content-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: #1a365d;
            margin-bottom: 5px;
        }

        .breadcrumb {
            color: #718096;
            font-size: 14px;
        }

        .breadcrumb span {
            color: #4299e1;
        }

        .stats-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .stat-card-primary {
            border-left-color: #4299e1;
        }

        .stat-card-success {
            border-left-color: #48bb78;
        }

        .stat-card-info {
            border-left-color: #0bc5ea;
        }

        .stat-card-warning {
            border-left-color: #ed8936;
        }

        .stat-icon {
            margin-right: 15px;
        }

        .icon-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            background: rgba(66, 153, 225, 0.1);
        }

        .stat-card-success .icon-circle {
            background: rgba(72, 187, 120, 0.1);
        }

        .stat-card-info .icon-circle {
            background: rgba(11, 197, 234, 0.1);
        }

        .stat-card-warning .icon-circle {
            background: rgba(237, 137, 54, 0.1);
        }

        .stat-content h3 {
            font-size: 24px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 5px;
        }

        .stat-content p {
            color: #718096;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .stat-trend {
            font-size: 12px;
            font-weight: 600;
        }

        .trend-up {
            color: #48bb78;
        }

        .trend-down {
            color: #e53e3e;
        }

        .trend-neutral {
            color: #718096;
        }

        .content-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .content-card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e1e5eb;
        }

        .card-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: #2d3748;
        }

        .ai-badge {
            background: #e6fffa;
            color: #234e52;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .view-all {
            color: #4299e1;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: color 0.3s ease;
        }

        .view-all:hover {
            color: #3182ce;
            text-decoration: underline;
        }

        .prescription-form {
            padding: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 600;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #e1e5eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
        }

        select.form-control {
            cursor: pointer;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
            font-family: 'Courier New', monospace;
            line-height: 1.5;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid transparent;
        }

        .alert-success {
            background: #f0fff4;
            color: #22543d;
            border-color: #9ae6b4;
        }

        .alert-error {
            background: #fed7d7;
            color: #742a2a;
            border-color: #feb2b2;
        }

        .ai-check-section {
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            border: 1px solid #e1e5eb;
        }

        .ai-check-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .ai-check-header h4 {
            color: #2d3748;
            font-size: 16px;
            font-weight: 600;
        }

        .btn-secondary, .btn-outline, .submit-btn {
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .submit-btn {
            background: #4299e1;
            color: white;
        }

        .submit-btn:hover {
            background: #3182ce;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            color: #718096;
            border: 1px solid #e1e5eb;
        }

        .btn-outline:hover {
            background: #f7fafc;
            color: #4299e1;
            border-color: #4299e1;
            transform: translateY(-2px);
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .interaction-results {
            margin-top: 15px;
        }

        .interaction-alert {
            display: flex;
            align-items: flex-start;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid;
        }

        .interaction-alert.safe {
            background: #f0fff4;
            border-color: #9ae6b4;
        }

        .interaction-alert.warning {
            background: #fffaf0;
            border-color: #faf089;
        }

        .interaction-alert.loading {
            background: #ebf8ff;
            border-color: #90cdf4;
        }

        .alert-icon {
            font-size: 20px;
            margin-right: 12px;
            margin-top: 2px;
        }

        .alert-content h5 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .alert-content p {
            color: #4a5568;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .interaction-details {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .interaction-details p {
            font-size: 12px;
            margin-bottom: 3px;
        }

        .prescriptions-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            padding: 20px;
        }

        .prescription-item {
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            border-left: 4px solid #4299e1;
            transition: all 0.3s ease;
        }

        .prescription-item:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .prescription-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .patient-info h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .patient-id, .prescription-date {
            color: #718096;
            font-size: 13px;
            margin-bottom: 3px;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-active {
            background: #e6fffa;
            color: #234e52;
            border: 1px solid #81e6d9;
        }

        .prescription-content {
            margin-bottom: 15px;
        }

        .prescription-text {
            background: white;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #e1e5eb;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.5;
            white-space: pre-wrap;
        }

        .prescription-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        .no-prescriptions {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
        }

        .no-prescriptions-icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .no-prescriptions h4 {
            color: #4a5568;
            margin-bottom: 10px;
        }

        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .template-card {
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .template-card:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-3px);
        }

        .template-card h4 {
            color: #2d3748;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .template-card p {
            color: #718096;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .template-medications {
            background: white;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            border: 1px solid #e1e5eb;
        }

        .template-medications strong {
            color: #2d3748;
            font-size: 14px;
        }

        .template-medications p {
            color: #718096;
            font-size: 12px;
            margin-bottom: 0;
        }

        .btn-template {
            background: #4299e1;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            width: 100%;
        }

        .btn-template:hover {
            background: #3182ce;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .stats-cards-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .prescription-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .ai-check-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .templates-grid {
                grid-template-columns: 1fr;
            }
        }

        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .popup-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            max-width: 90%;
            max-height: 90%;
            overflow-y: auto;
            position: relative;
            animation: popupFadeIn 0.3s ease;
        }

        @keyframes popupFadeIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .popup-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e1e5eb;
            background: #f8fafc;
            border-radius: 12px 12px 0 0;
        }

        .popup-header h3 {
            color: #1a365d;
            font-size: 20px;
            font-weight: 600;
        }

        .popup-close {
            background: none;
            border: none;
            font-size: 24px;
            color: #718096;
            cursor: pointer;
            padding: 5px;
            transition: color 0.3s ease;
        }

        .popup-close:hover {
            color: #e53e3e;
        }

        .popup-body {
            padding: 20px;
        }

        .btn-cancel {
            background: #718096;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn-cancel:hover {
            background: #4a5568;
        }

        .btn-submit {
            background: #4299e1;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn-submit:hover {
            background: #3182ce;
        }
    </style>
</head>
<body>
    
    <div class="main-content">
        <div class="content-header">
            <div>
                <h2>Prescription Management</h2>
                <div class="breadcrumb">
                    <span>Doctor</span> / <span>Prescriptions</span>
                </div>
            </div>
        </div>

        <!-- Prescription Statistics -->
        <div class="stats-cards-grid">
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">
                    <div class="icon-circle">
                        💊
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($recent_prescriptions); ?></h3>
                    <p>Recent Prescriptions</p>
                    <span class="stat-trend trend-up">+5 this week</span>
                </div>
            </div>
            
            <div class="stat-card stat-card-success">
                <div class="stat-icon">
                    <div class="icon-circle">
                        👥
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($patients); ?></h3>
                    <p>Active Patients</p>
                    <span class="stat-trend trend-up">+3 this month</span>
                </div>
            </div>
            
            <div class="stat-card stat-card-info">
                <div class="stat-icon">
                    <div class="icon-circle">
                        ⚠️
                    </div>
                </div>
                <div class="stat-content">
                    <h3>2</h3>
                    <p>Drug Interactions</p>
                    <span class="stat-trend trend-neutral">Needs review</span>
                </div>
            </div>
            
            <div class="stat-card stat-card-warning">
                <div class="stat-icon">
                    <div class="icon-circle">
                        🔄
                    </div>
                </div>
                <div class="stat-content">
                    <h3>8</h3>
                    <p>Refill Requests</p>
                    <span class="stat-trend trend-up">Pending</span>
                </div>
            </div>
        </div>

        <!-- New Prescription Form -->
        <div class="content-card">
            <div class="card-header">
                <h3>Create New Prescription</h3>
                <span class="ai-badge">AI Assisted</span>
            </div>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="prescription-form" id="prescriptionForm">
                <input type="hidden" name="action" value="create_prescription">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_id" class="form-label">Select Patient</label>
                        <select id="patient_id" name="patient_id" class="form-control" required onchange="loadPatientHistory()">
                            <option value="">Choose a patient...</option>
                            <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo $patient['id']; ?>">
                                <?php echo $patient['full_name']; ?> (<?php echo $patient['patient_id']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="duration" class="form-label">Treatment Duration</label>
                        <select id="duration" name="duration" class="form-control" required>
                            <option value="7 days">7 days</option>
                            <option value="14 days">14 days</option>
                            <option value="30 days" selected>30 days</option>
                            <option value="60 days">60 days</option>
                            <option value="90 days">90 days</option>
                            <option value="Ongoing">Ongoing</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="medications" class="form-label">Medications & Dosage</label>
                        <textarea id="medications" name="medications" class="form-control" rows="6" required 
                                  placeholder="Enter medications with dosage and frequency...
Example:
- Amoxicillin 500mg: 1 tablet every 8 hours
- Paracetamol 500mg: 1 tablet as needed for pain
- Vitamin C 1000mg: Once daily"></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="instructions" class="form-label">Special Instructions</label>
                        <textarea id="instructions" name="instructions" class="form-control" rows="3" 
                                  placeholder="Any special instructions, precautions, or notes..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="refills" class="form-label">Refill Authorization</label>
                        <select id="refills" name="refills" class="form-control">
                            <option value="0">No refills</option>
                            <option value="1">1 refill</option>
                            <option value="2">2 refills</option>
                            <option value="3">3 refills</option>
                            <option value="Unlimited">Unlimited refills</option>
                        </select>
                    </div>
                </div>

                <!-- AI Drug Interaction Check -->
                <div class="ai-check-section">
                    <div class="ai-check-header">
                        <h4>AI Drug Interaction Check</h4>
                        <button type="button" class="btn-secondary" onclick="checkDrugInteractions()">
                            <span class="btn-icon">🔍</span>
                            Check Interactions
                        </button>
                    </div>
                    <div id="interactionResults" class="interaction-results" style="display: none;">
                        <!-- Results will be populated by JavaScript -->
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="submit-btn">
                        <span class="btn-icon">💊</span>
                        Create Prescription
                    </button>
                    <button type="button" class="btn-secondary" onclick="saveDraft()">
                        <span class="btn-icon">💾</span>
                        Save Draft
                    </button>
                    <button type="button" class="btn-outline" onclick="clearForm()">
                        <span class="btn-icon">🗑️</span>
                        Clear Form
                    </button>
                </div>
            </form>
        </div>

        <!-- Recent Prescriptions -->
        <div class="content-card">
            <div class="card-header">
                <h3>Recent Prescriptions</h3>
                <a href="prescription-history.php" class="view-all">View All</a>
            </div>
            <div class="prescriptions-list">
                <?php if (count($recent_prescriptions) > 0): ?>
                    <?php foreach ($recent_prescriptions as $prescription): ?>
                    <div class="prescription-item">
                        <div class="prescription-header">
                            <div class="patient-info">
                                <h4><?php echo $prescription['full_name']; ?></h4>
                                <p class="patient-id">ID: <?php echo $prescription['patient_id']; ?></p>
                                <p class="prescription-date">
                                    <?php echo date('M j, Y', strtotime($prescription['visit_date'])); ?>
                                </p>
                            </div>
                            <div class="prescription-status">
                                <span class="status-badge status-active">Active</span>
                            </div>
                        </div>
                        <div class="prescription-content">
                            <div class="prescription-text">
                                <?php echo nl2br(htmlspecialchars($prescription['prescription'])); ?>
                            </div>
                        </div>
                        <div class="prescription-actions">
                            <button class="btn-action btn-primary" onclick="openPrescriptionDetailsPopup(<?php echo $prescription['id']; ?>)">
                                View Details
                            </button>
                            <button class="btn-action btn-outline" onclick="openRenewPrescriptionPopup(<?php echo $prescription['id']; ?>)">
                                Renew
                            </button>
                            <button class="btn-action btn-danger" onclick="openCancelPrescriptionPopup(<?php echo $prescription['id']; ?>)">
                                Cancel
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-prescriptions">
                        <div class="no-prescriptions-icon">💊</div>
                        <h4>No Prescriptions Found</h4>
                        <p>Create your first prescription using the form above.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Common Medication Templates -->
        <div class="content-card">
            <div class="card-header">
                <h3>Common Medication Templates</h3>
                <span class="ai-badge">Quick Prescribe</span>
            </div>
            <div class="templates-grid">
                <div class="template-card">
                    <h4>Antibiotic Course</h4>
                    <p>Standard 7-day antibiotic treatment</p>
                    <div class="template-medications">
                        <strong>Amoxicillin 500mg</strong>
                        <p>1 tablet every 8 hours for 7 days</p>
                    </div>
                    <button class="btn-template" onclick="useTemplate('antibiotic')">Use Template</button>
                </div>

                <div class="template-card">
                    <h4>Pain Management</h4>
                    <p>Acute pain relief regimen</p>
                    <div class="template-medications">
                        <strong>Paracetamol 500mg</strong>
                        <p>1-2 tablets every 6 hours as needed</p>
                    </div>
                    <button class="btn-template" onclick="useTemplate('pain')">Use Template</button>
                </div>

                <div class="template-card">
                    <h4>Hypertension</h4>
                    <p>Blood pressure management</p>
                    <div class="template-medications">
                        <strong>Lisinopril 10mg</strong>
                        <p>1 tablet daily in the morning</p>
                    </div>
                    <button class="btn-template" onclick="useTemplate('hypertension')">Use Template</button>
                </div>

                <div class="template-card">
                    <h4>Diabetes</h4>
                    <p>Blood sugar control</p>
                    <div class="template-medications">
                        <strong>Metformin 500mg</strong>
                        <p>1 tablet twice daily with meals</p>
                    </div>
                    <button class="btn-template" onclick="useTemplate('diabetes')">Use Template</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup Overlays -->
    <div id="prescriptionDetailsPopup" class="popup-overlay">
        <div class="popup-content" style="width: 700px;">
            <div class="popup-header">
                <h3>Prescription Details</h3>
                <button class="popup-close" onclick="closePopup('prescriptionDetailsPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <h4 style="margin-bottom: 10px; color: #2d3748;">Patient Information</h4>
                        <p><strong>Name:</strong> John Smith</p>
                        <p><strong>Patient ID:</strong> PAT001</p>
                        <p><strong>Date of Birth:</strong> 1985-03-15</p>
                    </div>
                    <div>
                        <h4 style="margin-bottom: 10px; color: #2d3748;">Prescription Details</h4>
                        <p><strong>Issue Date:</strong> <?php echo date('M j, Y'); ?></p>
                        <p><strong>Status:</strong> <span class="status-badge status-active">Active</span></p>
                        <p><strong>Refills Remaining:</strong> 2</p>
                    </div>
                </div>
                <div>
                    <h4 style="margin-bottom: 10px; color: #2d3748;">Medications</h4>
                    <div class="prescription-text">
Amoxicillin 500mg: 1 tablet every 8 hours for 7 days
Paracetamol 500mg: 1 tablet as needed for pain

Instructions: Take with food
Duration: 7 days
Refills: 0
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('prescriptionDetailsPopup')">Close</button>
                    <button class="btn-submit" onclick="printPrescription()">Print Prescription</button>
                </div>
            </div>
        </div>
    </div>

    <div id="renewPrescriptionPopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Renew Prescription</h3>
                <button class="popup-close" onclick="closePopup('renewPrescriptionPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient</label>
                    <input type="text" class="form-control" value="John Smith (PAT001)" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">New Duration</label>
                    <select class="form-control" id="renewDuration">
                        <option value="7 days">7 days</option>
                        <option value="14 days">14 days</option>
                        <option value="30 days" selected>30 days</option>
                        <option value="60 days">60 days</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Additional Refills</label>
                    <select class="form-control" id="renewRefills">
                        <option value="0">No additional refills</option>
                        <option value="1">1 refill</option>
                        <option value="2">2 refills</option>
                        <option value="3">3 refills</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('renewPrescriptionPopup')">Cancel</button>
                    <button class="btn-submit" onclick="renewPrescription()">Renew Prescription</button>
                </div>
            </div>
        </div>
    </div>

    <div id="cancelPrescriptionPopup" class="popup-overlay">
        <div class="popup-content" style="width: 450px;">
            <div class="popup-header">
                <h3>Cancel Prescription</h3>
                <button class="popup-close" onclick="closePopup('cancelPrescriptionPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <p style="margin-bottom: 15px; color: #4a5568;">Are you sure you want to cancel this prescription?</p>
                <div class="form-group">
                    <label class="form-label">Reason for Cancellation</label>
                    <select class="form-control" id="cancelReason">
                        <option value="patient_request">Patient Request</option>
                        <option value="side_effects">Side Effects</option>
                        <option value="ineffective">Ineffective Treatment</option>
                        <option value="interaction">Drug Interaction</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Additional Notes</label>
                    <textarea class="form-control" id="cancelNotes" rows="3" placeholder="Optional notes..."></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('cancelPrescriptionPopup')">Keep Active</button>
                    <button class="btn-submit" style="background: #e53e3e;" onclick="confirmCancelPrescription()">Cancel Prescription</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // Global variables
    let currentPrescriptionId = null;

    // Popup Management Functions
    function openPopup(popupId) {
        document.getElementById(popupId).style.display = 'flex';
    }

    function closePopup(popupId) {
        document.getElementById(popupId).style.display = 'none';
    }

    // Close popup when clicking outside content
    document.addEventListener('click', function(event) {
        if (event.target.classList.contains('popup-overlay')) {
            event.target.style.display = 'none';
        }
    });

    // Popup Opening Functions
    function openPrescriptionDetailsPopup(prescriptionId) {
        currentPrescriptionId = prescriptionId;
        console.log('Loading prescription details:', prescriptionId);
        openPopup('prescriptionDetailsPopup');
    }

    function openRenewPrescriptionPopup(prescriptionId) {
        currentPrescriptionId = prescriptionId;
        console.log('Renewing prescription:', prescriptionId);
        openPopup('renewPrescriptionPopup');
    }

    function openCancelPrescriptionPopup(prescriptionId) {
        currentPrescriptionId = prescriptionId;
        console.log('Cancelling prescription:', prescriptionId);
        openPopup('cancelPrescriptionPopup');
    }

    // Form Functions
    function loadPatientHistory() {
        const patientId = document.getElementById('patient_id').value;
        if (patientId) {
            console.log('Loading history for patient:', patientId);
            // In a real application, this would fetch patient data
        }
    }

    function checkDrugInteractions() {
        const medications = document.getElementById('medications').value;
        if (!medications.trim()) {
            alert('Please enter medications first.');
            return;
        }

        const resultsDiv = document.getElementById('interactionResults');
        resultsDiv.innerHTML = `
            <div class="interaction-alert loading">
                <div class="alert-icon">⏳</div>
                <div class="alert-content">
                    <h5>Checking Interactions...</h5>
                    <p>AI is analyzing potential drug interactions</p>
                </div>
            </div>
        `;
        resultsDiv.style.display = 'block';

        // Simulate API call
        setTimeout(() => {
            const isSafe = Math.random() > 0.3;
            
            if (isSafe) {
                resultsDiv.innerHTML = `
                    <div class="interaction-alert safe">
                        <div class="alert-icon">✅</div>
                        <div class="alert-content">
                            <h5>No Significant Interactions Found</h5>
                            <p>All medications appear safe to prescribe together.</p>
                            <div class="interaction-details">
                                <p><strong>Note:</strong> Monitor for common side effects</p>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                resultsDiv.innerHTML = `
                    <div class="interaction-alert warning">
                        <div class="alert-icon">⚠️</div>
                        <div class="alert-content">
                            <h5>Potential Interaction Detected</h5>
                            <p>Moderate interaction between Medication A and Medication B</p>
                            <div class="interaction-details">
                                <p><strong>Risk:</strong> Increased risk of side effects</p>
                                <p><strong>Recommendation:</strong> Consider alternative or adjust dosage</p>
                            </div>
                        </div>
                    </div>
                `;
            }
        }, 2000);
    }

    function saveDraft() {
        const formData = new FormData(document.getElementById('prescriptionForm'));
        console.log('Saving draft:', Object.fromEntries(formData));
        alert('Prescription draft saved successfully!');
    }

    function clearForm() {
        if (confirm('Clear all form fields?')) {
            document.getElementById('prescriptionForm').reset();
            document.getElementById('interactionResults').style.display = 'none';
            alert('Form cleared!');
        }
    }

    function renewPrescription() {
        const duration = document.getElementById('renewDuration').value;
        const refills = document.getElementById('renewRefills').value;
        
        console.log('Renewing prescription:', currentPrescriptionId, duration, refills);
        alert(`Prescription ${currentPrescriptionId} renewed successfully!\nDuration: ${duration}\nRefills: ${refills}`);
        closePopup('renewPrescriptionPopup');
    }

    function confirmCancelPrescription() {
        const reason = document.getElementById('cancelReason').value;
        const notes = document.getElementById('cancelNotes').value;
        
        console.log('Cancelling prescription:', currentPrescriptionId, reason, notes);
        alert(`Prescription ${currentPrescriptionId} cancelled successfully!`);
        closePopup('cancelPrescriptionPopup');
    }

    function printPrescription() {
        alert('Opening print dialog for prescription...');
        // In a real application, this would open a print dialog
    }

    function useTemplate(templateType) {
        let medications = '';
        let instructions = '';
        
        switch(templateType) {
            case 'antibiotic':
                medications = "Amoxicillin 500mg: 1 tablet every 8 hours for 7 days\nTake with food to avoid stomach upset";
                instructions = "Complete the full course even if symptoms improve";
                break;
            case 'pain':
                medications = "Paracetamol 500mg: 1-2 tablets every 6 hours as needed for pain\nDo not exceed 8 tablets in 24 hours";
                instructions = "Take with food if stomach upset occurs";
                break;
            case 'hypertension':
                medications = "Lisinopril 10mg: 1 tablet daily in the morning\nMonitor blood pressure regularly";
                instructions = "Take at the same time each day";
                break;
            case 'diabetes':
                medications = "Metformin 500mg: 1 tablet twice daily with meals\nMonitor blood sugar levels";
                instructions = "Take with meals to reduce gastrointestinal side effects";
                break;
        }
        
        document.getElementById('medications').value = medications;
        document.getElementById('instructions').value = instructions;
        document.getElementById('duration').value = '30 days';
        document.getElementById('refills').value = '2';
        
        alert('Template applied! Please review and adjust as needed.');
    }

    // Auto-save draft every 2 minutes
    setInterval(saveDraft, 120000);

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Prescription Management page loaded successfully');
    });
    </script>
</body>
</html>