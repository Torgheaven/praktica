<?php
class Booking {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function isAvailable($hallId, $start, $end, $excludeBookingId = null) {
        $sql = "SELECT id FROM schedules 
                WHERE hall_id = :hall_id 
                AND (start_time < :end AND end_time > :start)";
        $params = [
            ':hall_id' => $hallId, 
            ':start' => $start, 
            ':end' => $end
        ];
        if ($excludeBookingId) {
            $sql .= " AND booking_id != :bid";
            $params[':bid'] = $excludeBookingId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() === false;
    }

    public function calculatePrice($hallId, $startDatetime, $durationHours, $services = [], $promocode = null) {

        $stmt = $this->pdo->prepare("SELECT price_per_hour FROM halls WHERE id = ?");
        $stmt->execute([$hallId]);
        $basePrice = (float)$stmt->fetchColumn();
        

        $dayOfWeek = date('N', strtotime($startDatetime)); 
        $isWeekend = ($dayOfWeek >= 6);
        $hourPrice = $isWeekend ? $basePrice * 1.2 : $basePrice;

        $servicesPrice = 0;
        if (!empty($services)) {
            $inQuery = implode(',', array_fill(0, count($services), '?'));
            $stmt = $this->pdo->prepare("SELECT SUM(price) FROM services WHERE id IN ($inQuery)");
            $stmt->execute($services);
            $servicesPrice = (float)$stmt->fetchColumn();
        }

        $total = ($hourPrice * $durationHours) + $servicesPrice;

        if ($promocode) {
            if ($promocode['discount_type'] === 'percent') {
                $total -= $total * ($promocode['discount_value'] / 100);
            } else {
                $total -= $promocode['discount_value'];
            }
        }

        return max(0, $total);
    }
}