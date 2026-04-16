<?php
// includes/delivery_time.php
// Predict estimated delivery date based on service type + city distance

function getDeliveryDays($service_type, $sender_city, $receiver_city) {
    $base = ['standard' => 4, 'express' => 2, 'overnight' => 1];
    $days = $base[$service_type] ?? 4;

    // Same city = 1 day less
    if ($sender_city && $receiver_city && strtolower(trim($sender_city)) === strtolower(trim($receiver_city))) {
        $days = max(1, $days - 1);
    }

    // Far city pairs = 1 day extra for standard
    $far_pairs = [
        ['karachi','peshawar'], ['karachi','gilgit'], ['karachi','muzaffarabad'],
        ['quetta','lahore'],    ['quetta','islamabad'], ['quetta','peshawar'],
    ];
    if ($service_type === 'standard' && $sender_city && $receiver_city) {
        $sc = strtolower(trim($sender_city));
        $rc = strtolower(trim($receiver_city));
        foreach ($far_pairs as $pair) {
            if (in_array($sc, $pair) && in_array($rc, $pair)) {
                $days += 1;
                break;
            }
        }
    }
    return $days;
}

function getEstimatedDelivery($service_type, $sender_city, $receiver_city, $from_date = null) {
    $days = getDeliveryDays($service_type, $sender_city, $receiver_city);
    $base = $from_date ? strtotime($from_date) : time();
    // Skip Sundays
    $count = 0;
    $ts = $base;
    while ($count < $days) {
        $ts += 86400;
        if (date('N', $ts) != 7) $count++; // 7 = Sunday
    }
    return date('Y-m-d', $ts);
}

function getETALabel($service_type, $sender_city, $receiver_city) {
    $days = getDeliveryDays($service_type, $sender_city, $receiver_city);
    $eta  = getEstimatedDelivery($service_type, $sender_city, $receiver_city);
    return [
        'days' => $days,
        'date' => $eta,
        'label' => date('d M Y', strtotime($eta)),
    ];
}
