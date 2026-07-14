<?php
class BookAppointment {
    private $conn;
    private $patient_id;

    public function __construct($conn, $patient_id) {
        $this->conn = $conn;
        $this->patient_id = $patient_id;
    }

    // Funksioni për të shtuar një appointment tek tabela ekzistuese 'appointment'
    public function create($doctor_id, $appointment_date) {
        $stmt = $this->conn->prepare(
            "INSERT INTO appointment (patient_id, doctor_id, appointment_date) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iis", $this->patient_id, $doctor_id, $appointment_date);
        return $stmt->execute();
    }

    // Merr të gjitha appointments e pacientit
    public function getAppointments() {
        $sql = "
            SELECT 
                appointment.id AS app_id,
                appointment.appointment_date,
                appointment.status,
                doctors.name AS doctor_name,
                COALESCE(GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', '), doctors.specialty) AS specialty
            FROM appointment
            INNER JOIN doctors ON appointment.doctor_id = doctors.id
            LEFT JOIN doctor_specializations ds ON ds.doctor_id = doctors.id
            LEFT JOIN specializations s ON s.id = ds.specialization_id
            WHERE appointment.patient_id = ?
            GROUP BY appointment.id, appointment.appointment_date, appointment.status, doctors.name, doctors.specialty
            ORDER BY appointment.appointment_date ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->patient_id);
        $stmt->execute();
        return $stmt->get_result();
    }
}
?>
