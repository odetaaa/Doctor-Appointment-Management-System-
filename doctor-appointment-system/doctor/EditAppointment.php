<?php
class EditAppointment {
    private $conn;
    private $doctor_id;

    public function __construct($conn, $doctor_id) {
        $this->conn = $conn;
        $this->doctor_id = $doctor_id;
    }

    // Merr të gjitha appointments e doktorit
    public function getAppointments() {
        $sql = "
            SELECT 
                appointment.id AS app_id,
                appointment.appointment_date,
                appointment.status,
                patient.full_name AS patient_name,
                patient.email AS patient_email
            FROM appointment
            INNER JOIN patient ON appointment.patient_id = patient.id
            WHERE appointment.doctor_id = ?
            ORDER BY appointment.appointment_date ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->doctor_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Edito një appointment
    public function update($app_id, $new_date, $new_status) {
        $stmt = $this->conn->prepare("
            UPDATE appointment 
            SET appointment_date=?, status=? 
            WHERE id=? AND doctor_id=?
        ");
        $stmt->bind_param("ssii", $new_date, $new_status, $app_id, $this->doctor_id);
        return $stmt->execute();
    }
}
