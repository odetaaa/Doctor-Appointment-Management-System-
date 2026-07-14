<?php
class AddAppointment {
    private $conn;
    private $doctor_id;

    public function __construct($conn, $doctor_id) {
        $this->conn = $conn;
        $this->doctor_id = $doctor_id;
    }

    public function getPatients() {
        $res = $this->conn->query("SELECT id, full_name, email FROM patient ORDER BY full_name ASC");
        return $res;
    }

    public function create($patient_id, $appointment_date, $status='pending') {
        $stmt = $this->conn->prepare("INSERT INTO appointment (patient_id, doctor_id, appointment_date, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $patient_id, $this->doctor_id, $appointment_date, $status);
        return $stmt->execute();
    }
}
?>