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

// Get upcoming teleconsultations
$query = "SELECT a.*, p.full_name, p.patient_id, p.phone, p.email 
          FROM appointments a 
          JOIN patients p ON a.patient_id = p.id 
          WHERE a.doctor_id = :doctor_id 
          AND a.appointment_date >= NOW() 
          AND a.status = 'scheduled'
          ORDER BY a.appointment_date ASC";
$stmt = $db->prepare($query);
$stmt->bindParam(':doctor_id', $doctor_id);
$stmt->execute();
$upcoming_consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teleconsultation - PHCHMS</title>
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

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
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

        .ai-badge {
            background: #e6fffa;
            color: #234e52;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .call-controls {
            display: flex;
            gap: 10px;
        }

        .btn-control {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
        }

        .btn-success {
            background: #48bb78;
            color: white;
        }

        .btn-success:hover {
            background: #38a169;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
            transform: translateY(-2px);
        }

        .video-container {
            padding: 20px;
        }

        .video-preview {
            background: #1a202c;
            border-radius: 8px;
            overflow: hidden;
            position: relative;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .video-placeholder {
            text-align: center;
            color: white;
        }

        .placeholder-icon {
            font-size: 64px;
            margin-bottom: 15px;
            opacity: 0.7;
        }

        .placeholder-content h4 {
            color: white;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .placeholder-content p {
            color: #a0aec0;
            font-size: 14px;
        }

        .call-active {
            text-align: center;
            color: white;
        }

        .call-timer {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #48bb78;
        }

        .call-status {
            color: #a0aec0;
            font-size: 16px;
        }

        .video-controls {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            background: rgba(0, 0, 0, 0.7);
            padding: 15px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
        }

        .video-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
        }

        .video-btn:hover, .video-btn.active {
            background: #4299e1;
            transform: scale(1.05);
        }

        .patient-info-sidebar {
            padding: 20px;
        }

        .patient-card {
            display: flex;
            align-items: center;
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid #4299e1;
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

        .patient-details h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .patient-details p {
            color: #718096;
            font-size: 13px;
            margin-bottom: 3px;
        }

        .medical-summary {
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .medical-summary h5 {
            color: #2d3748;
            margin-bottom: 15px;
            font-size: 16px;
            border-bottom: 1px solid #e1e5eb;
            padding-bottom: 8px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #edf2f7;
        }

        .summary-label {
            color: #4a5568;
            font-weight: 600;
            font-size: 13px;
        }

        .summary-value {
            color: #718096;
            font-size: 13px;
            text-align: right;
            max-width: 60%;
        }

        .consultation-notes {
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
        }

        .consultation-notes h5 {
            color: #2d3748;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .consultation-notes textarea {
            width: 100%;
            min-height: 120px;
            padding: 12px;
            border: 1px solid #e1e5eb;
            border-radius: 6px;
            font-size: 14px;
            resize: vertical;
            margin-bottom: 10px;
            transition: border-color 0.3s ease;
        }

        .consultation-notes textarea:focus {
            outline: none;
            border-color: #4299e1;
        }

        .btn-primary {
            background: #4299e1;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-primary:hover {
            background: #3182ce;
            transform: translateY(-2px);
        }

        .consultations-list {
            padding: 20px;
        }

        .consultation-item {
            display: flex;
            align-items: center;
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            border-left: 4px solid #4299e1;
        }

        .consultation-item:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .consultation-time {
            min-width: 100px;
            text-align: center;
            padding-right: 15px;
            border-right: 1px solid #e1e5eb;
        }

        .consultation-time strong {
            color: #2d3748;
            font-size: 16px;
            display: block;
        }

        .consultation-time span {
            color: #718096;
            font-size: 12px;
        }

        .consultation-details {
            flex: 1;
            padding: 0 15px;
        }

        .consultation-details h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .consultation-details p {
            color: #718096;
            font-size: 13px;
            margin-bottom: 3px;
        }

        .consultation-reason {
            color: #4a5568;
            font-style: italic;
        }

        .consultation-actions {
            display: flex;
            gap: 8px;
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

        .no-consultations {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
        }

        .ai-tools-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .tool-card {
            display: flex;
            align-items: flex-start;
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .tool-card:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-3px);
        }

        .tool-icon {
            font-size: 24px;
            margin-right: 15px;
            margin-top: 5px;
        }

        .tool-content {
            flex: 1;
        }

        .tool-content h4 {
            color: #2d3748;
            margin-bottom: 8px;
            font-size: 16px;
        }

        .tool-content p {
            color: #718096;
            font-size: 13px;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .btn-tool {
            background: #4299e1;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn-tool:hover {
            background: #3182ce;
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
            
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .stats-cards-grid {
                grid-template-columns: 1fr;
            }
            
            .consultation-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .consultation-time {
                border-right: none;
                border-bottom: 1px solid #e1e5eb;
                padding-right: 0;
                padding-bottom: 10px;
                margin-bottom: 10px;
                width: 100%;
                text-align: left;
            }
            
            .consultation-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 10px;
            }
            
            .video-controls {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .ai-tools-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    
    <div class="main-content">
        <div class="content-header">
            <div>
                <h2>Teleconsultation Portal</h2>
                <div class="breadcrumb">
                    <span>Doctor</span> / <span>Teleconsultation</span>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="stats-cards-grid">
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">
                    <div class="icon-circle">
                        📅
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($upcoming_consultations); ?></h3>
                    <p>Upcoming Consultations</p>
                    <span class="stat-trend trend-up">+3 today</span>
                </div>
            </div>
            
            <div class="stat-card stat-card-success">
                <div class="stat-icon">
                    <div class="icon-circle">
                        ✅
                    </div>
                </div>
                <div class="stat-content">
                    <h3>12</h3>
                    <p>Completed This Week</p>
                    <span class="stat-trend trend-up">+15% from last week</span>
                </div>
            </div>
            
            <div class="stat-card stat-card-info">
                <div class="stat-icon">
                    <div class="icon-circle">
                        ⭐
                    </div>
                </div>
                <div class="stat-content">
                    <h3>4.8/5</h3>
                    <p>Patient Satisfaction</p>
                    <span class="stat-trend trend-up">Excellent</span>
                </div>
            </div>
            
            <div class="stat-card stat-card-warning">
                <div class="stat-icon">
                    <div class="icon-circle">
                        ⏱️
                    </div>
                </div>
                <div class="stat-content">
                    <h3>18min</h3>
                    <p>Average Duration</p>
                    <span class="stat-trend trend-down">-2min from last month</span>
                </div>
            </div>
        </div>

        <!-- Video Consultation Interface -->
        <div class="content-grid">
            <!-- Video Call Interface -->
            <div class="content-card">
                <div class="card-header">
                    <h3>Video Consultation</h3>
                    <div class="call-controls">
                        <button class="btn-control btn-success" id="startCall">
                            <span class="control-icon">📞</span>
                            Start Call
                        </button>
                        <button class="btn-control btn-danger" id="endCall" disabled>
                            <span class="control-icon">📵</span>
                            End Call
                        </button>
                    </div>
                </div>
                <div class="video-container">
                    <div class="video-preview">
                        <div class="video-placeholder">
                            <div class="placeholder-content">
                                <span class="placeholder-icon">📹</span>
                                <h4>Video Consultation Ready</h4>
                                <p>Start a call to begin teleconsultation</p>
                            </div>
                        </div>
                        <div class="video-controls">
                            <button class="video-btn" id="toggleVideo">
                                <span class="btn-icon">📹</span>
                                Video
                            </button>
                            <button class="video-btn" id="toggleAudio">
                                <span class="btn-icon">🎤</span>
                                Audio
                            </button>
                            <button class="video-btn" id="screenShare">
                                <span class="btn-icon">🖥️</span>
                                Share
                            </button>
                            <button class="video-btn" id="recordCall">
                                <span class="btn-icon">⏺️</span>
                                Record
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Patient Information -->
            <div class="content-card">
                <div class="card-header">
                    <h3>Patient Information</h3>
                </div>
                <div class="patient-info-sidebar">
                    <div class="patient-card">
                        <div class="patient-avatar">
                            <span class="avatar-icon">👤</span>
                        </div>
                        <div class="patient-details">
                            <h4 id="patientName">Select a patient to begin</h4>
                            <p id="patientId">Patient ID: --</p>
                            <p id="patientContact">Contact: --</p>
                        </div>
                    </div>
                    
                    <div class="medical-summary">
                        <h5>Medical Summary</h5>
                        <div class="summary-item">
                            <span class="summary-label">Last Visit:</span>
                            <span class="summary-value">--</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Current Medications:</span>
                            <span class="summary-value">--</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Allergies:</span>
                            <span class="summary-value">--</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Chronic Conditions:</span>
                            <span class="summary-value">--</span>
                        </div>
                    </div>

                    <div class="consultation-notes">
                        <h5>Consultation Notes</h5>
                        <textarea id="consultationNotes" placeholder="Add notes during consultation..."></textarea>
                        <button class="btn-primary" onclick="saveNotes()">Save Notes</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upcoming Consultations -->
        <div class="content-card">
            <div class="card-header">
                <h3>Upcoming Teleconsultations</h3>
                <button class="btn-primary" onclick="openScheduleConsultationPopup()">+ Schedule New</button>
            </div>
            <div class="consultations-list">
                <?php if (count($upcoming_consultations) > 0): ?>
                    <?php foreach ($upcoming_consultations as $consultation): ?>
                    <div class="consultation-item" data-patient-id="<?php echo $consultation['patient_id']; ?>" 
                         data-patient-name="<?php echo $consultation['full_name']; ?>"
                         data-patient-contact="<?php echo $consultation['phone']; ?>">
                        <div class="consultation-time">
                            <strong><?php echo date('g:i A', strtotime($consultation['appointment_date'])); ?></strong>
                            <span><?php echo date('M j, Y', strtotime($consultation['appointment_date'])); ?></span>
                        </div>
                        <div class="consultation-details">
                            <h4><?php echo $consultation['full_name']; ?></h4>
                            <p>Patient ID: <?php echo $consultation['patient_id']; ?></p>
                            <p class="consultation-reason"><?php echo $consultation['reason']; ?></p>
                        </div>
                        <div class="consultation-actions">
                            <button class="btn-action btn-primary" onclick="startConsultation('<?php echo $consultation['patient_id']; ?>', '<?php echo $consultation['full_name']; ?>')">
                                Start Now
                            </button>
                            <button class="btn-action btn-outline" onclick="openReschedulePopup(<?php echo $consultation['id']; ?>)">
                                Reschedule
                            </button>
                            <button class="btn-action btn-danger" onclick="openCancelPopup(<?php echo $consultation['id']; ?>)">
                                Cancel
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-consultations">
                        <p>No upcoming teleconsultations scheduled.</p>
                        <button class="btn-primary" onclick="openScheduleConsultationPopup()">Schedule Your First Consultation</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- AI Assistance Tools -->
        <div class="content-card">
            <div class="card-header">
                <h3>AI Assistance Tools</h3>
                <span class="ai-badge">Real-time Support</span>
            </div>
            <div class="ai-tools-grid">
                <div class="tool-card">
                    <div class="tool-icon">🔍</div>
                    <div class="tool-content">
                        <h4>Symptom Analysis</h4>
                        <p>AI-powered symptom assessment and differential diagnosis</p>
                        <button class="btn-tool" onclick="openSymptomAnalyzerPopup()">Open Tool</button>
                    </div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon">💊</div>
                    <div class="tool-content">
                        <h4>Drug Interactions</h4>
                        <p>Check medication interactions and contraindications</p>
                        <button class="btn-tool" onclick="openDrugCheckerPopup()">Check Now</button>
                    </div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon">📋</div>
                    <div class="tool-content">
                        <h4>Clinical Guidelines</h4>
                        <p>Access evidence-based treatment protocols</p>
                        <button class="btn-tool" onclick="openGuidelinesPopup()">View Guidelines</button>
                    </div>
                </div>

                <div class="tool-card">
                    <div class="tool-icon">🔄</div>
                    <div class="tool-content">
                        <h4>Prescription Writer</h4>
                        <p>AI-assisted prescription generation and management</p>
                        <button class="btn-tool" onclick="openPrescriptionWriterPopup()">Write Prescription</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup Overlays -->
    <div id="scheduleConsultationPopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Schedule New Consultation</h3>
                <button class="popup-close" onclick="closePopup('scheduleConsultationPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient</label>
                    <select class="form-control" id="schedulePatient">
                        <option value="">Select Patient</option>
                        <option value="1">John Smith (PAT001)</option>
                        <option value="2">Maria Garcia (PAT002)</option>
                        <option value="3">Robert Johnson (PAT003)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" id="scheduleDate">
                </div>
                <div class="form-group">
                    <label class="form-label">Time</label>
                    <input type="time" class="form-control" id="scheduleTime">
                </div>
                <div class="form-group">
                    <label class="form-label">Reason</label>
                    <textarea class="form-control" id="scheduleReason" placeholder="Reason for consultation..."></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('scheduleConsultationPopup')">Cancel</button>
                    <button class="btn-submit" onclick="scheduleConsultation()">Schedule Consultation</button>
                </div>
            </div>
        </div>
    </div>

    <div id="reschedulePopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Reschedule Consultation</h3>
                <button class="popup-close" onclick="closePopup('reschedulePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">New Date</label>
                    <input type="date" class="form-control" id="rescheduleDate">
                </div>
                <div class="form-group">
                    <label class="form-label">New Time</label>
                    <input type="time" class="form-control" id="rescheduleTime">
                </div>
                <div class="form-group">
                    <label class="form-label">Reason for Rescheduling</label>
                    <textarea class="form-control" id="rescheduleReason" placeholder="Optional reason..."></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('reschedulePopup')">Cancel</button>
                    <button class="btn-submit" onclick="rescheduleConsultation()">Reschedule</button>
                </div>
            </div>
        </div>
    </div>

    <div id="cancelPopup" class="popup-overlay">
        <div class="popup-content" style="width: 450px;">
            <div class="popup-header">
                <h3>Cancel Consultation</h3>
                <button class="popup-close" onclick="closePopup('cancelPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <p style="margin-bottom: 15px; color: #4a5568;">Are you sure you want to cancel this consultation?</p>
                <div class="form-group">
                    <label class="form-label">Reason for Cancellation</label>
                    <select class="form-control" id="cancelReason">
                        <option value="patient_request">Patient Request</option>
                        <option value="doctor_unavailable">Doctor Unavailable</option>
                        <option value="emergency">Emergency</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Additional Notes</label>
                    <textarea class="form-control" id="cancelNotes" rows="3" placeholder="Optional notes..."></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('cancelPopup')">Keep Scheduled</button>
                    <button class="btn-submit" style="background: #e53e3e;" onclick="confirmCancelConsultation()">Cancel Consultation</button>
                </div>
            </div>
        </div>
    </div>

    <div id="symptomAnalyzerPopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>AI Symptom Analyzer</h3>
                <button class="popup-close" onclick="closePopup('symptomAnalyzerPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient Symptoms</label>
                    <textarea class="form-control" id="patientSymptoms" placeholder="Describe the patient's symptoms in detail..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Duration</label>
                    <input type="text" class="form-control" id="symptomDuration" placeholder="How long have symptoms been present?">
                </div>
                <div class="form-group">
                    <label class="form-label">Severity</label>
                    <select class="form-control" id="symptomSeverity">
                        <option value="mild">Mild</option>
                        <option value="moderate">Moderate</option>
                        <option value="severe">Severe</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('symptomAnalyzerPopup')">Cancel</button>
                    <button class="btn-submit" onclick="analyzeSymptoms()">Analyze Symptoms</button>
                </div>
                <div style="margin-top: 20px; padding: 15px; background: #f7fafc; border-radius: 6px; display: none;" id="symptomResults">
                    <h4 style="margin-bottom: 10px;">AI Analysis Results</h4>
                    <p>Based on the symptoms provided, the AI suggests possible conditions and recommends further evaluation.</p>
                </div>
            </div>
        </div>
    </div>

    <div id="drugCheckerPopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>Drug Interaction Checker</h3>
                <button class="popup-close" onclick="closePopup('drugCheckerPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Current Medications</label>
                    <textarea class="form-control" id="currentMeds" placeholder="List current medications (one per line)..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">New Medication</label>
                    <input type="text" class="form-control" id="newMed" placeholder="Enter new medication to check...">
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('drugCheckerPopup')">Cancel</button>
                    <button class="btn-submit" onclick="checkDrugInteractions()">Check Interactions</button>
                </div>
            </div>
        </div>
    </div>

    <div id="guidelinesPopup" class="popup-overlay">
        <div class="popup-content" style="width: 700px;">
            <div class="popup-header">
                <h3>Clinical Guidelines</h3>
                <button class="popup-close" onclick="closePopup('guidelinesPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Search Guidelines</label>
                    <input type="text" class="form-control" placeholder="Search for conditions or treatments...">
                </div>
                <div style="margin-top: 20px;">
                    <h4>Common Guidelines</h4>
                    <ul style="list-style: none; padding: 0;">
                        <li style="padding: 10px; border-bottom: 1px solid #e1e5eb;">
                            <strong>Hypertension Management</strong>
                            <p style="margin: 5px 0; color: #718096;">JNC 8 Guidelines for blood pressure control</p>
                        </li>
                        <li style="padding: 10px; border-bottom: 1px solid #e1e5eb;">
                            <strong>Diabetes Type 2</strong>
                            <p style="margin: 5px 0; color: #718096;">ADA Standards of Medical Care</p>
                        </li>
                        <li style="padding: 10px;">
                            <strong>Asthma</strong>
                            <p style="margin: 5px 0; color: #718096;">GINA Guidelines for asthma management</p>
                        </li>
                    </ul>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('guidelinesPopup')">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // Global variables
    let currentConsultationId = null;
    let callTimer = null;
    let callSeconds = 0;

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
    function openScheduleConsultationPopup() {
        // Set default date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('scheduleDate').valueAsDate = tomorrow;
        
        openPopup('scheduleConsultationPopup');
    }

    function openReschedulePopup(consultationId) {
        currentConsultationId = consultationId;
        console.log('Rescheduling consultation:', consultationId);
        
        // Set default date to current date
        document.getElementById('rescheduleDate').valueAsDate = new Date();
        
        openPopup('reschedulePopup');
    }

    function openCancelPopup(consultationId) {
        currentConsultationId = consultationId;
        console.log('Cancelling consultation:', consultationId);
        openPopup('cancelPopup');
    }

    function openSymptomAnalyzerPopup() {
        openPopup('symptomAnalyzerPopup');
    }

    function openDrugCheckerPopup() {
        openPopup('drugCheckerPopup');
    }

    function openGuidelinesPopup() {
        openPopup('guidelinesPopup');
    }

    function openPrescriptionWriterPopup() {
        alert('Opening Prescription Writer...');
        // This would redirect to prescription management page
    }

    // Consultation Management Functions
    function scheduleConsultation() {
        const patient = document.getElementById('schedulePatient').value;
        const date = document.getElementById('scheduleDate').value;
        const time = document.getElementById('scheduleTime').value;
        const reason = document.getElementById('scheduleReason').value;
        
        if (!patient || !date || !time || !reason) {
            alert('Please fill in all fields');
            return;
        }
        
        console.log('Scheduling consultation:', { patient, date, time, reason });
        alert('Consultation scheduled successfully!');
        closePopup('scheduleConsultationPopup');
        
        // Reload the page to show new consultation
        setTimeout(() => {
            location.reload();
        }, 1000);
    }

    function rescheduleConsultation() {
        const date = document.getElementById('rescheduleDate').value;
        const time = document.getElementById('rescheduleTime').value;
        const reason = document.getElementById('rescheduleReason').value;
        
        if (!date || !time) {
            alert('Please select new date and time');
            return;
        }
        
        console.log('Rescheduling consultation:', currentConsultationId, { date, time, reason });
        alert('Consultation rescheduled successfully!');
        closePopup('reschedulePopup');
        
        // Reload the page
        setTimeout(() => {
            location.reload();
        }, 1000);
    }

    function confirmCancelConsultation() {
        const reason = document.getElementById('cancelReason').value;
        const notes = document.getElementById('cancelNotes').value;
        
        console.log('Cancelling consultation:', currentConsultationId, { reason, notes });
        alert('Consultation cancelled successfully!');
        closePopup('cancelPopup');
        
        // Reload the page
        setTimeout(() => {
            location.reload();
        }, 1000);
    }

    // Consultation Functions
    function startConsultation(patientId, patientName) {
        // Update patient information
        document.getElementById('patientName').textContent = patientName;
        document.getElementById('patientId').textContent = 'Patient ID: ' + patientId;
        document.getElementById('patientContact').textContent = 'Contact: +1 (555) 123-4567';
        
        // Enable call controls
        document.getElementById('startCall').disabled = false;
        
        // Load patient medical history (simulated)
        loadPatientHistory(patientId);
        
        alert('Ready to start consultation with ' + patientName);
    }

    function loadPatientHistory(patientId) {
        // Simulate loading patient history
        const medicalSummary = document.querySelector('.medical-summary');
        medicalSummary.innerHTML = `
            <h5>Medical Summary</h5>
            <div class="summary-item">
                <span class="summary-label">Last Visit:</span>
                <span class="summary-value">Nov 15, 2023</span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Current Medications:</span>
                <span class="summary-value">Lisinopril 10mg, Metformin 500mg</span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Allergies:</span>
                <span class="summary-value">Penicillin, Shellfish</span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Chronic Conditions:</span>
                <span class="summary-value">Hypertension, Type 2 Diabetes</span>
            </div>
        `;
    }

    function saveNotes() {
        const notes = document.getElementById('consultationNotes').value;
        if (notes.trim()) {
            alert('Consultation notes saved successfully!');
            // In real implementation, save to database
        } else {
            alert('Please enter some notes before saving.');
        }
    }

    // AI Tools Functions
    function analyzeSymptoms() {
        const symptoms = document.getElementById('patientSymptoms').value;
        const duration = document.getElementById('symptomDuration').value;
        const severity = document.getElementById('symptomSeverity').value;
        
        if (!symptoms.trim()) {
            alert('Please describe the symptoms');
            return;
        }
        
        document.getElementById('symptomResults').style.display = 'block';
        
        // Simulate AI analysis
        setTimeout(() => {
            alert('AI analysis completed! Check the results below.');
        }, 1000);
    }

    function checkDrugInteractions() {
        const currentMeds = document.getElementById('currentMeds').value;
        const newMed = document.getElementById('newMed').value;
        
        if (!currentMeds.trim() || !newMed.trim()) {
            alert('Please enter both current medications and new medication');
            return;
        }
        
        alert('Checking drug interactions...');
        // In a real application, this would call an API to check interactions
        setTimeout(() => {
            alert('No significant drug interactions found.');
        }, 1500);
    }

    // Video Call Controls
    document.getElementById('startCall').addEventListener('click', function() {
        this.disabled = true;
        document.getElementById('endCall').disabled = false;
        
        // Simulate call start
        const videoPlaceholder = document.querySelector('.video-placeholder');
        videoPlaceholder.innerHTML = `
            <div class="call-active">
                <div class="call-timer" id="callTimer">00:00</div>
                <div class="call-status">Consultation in progress...</div>
            </div>
        `;
        
        // Start call timer
        callSeconds = 0;
        callTimer = setInterval(updateCallTimer, 1000);
        
        alert('Video call started!');
    });

    document.getElementById('endCall').addEventListener('click', function() {
        this.disabled = true;
        document.getElementById('startCall').disabled = false;
        
        // Stop call timer
        if (callTimer) {
            clearInterval(callTimer);
            callTimer = null;
        }
        
        // Reset video placeholder
        const videoPlaceholder = document.querySelector('.video-placeholder');
        videoPlaceholder.innerHTML = `
            <div class="placeholder-content">
                <span class="placeholder-icon">📹</span>
                <h4>Video Consultation Ready</h4>
                <p>Start a call to begin teleconsultation</p>
            </div>
        `;
        
        alert('Video call ended! Total duration: ' + formatTime(callSeconds));
    });

    function updateCallTimer() {
        callSeconds++;
        const timerElement = document.getElementById('callTimer');
        if (timerElement) {
            timerElement.textContent = formatTime(callSeconds);
        }
    }

    function formatTime(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    }

    // Video control buttons
    document.querySelectorAll('.video-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            this.classList.toggle('active');
            
            // Handle specific button actions
            const btnId = this.id;
            switch(btnId) {
                case 'toggleVideo':
                    alert('Video ' + (this.classList.contains('active') ? 'enabled' : 'disabled'));
                    break;
                case 'toggleAudio':
                    alert('Audio ' + (this.classList.contains('active') ? 'enabled' : 'disabled'));
                    break;
                case 'screenShare':
                    alert('Screen sharing ' + (this.classList.contains('active') ? 'started' : 'stopped'));
                    break;
                case 'recordCall':
                    alert('Recording ' + (this.classList.contains('active') ? 'started' : 'stopped'));
                    break;
            }
        });
    });

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Teleconsultation page loaded successfully');
        
        // Set default time for schedule form
        const now = new Date();
        now.setHours(now.getHours() + 1);
        document.getElementById('scheduleTime').value = now.toTimeString().slice(0, 5);
    });
    </script>
</body>
</html>