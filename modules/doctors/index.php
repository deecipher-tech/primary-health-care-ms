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

// Get doctor-specific statistics
$stats = [];
$query = "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = :doctor_id AND DATE(appointment_date) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$stats['today_appointments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE doctor_id = :doctor_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$stats['total_patients'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(*) as total FROM medical_records WHERE doctor_id = :doctor_id AND DATE(created_at) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$stats['today_consultations'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$query = "SELECT COUNT(*) as total FROM lab_tests WHERE ordered_by = :doctor_id AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$stats['pending_results'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get today's appointments
$query = "SELECT a.*, p.full_name, p.patient_id 
          FROM appointments a 
          JOIN patients p ON a.patient_id = p.id 
          WHERE a.doctor_id = :doctor_id 
          AND DATE(a.appointment_date) = CURDATE() 
          AND a.status = 'scheduled'
          ORDER BY a.appointment_date ASC";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$today_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - PHCHMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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

        .doctor-content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px 0;
            border-bottom: 1px solid #e1e5eb;
        }

        .header-left h2 {
            font-size: 28px;
            font-weight: 700;
            color: #1a365d;
            margin-bottom: 5px;
        }

        .welcome-message {
            color: #718096;
            font-size: 16px;
        }

        .doctor-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .control-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: #4299e1;
            color: white;
        }

        .btn-primary:hover {
            background: #3182ce;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-success:hover {
            background: #38a169;
            transform: translateY(-2px);
        }

        .availability-status {
            display: flex;
            align-items: center;
            background: #e6fffa;
            padding: 8px 16px;
            border-radius: 20px;
            border: 1px solid #81e6d9;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .availability-status:hover {
            background: #b2f5ea;
        }

        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }

        .status-available {
            background: #38b2ac;
        }

        .status-busy {
            background: #e53e3e;
        }

        .status-text {
            color: #234e52;
            font-weight: 600;
            font-size: 14px;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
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
            position: relative;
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

        .stat-content {
            flex: 1;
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

        .stat-actions {
            position: absolute;
            top: 15px;
            right: 15px;
        }

        .stat-action-btn {
            background: transparent;
            border: 1px solid #e1e5eb;
            color: #718096;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .stat-action-btn:hover {
            background: #f7fafc;
            color: #4299e1;
            border-color: #4299e1;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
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

        .ai-badge {
            background: #e6fffa;
            color: #234e52;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .appointments-timeline {
            padding: 20px;
        }

        .appointment-slot {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 8px;
            background: #f7fafc;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            border-left: 4px solid #4299e1;
        }

        .appointment-slot:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .slot-time {
            min-width: 100px;
            text-align: center;
            padding-right: 15px;
            border-right: 1px solid #e1e5eb;
        }

        .slot-time strong {
            color: #2d3748;
            font-size: 16px;
        }

        .slot-info {
            flex: 1;
            padding: 0 15px;
        }

        .slot-info h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .patient-id, .appointment-reason {
            color: #718096;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .slot-actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 12px;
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
        }

        .no-appointments {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
        }

        .no-appointments-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .no-appointments h4 {
            color: #4a5568;
            margin-bottom: 10px;
        }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .quick-actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 10px;
            background: #f7fafc;
            border: 1px solid #e1e5eb;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quick-action-btn:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-3px);
        }

        .action-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }

        .action-text {
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
            text-align: center;
        }

        .patients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .patient-card {
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .patient-card:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-3px);
        }

        .patient-avatar {
            margin-right: 15px;
        }

        .avatar-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e1e5eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .patient-details {
            flex: 1;
        }

        .patient-details h4 {
            color: #2d3748;
            margin-bottom: 5px;
        }

        .patient-id, .last-visit {
            color: #718096;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .patient-conditions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .condition-tag {
            background: #bee3f8;
            color: #1a365d;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .patient-actions {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .clinical-support {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .support-feature {
            display: flex;
            align-items: flex-start;
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .support-feature:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-3px);
        }

        .feature-icon {
            font-size: 24px;
            margin-right: 15px;
        }

        .feature-content {
            flex: 1;
        }

        .feature-content h4 {
            color: #2d3748;
            margin-bottom: 5px;
        }

        .feature-content p {
            color: #718096;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .btn-feature {
            background: #4299e1;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn-feature:hover {
            background: #3182ce;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 5px;
            color: #4a5568;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #e1e5eb;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e1e5eb;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e1e5eb;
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

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .doctor-content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .doctor-controls {
                width: 100%;
                justify-content: space-between;
            }
            
            .stats-cards-grid {
                grid-template-columns: 1fr;
            }
            
            .appointment-slot {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .slot-time {
                border-right: none;
                border-bottom: 1px solid #e1e5eb;
                padding-right: 0;
                padding-bottom: 10px;
                margin-bottom: 10px;
                width: 100%;
                text-align: left;
            }
            
            .slot-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    
    <div class="main-content">
        <div class="content-header doctor-content-header">
            <div class="header-left">
                <h2>Clinical Dashboard</h2>
                <p class="welcome-message">Welcome back, Doctor. Here's your schedule for today.</p>
            </div>
            <div class="header-right">
                <div class="doctor-controls">
                    <button class="control-btn btn-primary" onclick="openNewConsultationPopup()">
                        <span class="btn-icon">➕</span>
                        New Consultation
                    </button>
                    <button class="control-btn btn-success" onclick="openTodaySchedulePopup()">
                        <span class="btn-icon">📅</span>
                        Today's Schedule
                    </button>
                    <div class="availability-status" onclick="toggleAvailability()">
                        <span class="status-indicator status-available"></span>
                        <span class="status-text">Available</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Doctor Statistics -->
        <div class="stats-cards-grid">
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">
                    <div class="icon-circle">
                        📅
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['today_appointments']; ?></h3>
                    <p>Today's Appointments</p>
                    <span class="stat-trend trend-up">+3 from yesterday</span>
                </div>
                <div class="stat-actions">
                    <button class="stat-action-btn" onclick="openAppointmentsPopup()">View</button>
                </div>
            </div>
            
            <div class="stat-card stat-card-success">
                <div class="stat-icon">
                    <div class="icon-circle">
                        👥
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_patients']; ?></h3>
                    <p>Total Patients</p>
                    <span class="stat-trend trend-up">+5 this month</span>
                </div>
                <div class="stat-actions">
                    <button class="stat-action-btn" onclick="openPatientsPopup()">Manage</button>
                </div>
            </div>
            
            <div class="stat-card stat-card-info">
                <div class="stat-icon">
                    <div class="icon-circle">
                        💬
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['today_consultations']; ?></h3>
                    <p>Today's Consultations</p>
                    <span class="stat-trend trend-neutral">In progress</span>
                </div>
                <div class="stat-actions">
                    <button class="stat-action-btn" onclick="openConsultationPopup()">Start</button>
                </div>
            </div>
            
            <div class="stat-card stat-card-warning">
                <div class="stat-icon">
                    <div class="icon-circle">
                        ⏳
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['pending_results']; ?></h3>
                    <p>Pending Results</p>
                    <span class="stat-trend trend-down">-2 from yesterday</span>
                </div>
                <div class="stat-actions">
                    <button class="stat-action-btn" onclick="openLabResultsPopup()">Review</button>
                </div>
            </div>
        </div>

        <!-- Today's Schedule -->
        <div class="content-grid">
            <div class="content-card">
                <div class="card-header">
                    <h3>Today's Appointments</h3>
                    <a href="appointments.php" class="view-all">View All</a>
                </div>
                <div class="appointments-timeline">
                    <?php if (count($today_appointments) > 0): ?>
                        <?php foreach ($today_appointments as $appointment): ?>
                        <div class="appointment-slot">
                            <div class="slot-time">
                                <strong><?php echo date('h:i A', strtotime($appointment['appointment_date'])); ?></strong>
                            </div>
                            <div class="slot-info">
                                <h4><?php echo $appointment['full_name']; ?></h4>
                                <p class="patient-id">ID: <?php echo $appointment['patient_id']; ?></p>
                                <p class="appointment-reason"><?php echo $appointment['reason']; ?></p>
                            </div>
                            <div class="slot-actions">
                                <button class="btn-action btn-primary" onclick="openConsultationPopup(<?php echo $appointment['id']; ?>)">
                                    Start
                                </button>
                                <button class="btn-action btn-outline" onclick="openPatientChartPopup(<?php echo $appointment['patient_id']; ?>)">
                                    Chart
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-appointments">
                            <div class="no-appointments-icon">📅</div>
                            <h4>No Appointments Scheduled</h4>
                            <p>You have no appointments scheduled for today.</p>
                            <button class="btn-primary" onclick="openScheduleAppointmentPopup()">Schedule Appointment</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                    <span class="ai-badge">AI Powered</span>
                </div>
                <div class="quick-actions-grid">
                    <button class="quick-action-btn" onclick="openNewConsultationPopup()">
                        <span class="action-icon">💬</span>
                        <span class="action-text">New Consultation</span>
                    </button>
                    <button class="quick-action-btn" onclick="openPrescriptionPopup()">
                        <span class="action-icon">💊</span>
                        <span class="action-text">Write Prescription</span>
                    </button>
                    <button class="quick-action-btn" onclick="openLabTestPopup()">
                        <span class="action-icon">🔬</span>
                        <span class="action-text">Order Lab Test</span>
                    </button>
                    <button class="quick-action-btn" onclick="openClinicalGuidelinesPopup()">
                        <span class="action-icon">📚</span>
                        <span class="action-text">Clinical Guidelines</span>
                    </button>
                    <button class="quick-action-btn" onclick="openDrugInteractionsPopup()">
                        <span class="action-icon">⚠️</span>
                        <span class="action-text">Drug Checker</span>
                    </button>
                    <button class="quick-action-btn" onclick="openEMRAccessPopup()">
                        <span class="action-icon">📋</span>
                        <span class="action-text">EMR Access</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Patients -->
        <div class="content-card">
            <div class="card-header">
                <h3>Recent Patients</h3>
                <a href="patients.php" class="view-all">View All</a>
            </div>
            <div class="patients-grid">
                <div class="patient-card">
                    <div class="patient-avatar">
                        <span class="avatar-icon">👤</span>
                    </div>
                    <div class="patient-details">
                        <h4>John Smith</h4>
                        <p class="patient-id">ID: PAT001</p>
                        <p class="last-visit">Last visit: Today</p>
                        <div class="patient-conditions">
                            <span class="condition-tag">Hypertension</span>
                            <span class="condition-tag">Diabetes</span>
                        </div>
                    </div>
                    <div class="patient-actions">
                        <button class="btn-action btn-primary" onclick="openPatientDetailsPopup(1)">View</button>
                        <button class="btn-action btn-outline" onclick="openMessagePatientPopup(1)">Message</button>
                    </div>
                </div>

                <div class="patient-card">
                    <div class="patient-avatar">
                        <span class="avatar-icon">👤</span>
                    </div>
                    <div class="patient-details">
                        <h4>Maria Garcia</h4>
                        <p class="patient-id">ID: PAT002</p>
                        <p class="last-visit">Last visit: 2 days ago</p>
                        <div class="patient-conditions">
                            <span class="condition-tag">Asthma</span>
                        </div>
                    </div>
                    <div class="patient-actions">
                        <button class="btn-action btn-primary" onclick="openPatientDetailsPopup(2)">View</button>
                        <button class="btn-action btn-outline" onclick="openMessagePatientPopup(2)">Message</button>
                    </div>
                </div>

                <div class="patient-card">
                    <div class="patient-avatar">
                        <span class="avatar-icon">👤</span>
                    </div>
                    <div class="patient-details">
                        <h4>Robert Johnson</h4>
                        <p class="patient-id">ID: PAT003</p>
                        <p class="last-visit">Last visit: 1 week ago</p>
                        <div class="patient-conditions">
                            <span class="condition-tag">Arthritis</span>
                            <span class="condition-tag">Obesity</span>
                        </div>
                    </div>
                    <div class="patient-actions">
                        <button class="btn-action btn-primary" onclick="openPatientDetailsPopup(3)">View</button>
                        <button class="btn-action btn-outline" onclick="openMessagePatientPopup(3)">Message</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Clinical Support -->
        <div class="content-card">
            <div class="card-header">
                <h3>AI Clinical Support</h3>
                <span class="ai-badge">Real-time Assistance</span>
            </div>
            <div class="clinical-support">
                <div class="support-feature">
                    <div class="feature-icon">🔍</div>
                    <div class="feature-content">
                        <h4>Symptom Analysis</h4>
                        <p>AI-powered differential diagnosis based on patient symptoms</p>
                        <button class="btn-feature" onclick="openSymptomAnalyzerPopup()">Analyze Symptoms</button>
                    </div>
                </div>

                <div class="support-feature">
                    <div class="feature-icon">💊</div>
                    <div class="feature-content">
                        <h4>Medication Advisor</h4>
                        <p>Get AI recommendations for medication and dosage</p>
                        <button class="btn-feature" onclick="openMedicationAdvisorPopup()">Get Advice</button>
                    </div>
                </div>

                <div class="support-feature">
                    <div class="feature-icon">📊</div>
                    <div class="feature-content">
                        <h4>Treatment Optimizer</h4>
                        <p>Optimize treatment plans based on patient history</p>
                        <button class="btn-feature" onclick="openTreatmentOptimizerPopup()">Optimize</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- All Popup Overlays -->
    <div id="newConsultationPopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>New Consultation</h3>
                <button class="popup-close" onclick="closePopup('newConsultationPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient</label>
                    <select class="form-control" id="consultationPatient">
                        <option value="">Select Patient</option>
                        <option value="1">John Smith (PAT001)</option>
                        <option value="2">Maria Garcia (PAT002)</option>
                        <option value="3">Robert Johnson (PAT003)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Chief Complaint</label>
                    <textarea class="form-control form-textarea" id="chiefComplaint" placeholder="Describe the patient's main concern..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Symptoms</label>
                    <textarea class="form-control form-textarea" id="symptoms" placeholder="List all symptoms and their duration..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Vital Signs</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <input type="text" class="form-control" id="bloodPressure" placeholder="BP (e.g., 120/80)">
                        <input type="text" class="form-control" id="pulse" placeholder="Pulse (e.g., 72)">
                        <input type="text" class="form-control" id="temperature" placeholder="Temp (e.g., 98.6°F)">
                        <input type="text" class="form-control" id="respiratoryRate" placeholder="Resp Rate (e.g., 16)">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('newConsultationPopup')">Cancel</button>
                    <button class="btn-submit" onclick="startNewConsultation()">Start Consultation</button>
                </div>
            </div>
        </div>
    </div>

    <div id="todaySchedulePopup" class="popup-overlay">
        <div class="popup-content" style="width: 700px;">
            <div class="popup-header">
                <h3>Today's Schedule</h3>
                <button class="popup-close" onclick="closePopup('todaySchedulePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php if (count($today_appointments) > 0): ?>
                        <?php foreach ($today_appointments as $appointment): ?>
                        <div class="appointment-slot">
                            <div class="slot-time">
                                <strong><?php echo date('h:i A', strtotime($appointment['appointment_date'])); ?></strong>
                            </div>
                            <div class="slot-info">
                                <h4><?php echo $appointment['full_name']; ?></h4>
                                <p class="patient-id">ID: <?php echo $appointment['patient_id']; ?></p>
                                <p class="appointment-reason"><?php echo $appointment['reason']; ?></p>
                            </div>
                            <div class="slot-actions">
                                <button class="btn-action btn-primary" onclick="openConsultationPopup(<?php echo $appointment['id']; ?>)">
                                    Start
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-appointments">
                            <div class="no-appointments-icon">📅</div>
                            <h4>No Appointments Scheduled</h4>
                            <p>You have no appointments scheduled for today.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="appointmentsPopup" class="popup-overlay">
        <div class="popup-content" style="width: 800px;">
            <div class="popup-header">
                <h3>All Appointments</h3>
                <button class="popup-close" onclick="closePopup('appointmentsPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                    <button class="btn-action btn-primary" onclick="filterAppointments('today')">Today</button>
                    <button class="btn-action btn-outline" onclick="filterAppointments('week')">This Week</button>
                    <button class="btn-action btn-outline" onclick="filterAppointments('month')">This Month</button>
                </div>
                <div style="max-height: 400px; overflow-y: auto;" id="appointmentsList">
                    <!-- Sample appointment data -->
                    <div class="appointment-slot">
                        <div class="slot-time">
                            <strong>09:00 AM</strong>
                        </div>
                        <div class="slot-info">
                            <h4>John Smith</h4>
                            <p class="patient-id">ID: PAT001</p>
                            <p class="appointment-reason">Follow-up: Hypertension Management</p>
                        </div>
                        <div class="slot-actions">
                            <button class="btn-action btn-primary" onclick="openConsultationPopup(1)">Start</button>
                        </div>
                    </div>
                    <div class="appointment-slot">
                        <div class="slot-time">
                            <strong>10:30 AM</strong>
                        </div>
                        <div class="slot-info">
                            <h4>Maria Garcia</h4>
                            <p class="patient-id">ID: PAT002</p>
                            <p class="appointment-reason">Asthma Check-up</p>
                        </div>
                        <div class="slot-actions">
                            <button class="btn-action btn-primary" onclick="openConsultationPopup(2)">Start</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="patientsPopup" class="popup-overlay">
        <div class="popup-content" style="width: 800px;">
            <div class="popup-header">
                <h3>Patient Management</h3>
                <button class="popup-close" onclick="closePopup('patientsPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <input type="text" class="form-control" id="patientSearch" placeholder="Search patients..." style="width: 300px;" onkeyup="searchPatients()">
                    <button class="btn-action btn-primary" onclick="openNewPatientPopup()">Add New Patient</button>
                </div>
                <div style="max-height: 400px; overflow-y: auto;" id="patientsList">
                    <div class="patients-grid">
                        <div class="patient-card">
                            <div class="patient-avatar">
                                <span class="avatar-icon">👤</span>
                            </div>
                            <div class="patient-details">
                                <h4>John Smith</h4>
                                <p class="patient-id">ID: PAT001</p>
                                <p class="last-visit">Last visit: Today</p>
                                <div class="patient-conditions">
                                    <span class="condition-tag">Hypertension</span>
                                    <span class="condition-tag">Diabetes</span>
                                </div>
                            </div>
                            <div class="patient-actions">
                                <button class="btn-action btn-primary" onclick="openPatientDetailsPopup(1)">View</button>
                                <button class="btn-action btn-outline" onclick="openPatientChartPopup(1)">Chart</button>
                            </div>
                        </div>
                        <div class="patient-card">
                            <div class="patient-avatar">
                                <span class="avatar-icon">👤</span>
                            </div>
                            <div class="patient-details">
                                <h4>Maria Garcia</h4>
                                <p class="patient-id">ID: PAT002</p>
                                <p class="last-visit">Last visit: 2 days ago</p>
                                <div class="patient-conditions">
                                    <span class="condition-tag">Asthma</span>
                                </div>
                            </div>
                            <div class="patient-actions">
                                <button class="btn-action btn-primary" onclick="openPatientDetailsPopup(2)">View</button>
                                <button class="btn-action btn-outline" onclick="openPatientChartPopup(2)">Chart</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="consultationPopup" class="popup-overlay">
        <div class="popup-content" style="width: 900px;">
            <div class="popup-header">
                <h3>Patient Consultation</h3>
                <button class="popup-close" onclick="closePopup('consultationPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <h4 style="margin-bottom: 15px; color: #2d3748;">Patient Information</h4>
                        <div class="form-group">
                            <label class="form-label">Patient Name</label>
                            <input type="text" class="form-control" value="John Smith" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Patient ID</label>
                            <input type="text" class="form-control" value="PAT001" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Chief Complaint</label>
                            <textarea class="form-control form-textarea" id="consultationComplaint">Headache and fever for 2 days</textarea>
                        </div>
                    </div>
                    <div>
                        <h4 style="margin-bottom: 15px; color: #2d3748;">Clinical Notes</h4>
                        <div class="form-group">
                            <label class="form-label">Symptoms</label>
                            <textarea class="form-control form-textarea" id="consultationSymptoms">Headache, fever (38.5°C), mild cough</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Examination Findings</label>
                            <textarea class="form-control form-textarea" id="examinationFindings" placeholder="Physical examination findings..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('consultationPopup')">Cancel</button>
                    <button class="btn-submit" onclick="saveConsultation()">Save & Complete</button>
                </div>
            </div>
        </div>
    </div>

    <div id="labResultsPopup" class="popup-overlay">
        <div class="popup-content" style="width: 800px;">
            <div class="popup-header">
                <h3>Pending Lab Results</h3>
                <button class="popup-close" onclick="closePopup('labResultsPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="max-height: 400px; overflow-y: auto;">
                    <div class="appointment-slot">
                        <div class="slot-info">
                            <h4>Complete Blood Count (CBC)</h4>
                            <p class="patient-id">Patient: John Smith (PAT001)</p>
                            <p class="appointment-reason">Ordered: Today, 09:00 AM | Status: Processing</p>
                        </div>
                        <div class="slot-actions">
                            <button class="btn-action btn-outline" onclick="viewLabDetails(1)">View Details</button>
                        </div>
                    </div>
                    <div class="appointment-slot">
                        <div class="slot-info">
                            <h4>Lipid Panel</h4>
                            <p class="patient-id">Patient: Maria Garcia (PAT002)</p>
                            <p class="appointment-reason">Ordered: Yesterday, 02:30 PM | Status: Ready for Review</p>
                        </div>
                        <div class="slot-actions">
                            <button class="btn-action btn-primary" onclick="reviewLabResults(2)">Review</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional popups would continue here... -->

    <script>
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
    function openNewConsultationPopup() {
        openPopup('newConsultationPopup');
    }

    function openTodaySchedulePopup() {
        openPopup('todaySchedulePopup');
    }

    function openAppointmentsPopup() {
        openPopup('appointmentsPopup');
    }

    function openPatientsPopup() {
        openPopup('patientsPopup');
    }

    function openConsultationPopup(appointmentId = null) {
        if (appointmentId) {
            // Load appointment data here if needed
            console.log('Loading appointment:', appointmentId);
        }
        openPopup('consultationPopup');
    }

    function openLabResultsPopup() {
        openPopup('labResultsPopup');
    }

    function openPatientChartPopup(patientId) {
        if (patientId) {
            // Load patient chart data here if needed
            console.log('Loading patient chart:', patientId);
        }
        alert('Opening patient chart for ID: ' + patientId);
    }

    function openScheduleAppointmentPopup() {
        alert('Opening schedule appointment form...');
    }

    function openPrescriptionPopup() {
        alert('Opening prescription writer...');
    }

    function openLabTestPopup() {
        alert('Opening lab test order form...');
    }

    function openClinicalGuidelinesPopup() {
        alert('Opening clinical guidelines...');
    }

    function openDrugInteractionsPopup() {
        alert('Opening drug interaction checker...');
    }

    function openEMRAccessPopup() {
        alert('Opening EMR access...');
    }

    function openPatientDetailsPopup(patientId) {
        if (patientId) {
            // Load patient details here if needed
            console.log('Loading patient details:', patientId);
        }
        alert('Opening patient details for ID: ' + patientId);
    }

    function openMessagePatientPopup(patientId) {
        if (patientId) {
            // Set patient for messaging here if needed
            console.log('Messaging patient:', patientId);
        }
        alert('Opening message composer for patient ID: ' + patientId);
    }

    function openSymptomAnalyzerPopup() {
        alert('Opening symptom analyzer...');
    }

    function openMedicationAdvisorPopup() {
        alert('Opening medication advisor...');
    }

    function openTreatmentOptimizerPopup() {
        alert('Opening treatment optimizer...');
    }

    // Additional Functions
    function startNewConsultation() {
        const patient = document.getElementById('consultationPatient').value;
        const complaint = document.getElementById('chiefComplaint').value;
        
        if (!patient || !complaint) {
            alert('Please select a patient and enter chief complaint');
            return;
        }
        
        alert('New consultation started successfully!');
        closePopup('newConsultationPopup');
    }

    function saveConsultation() {
        alert('Consultation saved successfully!');
        closePopup('consultationPopup');
    }

    function filterAppointments(filter) {
        alert('Filtering appointments for: ' + filter);
        // In real implementation, this would filter the appointments list
    }

    function searchPatients() {
        const searchTerm = document.getElementById('patientSearch').value;
        console.log('Searching patients:', searchTerm);
        // In real implementation, this would filter the patients list
    }

    function openNewPatientPopup() {
        alert('Opening new patient registration form...');
    }

    function viewLabDetails(labId) {
        alert('Viewing lab details for ID: ' + labId);
    }

    function reviewLabResults(labId) {
        alert('Reviewing lab results for ID: ' + labId);
    }

    // Set doctor availability
    function toggleAvailability() {
        const status = document.querySelector('.availability-status');
        const indicator = status.querySelector('.status-indicator');
        const text = status.querySelector('.status-text');
        
        if (indicator.classList.contains('status-available')) {
            indicator.className = 'status-indicator status-busy';
            text.textContent = 'Busy';
        } else {
            indicator.className = 'status-indicator status-available';
            text.textContent = 'Available';
        }
    }

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Doctor Dashboard loaded successfully');
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>