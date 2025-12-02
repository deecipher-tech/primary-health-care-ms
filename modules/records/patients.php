<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();
if (!hasPermission('records') && !hasPermission('admin')) {
    header("Location: ../../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle patient actions
if (($_POST['action'] ?? '') === 'create_patient') {
    $patient_id = 'PAT' . date('Ymd') . rand(100, 999);
    $full_name = $_POST['full_name'];
    $date_of_birth = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $emergency_contact = $_POST['emergency_contact'];
    $blood_type = $_POST['blood_type'];
    $allergies = $_POST['allergies'];
    $medical_history = $_POST['medical_history'];
    
    $query = "INSERT INTO patients (patient_id, full_name, date_of_birth, gender, address, phone, email, emergency_contact, blood_type, allergies, medical_history) 
              VALUES (:patient_id, :full_name, :date_of_birth, :gender, :address, :phone, :email, :emergency_contact, :blood_type, :allergies, :medical_history)";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([
        ':patient_id' => $patient_id,
        ':full_name' => $full_name,
        ':date_of_birth' => $date_of_birth,
        ':gender' => $gender,
        ':address' => $address,
        ':phone' => $phone,
        ':email' => $email,
        ':emergency_contact' => $emergency_contact,
        ':blood_type' => $blood_type,
        ':allergies' => $allergies,
        ':medical_history' => $medical_history
    ])) {
        $_SESSION['success'] = "Patient registered successfully! Patient ID: " . $patient_id;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $_SESSION['error'] = "Error registering patient!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get all patients
$query = "SELECT * FROM patients ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check for success/error messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Records - PHCHMS</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <style>
        /* Main Content Area */
        .main-content {
            margin-left: 120px !important;
            padding: 20px !important;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        /* Popup Styles */
        .popup-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .popup-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .popup-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .popup-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .close-popup {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s;
        }

        .close-popup:hover {
            color: #e74c3c;
        }

        .patient-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-item {
            margin-bottom: 10px;
        }

        .detail-label {
            font-weight: 600;
            color: #34495e;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #2c3e50;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 4px;
            border-left: 3px solid #3498db;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .patient-details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>
    
    <!-- <div class="dashboard-container"> -->
        <!-- <div class="main-content"> -->
            <div class="content-header">
                <h2>Patient Records Management</h2>
                <div class="breadcrumb">
                    <span>Records</span> / <span>Patients</span>
                </div>
            </div>

            <!-- Patient Registration Form -->
            <div class="dashboard-section">
                <h3>Register New Patient</h3>
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" class="patient-form">
                    <input type="hidden" name="action" value="create_patient">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" required>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth *</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="blood_type">Blood Type</label>
                            <select id="blood_type" name="blood_type">
                                <option value="">Select</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact">Emergency Contact</label>
                        <input type="text" id="emergency_contact" name="emergency_contact">
                    </div>
                    <div class="form-group">
                        <label for="allergies">Allergies</label>
                        <textarea id="allergies" name="allergies" rows="2" placeholder="List any known allergies"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="medical_history">Medical History</label>
                        <textarea id="medical_history" name="medical_history" rows="3" placeholder="Previous medical conditions, surgeries, etc."></textarea>
                    </div>
                    <button type="submit" class="submit-btn">Register Patient</button>
                </form>
            </div>

            <!-- Patients List -->
            <div class="dashboard-section">
                <h3>Patient Records</h3>
                <div class="search-box">
                    <input type="text" id="patientSearch" placeholder="Search patients...">
                    <button onclick="searchPatients()">Search</button>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Patient ID</th>
                                <th>Full Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Phone</th>
                                <th>Last Visit</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $patient): 
                                $age = date_diff(date_create($patient['date_of_birth']), date_create('today'))->y;
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($patient['patient_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($patient['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($patient['gender']); ?></td>
                                <td><?php echo $age; ?> years</td>
                                <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($patient['created_at'])); ?></td>
                                <td>
                                    <button class="btn-sm btn-primary" onclick="viewPatient(<?php echo $patient['id']; ?>)">View</button>
                                    <button class="btn-sm btn-secondary" onclick="editPatient(<?php echo $patient['id']; ?>)">Edit</button>
                                    <button class="btn-sm btn-info" onclick="viewHistory(<?php echo $patient['id']; ?>)">History</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Patient Details Popup -->
    <div id="patientDetailsPopup" class="popup-overlay">
        <div class="popup-content">
            <div class="popup-header">
                <h3 class="popup-title">Patient Details</h3>
                <button class="close-popup" onclick="closePopup('patientDetailsPopup')">&times;</button>
            </div>
            <div id="patientDetailsContent">
                <!-- Patient details will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <!-- Edit Patient Popup -->
    <div id="editPatientPopup" class="popup-overlay">
        <div class="popup-content">
            <div class="popup-header">
                <h3 class="popup-title">Edit Patient</h3>
                <button class="close-popup" onclick="closePopup('editPatientPopup')">&times;</button>
            </div>
            <div id="editPatientContent">
                <!-- Edit form will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <!-- Patient History Popup -->
    <div id="patientHistoryPopup" class="popup-overlay">
        <div class="popup-content">
            <div class="popup-header">
                <h3 class="popup-title">Patient History</h3>
                <button class="close-popup" onclick="closePopup('patientHistoryPopup')">&times;</button>
            </div>
            <div id="patientHistoryContent">
                <!-- Patient history will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <script>
        // Popup functions
        function openPopup(popupId) {
            document.getElementById(popupId).style.display = 'flex';
        }

        function closePopup(popupId) {
            document.getElementById(popupId).style.display = 'none';
        }

        // Close popup when clicking outside the content
        document.addEventListener('click', function(event) {
            const popups = document.querySelectorAll('.popup-overlay');
            popups.forEach(popup => {
                if (event.target === popup) {
                    popup.style.display = 'none';
                }
            });
        });

        // Patient functions
        function viewPatient(patientId) {
            // In a real implementation, you would fetch this data via AJAX
            // For now, we'll simulate with static data
            const patientData = {
                id: patientId,
                patient_id: 'PAT20231201123',
                full_name: 'John Doe',
                date_of_birth: '1985-05-15',
                gender: 'Male',
                address: '123 Main Street, City, State 12345',
                phone: '+1 (555) 123-4567',
                email: 'john.doe@example.com',
                emergency_contact: 'Jane Doe - +1 (555) 987-6543',
                blood_type: 'O+',
                allergies: 'Penicillin, Peanuts',
                medical_history: 'Appendectomy in 2010, No chronic conditions'
            };
            
            const content = `
                <div class="patient-details-grid">
                    <div class="detail-item">
                        <div class="detail-label">Patient ID</div>
                        <div class="detail-value">${patientData.patient_id}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Full Name</div>
                        <div class="detail-value">${patientData.full_name}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Date of Birth</div>
                        <div class="detail-value">${new Date(patientData.date_of_birth).toLocaleDateString()}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Gender</div>
                        <div class="detail-value">${patientData.gender}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Blood Type</div>
                        <div class="detail-value">${patientData.blood_type}</div>
                    </div>
                    <div class="detail-item full-width">
                        <div class="detail-label">Address</div>
                        <div class="detail-value">${patientData.address}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Phone</div>
                        <div class="detail-value">${patientData.phone}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Email</div>
                        <div class="detail-value">${patientData.email}</div>
                    </div>
                    <div class="detail-item full-width">
                        <div class="detail-label">Emergency Contact</div>
                        <div class="detail-value">${patientData.emergency_contact}</div>
                    </div>
                    <div class="detail-item full-width">
                        <div class="detail-label">Allergies</div>
                        <div class="detail-value">${patientData.allergies}</div>
                    </div>
                    <div class="detail-item full-width">
                        <div class="detail-label">Medical History</div>
                        <div class="detail-value">${patientData.medical_history}</div>
                    </div>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <button class="btn-sm btn-secondary" onclick="closePopup('patientDetailsPopup')">Close</button>
                </div>
            `;
            
            document.getElementById('patientDetailsContent').innerHTML = content;
            openPopup('patientDetailsPopup');
        }
        
        function editPatient(patientId) {
            // In a real implementation, you would fetch this data via AJAX
            // For now, we'll simulate with static data
            const patientData = {
                id: patientId,
                patient_id: 'PAT20231201123',
                full_name: 'John Doe',
                date_of_birth: '1985-05-15',
                gender: 'Male',
                address: '123 Main Street, City, State 12345',
                phone: '+1 (555) 123-4567',
                email: 'john.doe@example.com',
                emergency_contact: 'Jane Doe - +1 (555) 987-6543',
                blood_type: 'O+',
                allergies: 'Penicillin, Peanuts',
                medical_history: 'Appendectomy in 2010, No chronic conditions'
            };
            
            const content = `
                <form id="editPatientForm" onsubmit="updatePatient(${patientId}); return false;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_full_name">Full Name *</label>
                            <input type="text" id="edit_full_name" name="full_name" value="${patientData.full_name}" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_date_of_birth">Date of Birth *</label>
                            <input type="date" id="edit_date_of_birth" name="date_of_birth" value="${patientData.date_of_birth}" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_gender">Gender *</label>
                            <select id="edit_gender" name="gender" required>
                                <option value="Male" ${patientData.gender === 'Male' ? 'selected' : ''}>Male</option>
                                <option value="Female" ${patientData.gender === 'Female' ? 'selected' : ''}>Female</option>
                                <option value="Other" ${patientData.gender === 'Other' ? 'selected' : ''}>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_blood_type">Blood Type</label>
                            <select id="edit_blood_type" name="blood_type">
                                <option value="">Select</option>
                                <option value="A+" ${patientData.blood_type === 'A+' ? 'selected' : ''}>A+</option>
                                <option value="A-" ${patientData.blood_type === 'A-' ? 'selected' : ''}>A-</option>
                                <option value="B+" ${patientData.blood_type === 'B+' ? 'selected' : ''}>B+</option>
                                <option value="B-" ${patientData.blood_type === 'B-' ? 'selected' : ''}>B-</option>
                                <option value="AB+" ${patientData.blood_type === 'AB+' ? 'selected' : ''}>AB+</option>
                                <option value="AB-" ${patientData.blood_type === 'AB-' ? 'selected' : ''}>AB-</option>
                                <option value="O+" ${patientData.blood_type === 'O+' ? 'selected' : ''}>O+</option>
                                <option value="O-" ${patientData.blood_type === 'O-' ? 'selected' : ''}>O-</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="edit_address">Address</label>
                        <textarea id="edit_address" name="address" rows="3">${patientData.address}</textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_phone">Phone Number</label>
                            <input type="tel" id="edit_phone" name="phone" value="${patientData.phone}">
                        </div>
                        <div class="form-group">
                            <label for="edit_email">Email</label>
                            <input type="email" id="edit_email" name="email" value="${patientData.email}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="edit_emergency_contact">Emergency Contact</label>
                        <input type="text" id="edit_emergency_contact" name="emergency_contact" value="${patientData.emergency_contact}">
                    </div>
                    <div class="form-group">
                        <label for="edit_allergies">Allergies</label>
                        <textarea id="edit_allergies" name="allergies" rows="2" placeholder="List any known allergies">${patientData.allergies}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_medical_history">Medical History</label>
                        <textarea id="edit_medical_history" name="medical_history" rows="3" placeholder="Previous medical conditions, surgeries, etc.">${patientData.medical_history}</textarea>
                    </div>
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="submit" class="btn-sm btn-primary">Update Patient</button>
                        <button type="button" class="btn-sm btn-secondary" onclick="closePopup('editPatientPopup')">Cancel</button>
                    </div>
                </form>
            `;
            
            document.getElementById('editPatientContent').innerHTML = content;
            openPopup('editPatientPopup');
        }
        
        function updatePatient(patientId) {
            // In a real implementation, you would submit the form via AJAX
            alert('Patient ' + patientId + ' updated successfully!');
            closePopup('editPatientPopup');
        }
        
        function viewHistory(patientId) {
            // In a real implementation, you would fetch this data via AJAX
            const historyData = [
                { date: '2023-11-15', doctor: 'Dr. Smith', diagnosis: 'Common Cold', treatment: 'Rest and fluids' },
                { date: '2023-08-22', doctor: 'Dr. Johnson', diagnosis: 'Annual Checkup', treatment: 'No issues found' },
                { date: '2023-05-10', doctor: 'Dr. Williams', diagnosis: 'Sprained Ankle', treatment: 'RICE method, pain medication' }
            ];
            
            let historyHTML = '<div class="history-list">';
            
            historyData.forEach(visit => {
                historyHTML += `
                    <div class="history-item" style="border-bottom: 1px solid #eee; padding: 15px 0;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <strong>${new Date(visit.date).toLocaleDateString()}</strong>
                            <span style="color: #3498db;">${visit.doctor}</span>
                        </div>
                        <div style="margin-bottom: 5px;"><strong>Diagnosis:</strong> ${visit.diagnosis}</div>
                        <div><strong>Treatment:</strong> ${visit.treatment}</div>
                    </div>
                `;
            });
            
            historyHTML += `
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <button class="btn-sm btn-secondary" onclick="closePopup('patientHistoryPopup')">Close</button>
                </div>
            `;
            
            document.getElementById('patientHistoryContent').innerHTML = historyHTML;
            openPopup('patientHistoryPopup');
        }
        
        function searchPatients() {
            const query = document.getElementById('patientSearch').value.toLowerCase();
            const table = document.querySelector('.data-table');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const cells = rows[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < cells.length; j++) {
                    const cellText = cells[j].textContent || cells[j].innerText;
                    if (cellText.toLowerCase().indexOf(query) > -1) {
                        found = true;
                        break;
                    }
                }
                
                rows[i].style.display = found ? '' : 'none';
            }
        }
    </script>
</body>
</html>