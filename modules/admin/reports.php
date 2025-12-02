<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();
if (!hasPermission('admin')) {
    header("Location: ../../dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle report generation
if ($_POST['action'] ?? '' === 'generate_report') {
    $report_type = $_POST['report_type'];
    $date_range = $_POST['date_range'];
    $format = $_POST['format'];
    
    // Handle custom date range
    if ($date_range === 'custom') {
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
    }
    
    // Simulate report generation
    $success = "Report generated successfully!";
}
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - PHCHMS</title>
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
            padding: 30px !important;
            min-height: 100vh !important;
            margin-left: 120px;
            padding: 20px;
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

        .report-form {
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
            min-height: 80px;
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

        .submit-btn, .btn-secondary, .btn-primary {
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

        .btn-primary {
            background: #4299e1;
            color: white;
        }

        .btn-primary:hover {
            background: #3182ce;
            transform: translateY(-2px);
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .template-card {
            display: flex;
            flex-direction: column;
            background: #f7fafc;
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
            height: 100%;
        }

        .template-card:hover {
            background: #edf2f7;
            border-color: #4299e1;
            transform: translateY(-3px);
        }

        .template-icon {
            font-size: 32px;
            margin-bottom: 15px;
            text-align: center;
        }

        .template-content {
            flex: 1;
            margin-bottom: 15px;
        }

        .template-content h4 {
            color: #2d3748;
            margin-bottom: 8px;
            font-size: 16px;
        }

        .template-content p {
            color: #718096;
            font-size: 13px;
            line-height: 1.4;
            margin-bottom: 10px;
        }

        .template-meta {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .meta-item {
            color: #718096;
            font-size: 11px;
            display: flex;
            align-items: center;
            gap: 4px;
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
            margin-top: auto;
        }

        .btn-template:hover {
            background: #3182ce;
        }

        .reports-list {
            padding: 20px;
        }

        .report-item {
            display: flex;
            align-items: center;
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            border-left: 4px solid #4299e1;
        }

        .report-item:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .report-info {
            display: flex;
            align-items: center;
            flex: 1;
        }

        .report-icon {
            font-size: 24px;
            margin-right: 15px;
        }

        .report-details h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .report-details p {
            color: #718096;
            font-size: 13px;
            margin-bottom: 3px;
        }

        .report-size {
            color: #a0aec0;
            font-size: 12px;
            font-weight: 600;
        }

        .report-actions {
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

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
        }

        .scheduled-reports {
            padding: 20px;
        }

        .schedule-item {
            display: flex;
            align-items: center;
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
            border-left: 4px solid #48bb78;
        }

        .schedule-item:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .schedule-info {
            flex: 1;
        }

        .schedule-info h4 {
            color: #2d3748;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .schedule-info p {
            color: #718096;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .schedule-details {
            display: flex;
            gap: 15px;
        }

        .schedule-frequency, .schedule-recipients {
            color: #718096;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .schedule-actions {
            display: flex;
            align-items: center;
            gap: 8px;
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
            
            .templates-grid {
                grid-template-columns: 1fr;
            }
            
            .report-item, .schedule-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .report-info, .schedule-info {
                margin-bottom: 10px;
                width: 100%;
            }
            
            .report-actions, .schedule-actions {
                width: 100%;
                justify-content: flex-end;
            }
            
            .schedule-details {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    

    <div class="main-content">
        <div class="content-header">
            <div>
                <h2>Report Generation</h2>
                <div class="breadcrumb">
                    <span>Admin</span> / <span>Reports</span>
                </div>
            </div>
        </div>

        <!-- Report Generation Form -->
        <div class="content-card">
            <div class="card-header">
                <h3>Generate New Report</h3>
            </div>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="report-form" id="reportForm">
                <input type="hidden" name="action" value="generate_report">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="report_type" class="form-label">Report Type</label>
                        <select id="report_type" name="report_type" class="form-control" required>
                            <option value="">Select Report Type</option>
                            <option value="patient_activity">Patient Activity Report</option>
                            <option value="financial">Financial Summary</option>
                            <option value="inventory">Inventory Status</option>
                            <option value="staff_performance">Staff Performance</option>
                            <option value="appointment_analysis">Appointment Analysis</option>
                            <option value="lab_results">Laboratory Results Summary</option>
                            <option value="pharmacy_sales">Pharmacy Sales Report</option>
                            <option value="system_usage">System Usage Statistics</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_range" class="form-label">Date Range</label>
                        <select id="date_range" name="date_range" class="form-control" required>
                            <option value="today">Today</option>
                            <option value="yesterday">Yesterday</option>
                            <option value="this_week" selected>This Week</option>
                            <option value="last_week">Last Week</option>
                            <option value="this_month">This Month</option>
                            <option value="last_month">Last Month</option>
                            <option value="this_quarter">This Quarter</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>
                </div>

                <div id="customDateRange" class="form-row" style="display: none;">
                    <div class="form-group">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="format" class="form-label">Export Format</label>
                        <select id="format" name="format" class="form-control" required>
                            <option value="pdf">PDF Document</option>
                            <option value="excel">Excel Spreadsheet</option>
                            <option value="csv">CSV File</option>
                            <option value="html">Web Page</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="include_charts" class="form-label">Include Charts</label>
                        <select id="include_charts" name="include_charts" class="form-control">
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="report_notes" class="form-label">Additional Notes (Optional)</label>
                    <textarea id="report_notes" name="report_notes" class="form-control" rows="3" placeholder="Any specific requirements or filters..."></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="submit-btn">
                        <span class="btn-icon">📊</span>
                        Generate Report
                    </button>
                    <button type="button" class="btn-secondary" onclick="openPreviewPopup()">
                        <span class="btn-icon">👁️</span>
                        Preview
                    </button>
                </div>
            </form>
        </div>

        <!-- Pre-built Report Templates -->
        <div class="content-card">
            <div class="card-header">
                <h3>Quick Report Templates</h3>
                <span class="ai-badge">AI Optimized</span>
            </div>
            <div class="templates-grid">
                <div class="template-card">
                    <div class="template-icon">👥</div>
                    <div class="template-content">
                        <h4>Daily Patient Summary</h4>
                        <p>Overview of patient registrations, appointments, and visits for today.</p>
                        <div class="template-meta">
                            <span class="meta-item">📅 Today</span>
                            <span class="meta-item">⏱️ 2 min generation</span>
                        </div>
                    </div>
                    <button class="btn-template" onclick="useTemplate('daily_patient')">Use Template</button>
                </div>

                <div class="template-card">
                    <div class="template-icon">💊</div>
                    <div class="template-content">
                        <h4>Pharmacy Inventory Alert</h4>
                        <p>List of low stock items and expiring medications.</p>
                        <div class="template-meta">
                            <span class="meta-item">📅 Real-time</span>
                            <span class="meta-item">⏱️ 1 min generation</span>
                        </div>
                    </div>
                    <button class="btn-template" onclick="useTemplate('pharmacy_alert')">Use Template</button>
                </div>

                <div class="template-card">
                    <div class="template-icon">🔬</div>
                    <div class="template-content">
                        <h4>Lab Performance Report</h4>
                        <p>Test volumes, turnaround times, and result accuracy metrics.</p>
                        <div class="template-meta">
                            <span class="meta-item">📅 This Month</span>
                            <span class="meta-item">⏱️ 3 min generation</span>
                        </div>
                    </div>
                    <button class="btn-template" onclick="useTemplate('lab_performance')">Use Template</button>
                </div>

                <div class="template-card">
                    <div class="template-icon">💰</div>
                    <div class="template-content">
                        <h4>Financial Dashboard</h4>
                        <p>Revenue, expenses, and profitability analysis with trends.</p>
                        <div class="template-meta">
                            <span class="meta-item">📅 This Quarter</span>
                            <span class="meta-item">⏱️ 5 min generation</span>
                        </div>
                    </div>
                    <button class="btn-template" onclick="useTemplate('financial_dashboard')">Use Template</button>
                </div>
            </div>
        </div>

        <!-- Recent Reports -->
        <div class="content-card">
            <div class="card-header">
                <h3>Recently Generated Reports</h3>
                <a href="#" class="view-all">View All</a>
            </div>
            <div class="reports-list">
                <div class="report-item">
                    <div class="report-info">
                        <div class="report-icon">📊</div>
                        <div class="report-details">
                            <h4>Monthly Patient Activity Report</h4>
                            <p>Generated on <?php echo date('M j, Y'); ?> | PDF Format</p>
                            <span class="report-size">2.4 MB</span>
                        </div>
                    </div>
                    <div class="report-actions">
                        <button class="btn-action btn-primary" onclick="openDownloadPopup(1)">Download</button>
                        <button class="btn-action btn-outline" onclick="openSharePopup(1)">Share</button>
                        <button class="btn-action btn-danger" onclick="openDeletePopup(1)">Delete</button>
                    </div>
                </div>

                <div class="report-item">
                    <div class="report-info">
                        <div class="report-icon">💊</div>
                        <div class="report-details">
                            <h4>Pharmacy Inventory Status</h4>
                            <p>Generated on <?php echo date('M j, Y', strtotime('-1 day')); ?> | Excel Format</p>
                            <span class="report-size">1.8 MB</span>
                        </div>
                    </div>
                    <div class="report-actions">
                        <button class="btn-action btn-primary" onclick="openDownloadPopup(2)">Download</button>
                        <button class="btn-action btn-outline" onclick="openSharePopup(2)">Share</button>
                        <button class="btn-action btn-danger" onclick="openDeletePopup(2)">Delete</button>
                    </div>
                </div>

                <div class="report-item">
                    <div class="report-info">
                        <div class="report-icon">🔬</div>
                        <div class="report-details">
                            <h4>Laboratory Performance Analysis</h4>
                            <p>Generated on <?php echo date('M j, Y', strtotime('-2 days')); ?> | PDF Format</p>
                            <span class="report-size">3.1 MB</span>
                        </div>
                    </div>
                    <div class="report-actions">
                        <button class="btn-action btn-primary" onclick="openDownloadPopup(3)">Download</button>
                        <button class="btn-action btn-outline" onclick="openSharePopup(3)">Share</button>
                        <button class="btn-action btn-danger" onclick="openDeletePopup(3)">Delete</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scheduled Reports -->
        <div class="content-card">
            <div class="card-header">
                <h3>Scheduled Reports</h3>
                <button class="btn-primary" onclick="openSchedulePopup()">+ Schedule New</button>
            </div>
            <div class="scheduled-reports">
                <div class="schedule-item">
                    <div class="schedule-info">
                        <h4>Daily Patient Summary</h4>
                        <p>Automated email report sent to department heads</p>
                        <div class="schedule-details">
                            <span class="schedule-frequency">🕘 Daily at 8:00 AM</span>
                            <span class="schedule-recipients">👥 5 recipients</span>
                        </div>
                    </div>
                    <div class="schedule-actions">
                        <span class="status-badge status-active">Active</span>
                        <button class="btn-action btn-outline" onclick="openEditSchedulePopup(1)">Edit</button>
                        <button class="btn-action btn-danger" onclick="openDeleteSchedulePopup(1)">Delete</button>
                    </div>
                </div>

                <div class="schedule-item">
                    <div class="schedule-info">
                        <h4>Weekly Financial Report</h4>
                        <p>Comprehensive financial analysis for management</p>
                        <div class="schedule-details">
                            <span class="schedule-frequency">📅 Every Monday at 9:00 AM</span>
                            <span class="schedule-recipients">👥 3 recipients</span>
                        </div>
                    </div>
                    <div class="schedule-actions">
                        <span class="status-badge status-active">Active</span>
                        <button class="btn-action btn-outline" onclick="openEditSchedulePopup(2)">Edit</button>
                        <button class="btn-action btn-danger" onclick="openDeleteSchedulePopup(2)">Delete</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup Overlays -->
    <div id="previewPopup" class="popup-overlay">
        <div class="popup-content" style="width: 800px;">
            <div class="popup-header">
                <h3>Report Preview</h3>
                <button class="popup-close" onclick="closePopup('previewPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div style="border: 1px solid #e1e5eb; border-radius: 8px; padding: 20px; background: white;">
                    <h4 style="margin-bottom: 15px; color: #2d3748;">Sample Report Preview</h4>
                    <p style="color: #718096; margin-bottom: 15px;">This is a preview of how your report will look when generated.</p>
                    <div style="background: #f7fafc; padding: 15px; border-radius: 6px;">
                        <p style="color: #4a5568; font-size: 14px;">Report Type: <strong id="previewReportType">Patient Activity Report</strong></p>
                        <p style="color: #4a5568; font-size: 14px;">Date Range: <strong id="previewDateRange">This Week</strong></p>
                        <p style="color: #4a5568; font-size: 14px;">Format: <strong id="previewFormat">PDF Document</strong></p>
                        <p style="color: #4a5568; font-size: 14px;">Charts Included: <strong id="previewCharts">Yes</strong></p>
                        <p style="color: #4a5568; font-size: 14px;">Notes: <strong id="previewNotes">None</strong></p>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('previewPopup')">Close</button>
                    <button class="btn-submit" onclick="generateReport()">Generate Report</button>
                </div>
            </div>
        </div>
    </div>

    <div id="downloadPopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Download Report</h3>
                <button class="popup-close" onclick="closePopup('downloadPopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Download Format</label>
                    <select class="form-control" id="downloadFormat">
                        <option value="pdf">PDF Document</option>
                        <option value="excel">Excel Spreadsheet</option>
                        <option value="csv">CSV File</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('downloadPopup')">Cancel</button>
                    <button class="btn-submit" onclick="downloadReport()">Download</button>
                </div>
            </div>
        </div>
    </div>

    <div id="sharePopup" class="popup-overlay">
        <div class="popup-content" style="width: 500px;">
            <div class="popup-header">
                <h3>Share Report</h3>
                <button class="popup-close" onclick="closePopup('sharePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Recipient Email Addresses</label>
                    <input type="text" class="form-control" id="shareEmails" placeholder="Enter email addresses separated by commas">
                </div>
                <div class="form-group">
                    <label class="form-label">Message (Optional)</label>
                    <textarea class="form-control" id="shareMessage" rows="3" placeholder="Add a message to accompany the report"></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('sharePopup')">Cancel</button>
                    <button class="btn-submit" onclick="shareReport()">Send Report</button>
                </div>
            </div>
        </div>
    </div>

    <div id="deletePopup" class="popup-overlay">
        <div class="popup-content" style="width: 450px;">
            <div class="popup-header">
                <h3>Delete Report</h3>
                <button class="popup-close" onclick="closePopup('deletePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <p style="margin-bottom: 20px; color: #4a5568;">Are you sure you want to delete this report? This action cannot be undone.</p>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('deletePopup')">Cancel</button>
                    <button class="btn-submit" style="background: #e53e3e;" onclick="deleteReport()">Delete Report</button>
                </div>
            </div>
        </div>
    </div>

    <div id="schedulePopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>Schedule New Report</h3>
                <button class="popup-close" onclick="closePopup('schedulePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Report Type</label>
                    <select class="form-control" id="scheduleReportType">
                        <option value="patient_activity">Patient Activity Report</option>
                        <option value="financial">Financial Summary</option>
                        <option value="inventory">Inventory Status</option>
                        <option value="staff_performance">Staff Performance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Frequency</label>
                    <select class="form-control" id="scheduleFrequency">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Time</label>
                    <input type="time" class="form-control" id="scheduleTime" value="08:00">
                </div>
                <div class="form-group">
                    <label class="form-label">Recipients</label>
                    <input type="text" class="form-control" id="scheduleRecipients" placeholder="Enter email addresses separated by commas">
                </div>
                <div class="form-group">
                    <label class="form-label">Format</label>
                    <select class="form-control" id="scheduleFormat">
                        <option value="pdf">PDF Document</option>
                        <option value="excel">Excel Spreadsheet</option>
                        <option value="csv">CSV File</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('schedulePopup')">Cancel</button>
                    <button class="btn-submit" onclick="saveSchedule()">Save Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <div id="editSchedulePopup" class="popup-overlay">
        <div class="popup-content" style="width: 600px;">
            <div class="popup-header">
                <h3>Edit Scheduled Report</h3>
                <button class="popup-close" onclick="closePopup('editSchedulePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <div class="form-group">
                    <label class="form-label">Report Type</label>
                    <select class="form-control" id="editScheduleReportType">
                        <option value="patient_activity">Patient Activity Report</option>
                        <option value="financial">Financial Summary</option>
                        <option value="inventory">Inventory Status</option>
                        <option value="staff_performance">Staff Performance</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Frequency</label>
                    <select class="form-control" id="editScheduleFrequency">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Time</label>
                    <input type="time" class="form-control" id="editScheduleTime" value="08:00">
                </div>
                <div class="form-group">
                    <label class="form-label">Recipients</label>
                    <input type="text" class="form-control" id="editScheduleRecipients" placeholder="Enter email addresses separated by commas">
                </div>
                <div class="form-group">
                    <label class="form-label">Format</label>
                    <select class="form-control" id="editScheduleFormat">
                        <option value="pdf">PDF Document</option>
                        <option value="excel">Excel Spreadsheet</option>
                        <option value="csv">CSV File</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('editSchedulePopup')">Cancel</button>
                    <button class="btn-submit" onclick="updateSchedule()">Update Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <div id="deleteSchedulePopup" class="popup-overlay">
        <div class="popup-content" style="width: 450px;">
            <div class="popup-header">
                <h3>Delete Scheduled Report</h3>
                <button class="popup-close" onclick="closePopup('deleteSchedulePopup')">&times;</button>
            </div>
            <div class="popup-body">
                <p style="margin-bottom: 20px; color: #4a5568;">Are you sure you want to delete this scheduled report? This action cannot be undone.</p>
                <div class="form-actions">
                    <button class="btn-cancel" onclick="closePopup('deleteSchedulePopup')">Cancel</button>
                    <button class="btn-submit" style="background: #e53e3e;" onclick="deleteSchedule()">Delete Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Global variables to track current item IDs
    let currentReportId = null;
    let currentScheduleId = null;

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
    function openPreviewPopup() {
        // Update preview content based on form values
        const reportType = document.getElementById('report_type').value;
        const dateRange = document.getElementById('date_range').value;
        const format = document.getElementById('format').value;
        const includeCharts = document.getElementById('include_charts').value;
        const reportNotes = document.getElementById('report_notes').value;
        
        document.getElementById('previewReportType').textContent = document.getElementById('report_type').options[document.getElementById('report_type').selectedIndex].text;
        document.getElementById('previewDateRange').textContent = document.getElementById('date_range').options[document.getElementById('date_range').selectedIndex].text;
        document.getElementById('previewFormat').textContent = document.getElementById('format').options[document.getElementById('format').selectedIndex].text;
        document.getElementById('previewCharts').textContent = includeCharts === 'yes' ? 'Yes' : 'No';
        document.getElementById('previewNotes').textContent = reportNotes || 'None';
        
        openPopup('previewPopup');
    }

    function openDownloadPopup(reportId) {
        currentReportId = reportId;
        openPopup('downloadPopup');
    }

    function openSharePopup(reportId) {
        currentReportId = reportId;
        openPopup('sharePopup');
    }

    function openDeletePopup(reportId) {
        currentReportId = reportId;
        openPopup('deletePopup');
    }

    function openSchedulePopup() {
        openPopup('schedulePopup');
    }

    function openEditSchedulePopup(scheduleId) {
        currentScheduleId = scheduleId;
        
        // In a real application, you would fetch the schedule details here
        // For now, we'll set some default values
        document.getElementById('editScheduleReportType').value = 'patient_activity';
        document.getElementById('editScheduleFrequency').value = 'daily';
        document.getElementById('editScheduleTime').value = '08:00';
        document.getElementById('editScheduleRecipients').value = 'admin@example.com,manager@example.com';
        document.getElementById('editScheduleFormat').value = 'pdf';
        
        openPopup('editSchedulePopup');
    }

    function openDeleteSchedulePopup(scheduleId) {
        currentScheduleId = scheduleId;
        openPopup('deleteSchedulePopup');
    }

    // Show/hide custom date range
    document.getElementById('date_range').addEventListener('change', function() {
        const customRange = document.getElementById('customDateRange');
        customRange.style.display = this.value === 'custom' ? 'block' : 'none';
        
        // Set default dates for custom range
        if (this.value === 'custom') {
            const today = new Date();
            const oneWeekAgo = new Date();
            oneWeekAgo.setDate(today.getDate() - 7);
            
            document.getElementById('start_date').valueAsDate = oneWeekAgo;
            document.getElementById('end_date').valueAsDate = today;
        }
    });

    function useTemplate(templateType) {
        // Set form values based on template
        const form = document.getElementById('reportForm');
        switch(templateType) {
            case 'daily_patient':
                form.report_type.value = 'patient_activity';
                form.date_range.value = 'today';
                form.format.value = 'pdf';
                form.include_charts.value = 'yes';
                break;
            case 'pharmacy_alert':
                form.report_type.value = 'inventory';
                form.date_range.value = 'this_week';
                form.format.value = 'excel';
                form.include_charts.value = 'no';
                break;
            case 'lab_performance':
                form.report_type.value = 'lab_results';
                form.date_range.value = 'this_month';
                form.format.value = 'pdf';
                form.include_charts.value = 'yes';
                break;
            case 'financial_dashboard':
                form.report_type.value = 'financial';
                form.date_range.value = 'this_quarter';
                form.format.value = 'excel';
                form.include_charts.value = 'yes';
                break;
        }
        
        // Trigger change event to update custom date range visibility
        document.getElementById('date_range').dispatchEvent(new Event('change'));
        
        alert('Template applied! Adjust settings as needed and generate report.');
    }

    function generateReport() {
        // In a real application, this would submit the form
        document.getElementById('reportForm').submit();
        closePopup('previewPopup');
    }

    function downloadReport() {
        const format = document.getElementById('downloadFormat').value;
        alert(`Downloading report ${currentReportId} in ${format} format...`);
        closePopup('downloadPopup');
    }

    function shareReport() {
        const emails = document.getElementById('shareEmails').value;
        const message = document.getElementById('shareMessage').value;
        
        if (!emails) {
            alert('Please enter at least one email address.');
            return;
        }
        
        alert(`Sharing report ${currentReportId} with: ${emails}\nMessage: ${message}`);
        closePopup('sharePopup');
    }

    function deleteReport() {
        alert(`Deleting report ${currentReportId}...`);
        // In a real application, you would make an AJAX request to delete the report
        closePopup('deletePopup');
        
        // Reload the page or remove the report from the list
        setTimeout(() => {
            alert('Report deleted successfully!');
            location.reload();
        }, 1000);
    }

    function saveSchedule() {
        const reportType = document.getElementById('scheduleReportType').value;
        const frequency = document.getElementById('scheduleFrequency').value;
        const time = document.getElementById('scheduleTime').value;
        const recipients = document.getElementById('scheduleRecipients').value;
        const format = document.getElementById('scheduleFormat').value;
        
        if (!recipients) {
            alert('Please enter at least one recipient email address.');
            return;
        }
        
        alert(`New schedule created!\nReport: ${reportType}\nFrequency: ${frequency}\nTime: ${time}\nRecipients: ${recipients}\nFormat: ${format}`);
        closePopup('schedulePopup');
        
        // Reload the page or add the new schedule to the list
        setTimeout(() => {
            alert('Schedule saved successfully!');
            location.reload();
        }, 1000);
    }

    function updateSchedule() {
        const reportType = document.getElementById('editScheduleReportType').value;
        const frequency = document.getElementById('editScheduleFrequency').value;
        const time = document.getElementById('editScheduleTime').value;
        const recipients = document.getElementById('editScheduleRecipients').value;
        const format = document.getElementById('editScheduleFormat').value;
        
        if (!recipients) {
            alert('Please enter at least one recipient email address.');
            return;
        }
        
        alert(`Schedule ${currentScheduleId} updated!\nReport: ${reportType}\nFrequency: ${frequency}\nTime: ${time}\nRecipients: ${recipients}\nFormat: ${format}`);
        closePopup('editSchedulePopup');
        
        // Reload the page or update the schedule in the list
        setTimeout(() => {
            alert('Schedule updated successfully!');
            location.reload();
        }, 1000);
    }

    function deleteSchedule() {
        alert(`Deleting schedule ${currentScheduleId}...`);
        closePopup('deleteSchedulePopup');
        
        // Reload the page or remove the schedule from the list
        setTimeout(() => {
            alert('Schedule deleted successfully!');
            location.reload();
        }, 1000);
    }

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        // Set default dates for custom range if needed
        const dateRange = document.getElementById('date_range');
        if (dateRange.value === 'custom') {
            document.getElementById('customDateRange').style.display = 'block';
            
            const today = new Date();
            const oneWeekAgo = new Date();
            oneWeekAgo.setDate(today.getDate() - 7);
            
            document.getElementById('start_date').valueAsDate = oneWeekAgo;
            document.getElementById('end_date').valueAsDate = today;
        }
    });
    </script>
</body>
</html>