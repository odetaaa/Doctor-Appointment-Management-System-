<?php
class DeleteAppointment {
    private $conn;
    private $doctor_id;

    public function __construct($conn, $doctor_id) {
        $this->conn = $conn;
        $this->doctor_id = $doctor_id;
    }

    public function deleteById($appointment_id) {
        $stmt = $this->conn->prepare(
            "DELETE FROM appointment WHERE id = ? AND doctor_id = ?"
        );
        $stmt->bind_param("ii", $appointment_id, $this->doctor_id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }
}
?>
