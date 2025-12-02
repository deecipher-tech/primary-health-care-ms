<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();
if (!hasPermission('doctor') && !hasPermission('admin')) {
    header("Location: ../../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$doctor_id = $_SESSION['user_id'];

// Get doctor's patients
$query = "SELECT p.*, a.appointment_date, a.status as appointment_status 
          FROM patients p 
          LEFT JOIN appointments a ON p.id = a.patient_id 
          WHERE a.doctor_id = :doctor_id OR a.doctor_id IS NULL
          GROUP BY p.id 
          ORDER BY a.appointment_date DESC";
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
    <title>My Patients - PHCHMS</title>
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

        .dashboard-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 25px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .dashboard-section:hover {
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .dashboard-section h3 {
            color: #2d3748;
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 20px;
            border-bottom: 2px solid #e1e5eb;
            padding-bottom: 10px;
        }

        .appointments-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .appointment-card {
            display: flex;
            align-items: center;
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            border-left: 4px solid #4299e1;
            transition: all 0.3s ease;
        }

        .appointment-card:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .appointment-time {
            min-width: 100px;
            text-align: center;
            padding-right: 15px;
            border-right: 1px solid #e1e5eb;
        }

        .appointment-time strong {
            color: #2d3748;
            font-size: 16px;
        }

        .appointment-info {
            flex: 1;
            padding: 0 15px;
        }

        .appointment-info h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .appointment-info p {
            color: #718096;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .appointment-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-scheduled {
            background: #e6fffa;
            color: #234e52;
            border: 1px solid #81e6d9;
        }

        .status-completed {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .status-cancelled {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #feb2b2;
        }

        .status-new {
            background: #ebf8ff;
            color: #1a365d;
            border: 1px solid #90cdf4;
        }

        .btn-sm {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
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

        .btn-secondary {
            background: #718096;
            color: white;
        }

        .btn-secondary:hover {
            background: #4a5568;
            transform: translateY(-2px);
        }

        .btn-info {
            background: #0bc5ea;
            color: white;
        }

        .btn-info:hover {
            background: #00b5d8;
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

        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .data-table thead {
            background: #f7fafc;
            border-bottom: 2px solid #e1e5eb;
        }

        .data-table th {
            padding: 12px 15px;
            text-align: left;
            color: #2d3748;
            font-weight: 600;
            font-size: 14px;
        }

        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e1e5eb;
            color: #4a5568;
            font-size: 14px;
        }

        .data-table tbody tr {
            transition: background 0.3s ease;
        }

        .data-table tbody tr:hover {
            background: #f7fafc;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        .upcoming-appointment {
            color: #38a169;
            font-weight: 600;
            font-size: 13px;
        }

        .ai-clinical-support {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .support-card {
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .support-card:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-5px);
        }

        .support-card h4 {
            color: #2d3748;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .support-card p {
            color: #718096;
            margin-bottom: 15px;
            font-size: 14px;
            line-height: 1.5;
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

        .form-textarea {
            min-height: 100px;
            resize: vertical;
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
            
            .appointment-card {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .appointment-time {
                border-right: none;
                border-bottom: 1px solid #e1e5eb;
                padding-right: 0;
                padding-bottom: 10px;
                margin-bottom: 10px;
                width: 100%;
                text-align: left;
            }
            
            .appointment-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 10px;
            }
            
            .ai-clinical-support {
                grid-template-columns: 1fr;
            }
            
            .data-table {
                font-size: 12px;
            }
            
            .data-table th,
            .data-table td {
                padding: 8px 10px;
            }
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #718096;
        }

        .no-data-icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .no-data h4 {
            color: #4a5568;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    
    <div class="main-content">
        <div class="content-header">
            <div>
                <h2>My Patients</h2>
                <div class="breadcrumb">
                    <span>Doctor</span> / <span>Patients</span>
                </div>
            </div>
        </div>

        <!-- Today's Appointments -->
        <div class="dashboard-section">
            <h3>Today's Appointments</h3>
            <div class="appointments-list">
                <?php
                $query = "SELECT a.*, p.full_name, p.patient_id 
                          FROM appointments a 
                          JOIN patients p ON a.patient_id = p.id 
                          WHERE a.doctor_id = :doctor_id 
                          AND DATE(a.appointment_date) = CURDATE() 
                          ORDER BY a.appointment_date";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':doctor_id', $doctor_id);
                $stmt->execute();
                $today_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($today_appointments) > 0): 
                    foreach ($today_appointments as $appointment): ?>
                    <div class="appointment-card">
                        <div class="appointment-time">
                            <strong><?php echo date('h:i A', strtotime($appointment['appointment_date'])); ?></strong>
                        </div>
                        <div class="appointment-info">
                            <h4><?php echo $appointment['full_name']; ?></h4>
                            <p>Patient ID: <?php echo $appointment['patient_id']; ?></p>
                            <p>Reason: <?php echo $appointment['reason']; ?></p>
                        </div>
                        <div class="appointment-actions">
                            <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                <?php echo $appointment['status']; ?>
                            </span>
                            <button class="btn-sm btn-primary" onclick="openConsultationPopup(<?php echo $appointment['id']; ?>)">
                                Start Consultation
                            </button>
                        </div>
                    </div>
                    <?php endforeach; 
                else: ?>
                    <div class="no-data">
                        <div class="no-data-icon">📅</div>
                        <h4>No Appointments Today</h4>
                        <p>You have no appointments scheduled for today.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Patient List -->
        <div class="dashboard-section">
            <h3>My Patient List</h3>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient ID</th>
                            <th>Full Name</th>
                            <th>Last Visit</th>
                            <th>Next Appointment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($patients) > 0): ?>
                            <?php foreach ($patients as $patient): ?>
                            <tr>
                                <td><strong><?php echo $patient['patient_id']; ?></strong></td>
                                <td><?php echo $patient['full_name']; ?></td>
                                <td><?php echo $patient['appointment_date'] ? date('M j, Y', strtotime($patient['appointment_date'])) : 'Never'; ?></td>
                                <td>
                                    <?php if ($patient['appointment_status'] === 'scheduled'): ?>
                                        <span class="upcoming-appointment">Upcoming</span>
                                    <?php else: ?>
                                        <button class="btn-sm btn-outline" onclick="openScheduleAppointmentPopup(<?php echo $patient['id']; ?>)">
                                            Schedule
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $patient['appointment_status'] ?? 'new'; ?>">
                                        <?php echo $patient['appointment_status'] ?? 'New'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-sm btn-primary" onclick="openPatientDetailsPopup(<?php echo $patient['id']; ?>)">
                                        View
                                    </button>
                                    <button class="btn-sm btn-secondary" onclick="openClinicalNotePopup(<?php echo $patient['id']; ?>)">
                                        Add Note
                                    </button>
                                    <button class="btn-sm btn-info" onclick="openLabTestPopup(<?php echo $patient['id']; ?>)">
                                        Lab Test
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="no-data">
                                        <div class="no-data-icon">👥</div>
                                        <h4>No Patients Found</h4>
                                        <p>You don't have any patients assigned yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- AI Clinical Support -->
        <div class="dashboard-section">
            <h3>AI Clinical Support</h3>
            <div class="ai-clinical-support">
                <div class="support-card">
                    <h4>Symptom Checker</h4>
                    <p>Get AI-powered diagnostic support based on patient symptoms.</p>
                    <button class="btn-primary" onclick="openSymptomCheckerPopup()">Open Symptom Checker</button>
                </div>
                <div class="support-card">
                    <h4>Drug Interactions</h4>
                    <p>Check for potential drug interactions and contraindications.</p>
                    <button class="btn-primary" onclick="openDrugInteractionsPopup()">Check Interactions</button>
                </div>
                <div class="support-card">
                    <h4>Treatment Guidelines</h4>
                    <p>Access evidence-based treatment guidelines and protocols.</p>
                    <button class="btn-primary" onclick="openGuidelinesPopup()">View Guidelines</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup Overlays -->
    <div id="consultationPopup" class="popup-overlay">
        <div class="popup-content" style="width: 800px;">
            <div class="popup-header">
                <h3>Start Consultation</h3>
                <button class="popup-close" onclick="closePopup('consultationPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient Information</label>
                    <input type="text" class="form-control" value="John Smith (PAT001)" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Chief Complaint</label>
                    <textarea class="form-control form-textarea" placeholder="Enter the patient's main concern..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Vital Signs</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <input type="text" class="form-control" placeholder="BP (e.g., 120/80)">
                        <input type="text" class="form-control" placeholder="Pulse">
                        <input type="text" class="form-control" placeholder="Temperature">
                        <input type="text" class="form-control" placeholder="Respiratory Rate">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('consultationPopup')">Cancel</button>
                    <button class="btn-submit" onclick="startConsultation()">Start Consultation</button>
                </div>
            </div>
        </div>
    </div>

    <div id="patientDetailsPopup" class="popup-overlay">
        <div class="popup-content" style="width: 700px;">
            <div class="popup-header">
                <h3>Patient Details</h3>
                <button class="popup-close" onclick="closePopup('patientDetailsPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <h4 style="margin-bottom: 15px; color: #2d3748;">Personal Information</h4>
                        <p><strong>Name:</strong> John Smith</p>
                        <p><strong>Patient ID:</strong> PAT001</p>
                        <p><strong>Date of Birth:</strong> 1985-03-15</p>
                        <p><strong>Gender:</strong> Male</p>
                        <p><strong>Phone:</strong> (555) 123-4567</p>
                    </div>
                    <div>
                        <h4 style="margin-bottom: 15px; color: #2d3748;">Medical Information</h4>
                        <p><strong>Blood Type:</strong> O+</p>
                        <p><strong>Allergies:</strong> Penicillin</p>
                        <p><strong>Conditions:</strong> Hypertension, Diabetes</p>
                        <p><strong>Last Visit:</strong> 2024-01-15</p>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('patientDetailsPopup')">Close</button>
                    <button class="btn-submit">Edit Information</button>
                </div>
            </div>
        </div>
    </div>

    <div id="clinicalNotePopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>Add Clinical Note</h3>
                <button class="popup-close" onclick="closePopup('clinicalNotePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient</label>
                    <input type="text" class="form-control" value="John Smith (PAT001)" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Note Type</label>
                    <select class="form-control">
                        <option value="progress">Progress Note</option>
                        <option value="consultation">Consultation Note</option>
                        <option value="discharge">Discharge Summary</option>
                        <option value="procedure">Procedure Note</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Clinical Notes</label>
                    <textarea class="form-control form-textarea" placeholder="Enter clinical notes..."></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('clinicalNotePopup')">Cancel</button>
                    <button class="btn-submit" onclick="saveClinicalNote()">Save Note</button>
                </div>
            </div>
        </div>
    </div>

    <div id="labTestPopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Order Lab Test</h3>
                <button class="popup-close" onclick="closePopup('labTestPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient</label>
                    <input type="text" class="form-control" value="John Smith (PAT001)" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Test Type</label>
                    <select class="form-control" id="testType">
                        <option value="">Select Test</option>
                        <option value="cbc">Complete Blood Count</option>
                        <option value="lipid">Lipid Panel</option>
                        <option value="liver">Liver Function Test</option>
                        <option value="thyroid">Thyroid Panel</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Priority</label>
                    <select class="form-control" id="testPriority">
                        <option value="routine">Routine</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('labTestPopup')">Cancel</button>
                    <button class="btn-submit" onclick="orderLabTest()">Order Test</button>
                </div>
            </div>
        </div>
    </div>

    <div id="scheduleAppointmentPopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Schedule Appointment</h3>
                <button class="popup-close" onclick="closePopup('scheduleAppointmentPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient</label>
                    <input type="text" class="form-control" value="John Smith (PAT001)" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" id="appointmentDate">
                </div>
                <div class="form-group">
                    <label class="form-label">Time</label>
                    <input type="time" class="form-control" id="appointmentTime">
                </div>
                <div class="form-group">
                    <label class="form-label">Reason</label>
                    <textarea class="form-control form-textarea" id="appointmentReason" placeholder="Reason for appointment..."></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('scheduleAppointmentPopup')">Cancel</button>
                    <button class="btn-submit" onclick="scheduleAppointment()">Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <div id="symptomCheckerPopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>AI Symptom Checker</h3>
                <button class="popup-close" onclick="closePopup('symptomCheckerPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Patient Symptoms</label>
                    <textarea class="form-control form-textarea" id="patientSymptoms" placeholder="Describe the patient's symptoms in detail..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Duration</label>
                    <input type="text" class="form-control" id="symptomDuration" placeholder="How long have symptoms been present?">
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('symptomCheckerPopup')">Cancel</button>
                    <button class="btn-submit" onclick="analyzeSymptoms()">Analyze Symptoms</button>
                </div>
                <div style="margin-top: 20px; padding: 15px; background: #f7fafc; border-radius: 6px; display: none;" id="symptomResults">
                    <h4 style="margin-bottom: 10px;">AI Analysis Results</h4>
                    <p>Based on the symptoms provided, the AI suggests possible conditions and recommends further evaluation.</p>
                </div>
            </div>
        </div>
    </div>

    <div id="drugInteractionsPopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>Drug Interaction Checker</h3>
                <button class="popup-close" onclick="closePopup('drugInteractionsPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Current Medications</label>
                    <textarea class="form-control form-textarea" placeholder="List current medications (one per line)..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">New Medication</label>
                    <input type="text" class="form-control" placeholder="Enter new medication to check...">
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('drugInteractionsPopup')">Cancel</button>
                    <button class="btn-submit" onclick="checkInteractions()">Check Interactions</button>
                </div>
            </div>
        </div>
    </div>

    <div id="guidelinesPopup" class="popup-overlay">
        <div class="popup-content" style="width: 700px;">
            <div class="popup-header">
                <h3>Treatment Guidelines</h3>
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
    let currentPatientId = null;
    let currentAppointmentId = null;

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
    function openConsultationPopup(appointmentId) {
        currentAppointmentId = appointmentId;
        console.log('Opening consultation for appointment:', appointmentId);
        openPopup('consultationPopup');
    }

    function openPatientDetailsPopup(patientId) {
        currentPatientId = patientId;
        console.log('Opening patient details for:', patientId);
        openPopup('patientDetailsPopup');
    }

    function openClinicalNotePopup(patientId) {
        currentPatientId = patientId;
        console.log('Adding clinical note for patient:', patientId);
        openPopup('clinicalNotePopup');
    }

    function openLabTestPopup(patientId) {
        currentPatientId = patientId;
        console.log('Ordering lab test for patient:', patientId);
        openPopup('labTestPopup');
    }

    function openScheduleAppointmentPopup(patientId) {
        currentPatientId = patientId;
        console.log('Scheduling appointment for patient:', patientId);
        
        // Set default date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('appointmentDate').valueAsDate = tomorrow;
        
        openPopup('scheduleAppointmentPopup');
    }

    function openSymptomCheckerPopup() {
        openPopup('symptomCheckerPopup');
    }

    function openDrugInteractionsPopup() {
        openPopup('drugInteractionsPopup');
    }

    function openGuidelinesPopup() {
        openPopup('guidelinesPopup');
    }

    // Action Functions
    function startConsultation() {
        alert('Consultation started successfully for appointment ' + currentAppointmentId);
        closePopup('consultationPopup');
    }

    function saveClinicalNote() {
        alert('Clinical note saved for patient ' + currentPatientId);
        closePopup('clinicalNotePopup');
    }

    function orderLabTest() {
        const testType = document.getElementById('testType').value;
        const priority = document.getElementById('testPriority').value;
        
        if (!testType) {
            alert('Please select a test type');
            return;
        }
        
        alert(`Lab test ordered for patient ${currentPatientId}\nTest: ${testType}\nPriority: ${priority}`);
        closePopup('labTestPopup');
    }

    function scheduleAppointment() {
        const date = document.getElementById('appointmentDate').value;
        const time = document.getElementById('appointmentTime').value;
        const reason = document.getElementById('appointmentReason').value;
        
        if (!date || !time || !reason) {
            alert('Please fill in all fields');
            return;
        }
        
        alert(`Appointment scheduled for patient ${currentPatientId}\nDate: ${date} ${time}\nReason: ${reason}`);
        closePopup('scheduleAppointmentPopup');
    }

    function analyzeSymptoms() {
        const symptoms = document.getElementById('patientSymptoms').value;
        const duration = document.getElementById('symptomDuration').value;
        
        if (!symptoms) {
            alert('Please describe the symptoms');
            return;
        }
        
        document.getElementById('symptomResults').style.display = 'block';
        
        // Simulate AI analysis
        setTimeout(() => {
            alert('AI analysis completed! Check the results below.');
        }, 1000);
    }

    function checkInteractions() {
        alert('Checking drug interactions...');
        // In a real application, this would call an API to check interactions
        setTimeout(() => {
            alert('No significant drug interactions found.');
        }, 1500);
    }

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        console.log('My Patients page loaded successfully');
    });
    </script>
</body>
</html>