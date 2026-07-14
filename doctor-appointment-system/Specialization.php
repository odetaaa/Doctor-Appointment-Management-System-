<?php
class Specialization {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        return $this->conn->query("SELECT id, name FROM specializations ORDER BY name ASC");
    }

    public function getForDoctor(int $doctor_id): array {
        $stmt = $this->conn->prepare("
            SELECT specialization_id 
            FROM doctor_specializations 
            WHERE doctor_id=?
        ");
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $res = $stmt->get_result();

        $ids = [];
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int)$row['specialization_id'];
        }
        return $ids;
    }

    public function setForDoctor(int $doctor_id, array $spec_ids): void {
        // Pastro input
        $clean = [];
        foreach ($spec_ids as $id) {
            $id = (int)$id;
            if ($id > 0) $clean[] = $id;
        }
        $clean = array_values(array_unique($clean));

        $this->conn->begin_transaction();
        try {
            $del = $this->conn->prepare("DELETE FROM doctor_specializations WHERE doctor_id=?");
            $del->bind_param("i", $doctor_id);
            $del->execute();

            if (!empty($clean)) {
                $ins = $this->conn->prepare("
                    INSERT INTO doctor_specializations (doctor_id, specialization_id) 
                    VALUES (?, ?)
                ");
                foreach ($clean as $sid) {
                    $ins->bind_param("ii", $doctor_id, $sid);
                    $ins->execute();
                }
            }

            $this->conn->commit();
        } catch (\Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
