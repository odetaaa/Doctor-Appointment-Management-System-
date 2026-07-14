<?php
require_once "../doctor/DeleteAppointment.php"; // përdor klasën ekzistuese për fshirje

class AppointmentPatient {
    private $conn;
    private $patient_id;

    public function __construct($conn, $patient_id) {
        $this->conn = $conn;
        $this->patient_id = $patient_id;
    }

    // ===== 1. Shiko të gjitha appointment-et e pacientit =====
    public function getAll() {
        $stmt = $this->conn->prepare(
            "SELECT a.id, a.appointment_date, a.status, d.name AS doctor_name, d.specialty
             FROM appointment a
             INNER JOIN doctors d ON a.doctor_id = d.id
             WHERE a.patient_id = ?
             ORDER BY a.appointment_date ASC"
        );
        $stmt->bind_param("i", $this->patient_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    // ===== 2. Shto një appointment të ri =====
    public function add($doctor_id, $appointment_date) {
        $stmt = $this->conn->prepare(
            "INSERT INTO appointment (patient_id, doctor_id, appointment_date) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iis", $this->patient_id, $doctor_id, $appointment_date);
        return $stmt->execute();
    }

    // ===== 3. Fshi një appointment =====
    public function delete($appointment_id) {
        $deleter = new DeleteAppointment($this->conn, $this->patient_id); // përdor DeleteAppointment
        return $deleter->deleteById($appointment_id);
    }
}
?>
