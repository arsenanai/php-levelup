<?php
declare(strict_types=1);

$payments = [1, 2, 3, 4, '1', false];

foreach ($payments as $payment) {
    switch ($payment) {
        case 1:
            echo "Paid";
            break;
        case 2:
            echo "Pending";
            break;
        case 3:
            echo "Failed";
            break;
        default:
            echo "Fallback: ";
            echo "Unknown status";
            break;
    }
    echo " vs ";
    echo match ($payment) {
        1 => "Paid",
        2 => "Pending",
        3 => "Failed",
        1 > 2 => "Impossible case",
        default => "Just unknown status",
    };
    echo PHP_EOL;
}
