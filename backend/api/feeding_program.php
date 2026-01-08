<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

requireRole('nutritionist');

header('Content-Type: application/json');

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_program') {
        // Create feeding program
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        $user_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO feeding_programs (name, description, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $name, $description, $start_date, $end_date, $user_id);
        
        if ($stmt->execute()) {
            $program_id = $stmt->insert_id;
            $stmt->close();
            
            // Automatically enroll students with Severely Wasted or Wasted BMI status
            $sql = "SELECT DISTINCT s.id
                    FROM students s
                    INNER JOIN (
                        SELECT student_id, bmi_status,
                               ROW_NUMBER() OVER (PARTITION BY student_id ORDER BY measured_at DESC) as rn
                        FROM bmi_records
                        WHERE bmi_status IN ('Severely Wasted', 'Wasted')
                    ) b ON s.id = b.student_id AND b.rn = 1";
            
            $result = $conn->query($sql);
            $enrollment_date = $start_date;
            $enrolled_count = 0;
            
            if ($result && $result->num_rows > 0) {
                $insert_stmt = $conn->prepare("INSERT INTO feeding_program_beneficiaries (feeding_program_id, student_id, enrollment_date) VALUES (?, ?, ?)");
                
                while ($row = $result->fetch_assoc()) {
                    $insert_stmt->bind_param("iis", $program_id, $row['id'], $enrollment_date);
                    if ($insert_stmt->execute()) {
                        $enrolled_count++;
                    }
                }
                $insert_stmt->close();
            }
            
            // Create a report for the feeding program
            $report_title = "Feeding Program: " . $name;
            $report_description = "Feeding program report for $name. $enrolled_count students automatically enrolled based on BMI status.";
            $report_data = json_encode([
                'program_id' => $program_id,
                'program_name' => $name,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'auto_enrolled' => $enrolled_count,
                'created_date' => date('Y-m-d H:i:s')
            ]);
            $report_status = 'pending';
            $report_type = 'feeding_program';
            
            $report_stmt = $conn->prepare("INSERT INTO reports (title, report_type, description, data, status, generated_by) VALUES (?, ?, ?, ?, ?, ?)");
            $report_stmt->bind_param("sssssi", $report_title, $report_type, $report_description, $report_data, $report_status, $user_id);
            $report_stmt->execute();
            $report_stmt->close();
            
            echo json_encode([
                'success' => true, 
                'message' => "Program created successfully. $enrolled_count students with poor BMI status automatically enrolled. Report submitted for approval.", 
                'program_id' => $program_id,
                'auto_enrolled' => $enrolled_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
            $stmt->close();
        }
        
    } elseif ($action === 'add_beneficiary') {
        // Add beneficiary to program
        $program_id = $_POST['program_id'] ?? '';
        $student_id = $_POST['student_id'] ?? '';
        $enrollment_date = $_POST['enrollment_date'] ?? date('Y-m-d');
        
        $stmt = $conn->prepare("INSERT INTO feeding_program_beneficiaries (feeding_program_id, student_id, enrollment_date) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $program_id, $student_id, $enrollment_date);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Beneficiary added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
        }
        $stmt->close();
        
    } elseif ($action === 'remove_beneficiary') {
        // Remove beneficiary from program
        $beneficiary_id = $_POST['beneficiary_id'] ?? '';
        
        if (empty($beneficiary_id)) {
            echo json_encode(['success' => false, 'message' => 'Beneficiary ID is required']);
            exit;
        }
        
        // First, delete attendance records for this beneficiary
        $delete_attendance = $conn->prepare("DELETE FROM feeding_program_attendance WHERE beneficiary_id = ?");
        $delete_attendance->bind_param("i", $beneficiary_id);
        $delete_attendance->execute();
        $delete_attendance->close();
        
        // Then delete the beneficiary record
        $stmt = $conn->prepare("DELETE FROM feeding_program_beneficiaries WHERE id = ?");
        $stmt->bind_param("i", $beneficiary_id);
        
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            $stmt->close();
            
            if ($affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Student removed from program successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No beneficiary found with that ID']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
            $stmt->close();
        }
        
    } elseif ($action === 'record_attendance') {
        // Record attendance
        $beneficiary_id = $_POST['beneficiary_id'] ?? '';
        $attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');
        $present = $_POST['present'] ?? 1;
        $notes = $_POST['notes'] ?? '';
        $user_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO feeding_program_attendance (beneficiary_id, attendance_date, present, notes, recorded_by) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE present = ?, notes = ?");
        $stmt->bind_param("isissis", $beneficiary_id, $attendance_date, $present, $notes, $user_id, $present, $notes);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Attendance recorded successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
        }
        $stmt->close();
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $type = $_GET['type'] ?? 'programs';
    
    if ($type === 'programs') {
        // Get feeding programs
        $sql = "SELECT fp.*, u.name as created_by_name, 
                COUNT(DISTINCT fpb.id) as total_beneficiaries
                FROM feeding_programs fp
                LEFT JOIN users u ON fp.created_by = u.id
                LEFT JOIN feeding_program_beneficiaries fpb ON fp.id = fpb.feeding_program_id
                GROUP BY fp.id
                ORDER BY fp.created_at DESC";
        $result = $conn->query($sql);
        
        $programs = [];
        while ($row = $result->fetch_assoc()) {
            $programs[] = $row;
        }
        
        echo json_encode(['success' => true, 'programs' => $programs]);
        
    } elseif ($type === 'beneficiaries') {
        // Get beneficiaries for a program
        $program_id = $_GET['program_id'] ?? '';
        
        // First get beneficiaries with attendance
        $sql = "SELECT fpb.id as beneficiary_id, fpb.feeding_program_id, fpb.student_id, fpb.enrollment_date,
                s.id as student_table_id, s.lrn, s.first_name, s.middle_name, s.last_name, s.gender, s.age, s.grade_level,
                COUNT(fpa.id) as total_attendance,
                COALESCE(SUM(fpa.present), 0) as days_present
                FROM feeding_program_beneficiaries fpb
                JOIN students s ON fpb.student_id = s.id
                LEFT JOIN feeding_program_attendance fpa ON fpb.id = fpa.beneficiary_id
                WHERE fpb.feeding_program_id = ?
                GROUP BY fpb.id, fpb.feeding_program_id, fpb.student_id, fpb.enrollment_date,
                         s.id, s.lrn, s.first_name, s.middle_name, s.last_name, s.gender, s.age, s.grade_level
                ORDER BY s.last_name, s.first_name";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $program_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $beneficiaries = [];
        while ($row = $result->fetch_assoc()) {
            $row['attendance_rate'] = $row['total_attendance'] > 0 ? round(($row['days_present'] / $row['total_attendance']) * 100, 2) : 0;
            
            // Get latest BMI for this student (current BMI)
            $bmiStmt = $conn->prepare("SELECT bmi, bmi_status, measured_at 
                                       FROM bmi_records 
                                       WHERE student_id = ? 
                                       ORDER BY measured_at DESC 
                                       LIMIT 1");
            $bmiStmt->bind_param("i", $row['student_id']);
            $bmiStmt->execute();
            $bmiResult = $bmiStmt->get_result();
            if ($bmiRow = $bmiResult->fetch_assoc()) {
                $row['bmi'] = $bmiRow['bmi'];
                $row['bmi_status'] = $bmiRow['bmi_status'];
                $row['bmi_measured_at'] = $bmiRow['measured_at'];
            } else {
                $row['bmi'] = null;
                $row['bmi_status'] = null;
                $row['bmi_measured_at'] = null;
            }
            $bmiStmt->close();
            
            // Get BMI at enrollment date (the BMI record on or closest before enrollment date)
            $enrollmentDate = $row['enrollment_date'];
            $bmiAtEnrollmentStmt = $conn->prepare("SELECT bmi, bmi_status, measured_at 
                                                   FROM bmi_records 
                                                   WHERE student_id = ? 
                                                   AND DATE(measured_at) <= ?
                                                   ORDER BY measured_at DESC 
                                                   LIMIT 1");
            $bmiAtEnrollmentStmt->bind_param("is", $row['student_id'], $enrollmentDate);
            $bmiAtEnrollmentStmt->execute();
            $bmiAtEnrollmentResult = $bmiAtEnrollmentStmt->get_result();
            if ($bmiAtEnrollmentRow = $bmiAtEnrollmentResult->fetch_assoc()) {
                $row['bmi_at_enrollment'] = $bmiAtEnrollmentRow['bmi'];
                $row['bmi_status_at_enrollment'] = $bmiAtEnrollmentRow['bmi_status'];
                $row['bmi_measured_at_enrollment'] = $bmiAtEnrollmentRow['measured_at'];
            } else {
                $row['bmi_at_enrollment'] = null;
                $row['bmi_status_at_enrollment'] = null;
                $row['bmi_measured_at_enrollment'] = null;
            }
            $bmiAtEnrollmentStmt->close();
            
            $beneficiaries[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'beneficiaries' => $beneficiaries]);
        
    } elseif ($type === 'attendance') {
        // Get attendance records
        $program_id = $_GET['program_id'] ?? '';
        $date = $_GET['date'] ?? date('Y-m-d');
        
        $sql = "SELECT fpa.*, fpb.student_id, s.first_name, s.last_name, s.lrn
                FROM feeding_program_attendance fpa
                JOIN feeding_program_beneficiaries fpb ON fpa.beneficiary_id = fpb.id
                JOIN students s ON fpb.student_id = s.id
                WHERE fpb.feeding_program_id = ? AND fpa.attendance_date = ?
                ORDER BY s.last_name, s.first_name";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $program_id, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $attendance = [];
        while ($row = $result->fetch_assoc()) {
            $attendance[] = $row;
        }
        
        echo json_encode(['success' => true, 'attendance' => $attendance]);
        
    } elseif ($type === 'eligible_students') {
        // Get students with Severely Wasted or Wasted BMI status who are not yet in the program
        $program_id = $_GET['program_id'] ?? '';
        
        $sql = "SELECT DISTINCT s.*, b.bmi, b.bmi_status, b.measured_at
                FROM students s
                INNER JOIN (
                    SELECT student_id, bmi, bmi_status, measured_at,
                           ROW_NUMBER() OVER (PARTITION BY student_id ORDER BY measured_at DESC) as rn
                    FROM bmi_records
                    WHERE bmi_status IN ('Severely Wasted', 'Wasted')
                ) b ON s.id = b.student_id AND b.rn = 1
                WHERE NOT EXISTS (
                    SELECT 1 FROM feeding_program_beneficiaries fpb
                    WHERE fpb.student_id = s.id AND fpb.feeding_program_id = ?
                )
                ORDER BY 
                    CASE b.bmi_status 
                        WHEN 'Severely Wasted' THEN 1 
                        WHEN 'Wasted' THEN 2 
                    END,
                    s.last_name, s.first_name";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $program_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $eligible_students = [];
        while ($row = $result->fetch_assoc()) {
            $eligible_students[] = $row;
        }
        
        echo json_encode(['success' => true, 'eligible_students' => $eligible_students]);
        
    } elseif ($type === 'all_enrolled_students') {
        // Get all student IDs enrolled in any feeding program
        $sql = "SELECT DISTINCT student_id 
                FROM feeding_program_beneficiaries";
        $result = $conn->query($sql);
        
        $enrolled_student_ids = [];
        while ($row = $result->fetch_assoc()) {
            $enrolled_student_ids[] = intval($row['student_id']);
        }
        
        echo json_encode(['success' => true, 'enrolled_student_ids' => $enrolled_student_ids]);
    }
}

$conn->close();
?>
