<?php
require_once __DIR__ . '/db.php';

function redirect(string $status, string $message, ?string $action = null): void
{
    $query = ['status' => $status, 'message' => $message];
    if ($action !== null) {
        $query['action'] = $action;
    }
    header('Location: index.php?' . http_build_query($query));
    exit;
}



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('error', 'Invalid request method.');
}

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $license = trim($_POST['license_number'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($fullName === '' || $email === '' || $license === '') {
        redirect('error', 'Please complete all required registration fields.');
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO customers (full_name, email, license_number, phone) VALUES (:name, :email, :license, :phone)');
        $stmt->execute([
            ':name' => $fullName,
            ':email' => $email,
            ':license' => $license,
            ':phone' => $phone !== '' ? $phone : null,
        ]);

        redirect('success', 'Customer registered successfully. You can now book a vehicle.', 'register');
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            redirect('error', 'Email or license number already exists.');
        }

        redirect('error', 'Unable to register customer.');
    }
}

if ($action === 'booking') {
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $vehicleId = trim($_POST['vehicle_id'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');

    if ($customerEmail === '' || $vehicleId === '' || $startDate === '' || $endDate === '') {
        redirect('error', 'Please complete all booking fields.');
    }

    if ($startDate > $endDate) {
        redirect('error', 'Start date must be before end date.');
    }

    $customer = $pdo->prepare('SELECT id FROM customers WHERE email = :email');
    $customer->execute([':email' => $customerEmail]);
    $customer = $customer->fetch();

    if (!$customer) {
        redirect('error', 'Customer not found. Please register first.');
    }

    $vehicle = $pdo->prepare('SELECT id, rate_per_day FROM vehicles WHERE id = :id');
    $vehicle->execute([':id' => $vehicleId]);
    $vehicle = $vehicle->fetch();

    if (!$vehicle) {
        redirect('error', 'Selected vehicle does not exist.');
    }

    $check = $pdo->prepare(
        'SELECT COUNT(*) FROM bookings WHERE vehicle_id = :vehicle_id AND status != "cancelled" AND NOT (end_date < :start_date OR start_date > :end_date)'
    );
    $check->execute([
        ':vehicle_id' => $vehicleId,
        ':start_date' => $startDate,
        ':end_date' => $endDate,
    ]);

    if ($check->fetchColumn() > 0) {
        redirect('error', 'The vehicle is already booked for the selected dates.');
    }

    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $days = (int)$start->diff($end)->format('%a') + 1;
    $totalAmount = $days * (float)$vehicle['rate_per_day'];

    $stmt = $pdo->prepare('INSERT INTO bookings (customer_id, vehicle_id, start_date, end_date, total_amount, status) VALUES (:customer_id, :vehicle_id, :start_date, :end_date, :total_amount, "confirmed")');
    $stmt->execute([
        ':customer_id' => $customer['id'],
        ':vehicle_id' => $vehicleId,
        ':start_date' => $startDate,
        ':end_date' => $endDate,
        ':total_amount' => $totalAmount,
    ]);

    redirect('success', 'Booking confirmed for ' . $days . ' days. Total: GHS' . number_format($totalAmount, 2));
}

if ($action === 'return') {
    $bookingId = trim($_POST['booking_id'] ?? '');
    $returnDate = trim($_POST['return_date'] ?? '');
    $mileage = trim($_POST['mileage'] ?? null);
    $fuelLevel = trim($_POST['fuel_level'] ?? '');

    if ($bookingId === '' || $returnDate === '') {
        redirect('error', 'Please provide booking ID and return date.');
    }

    $bookingStmt = $pdo->prepare('SELECT id, status FROM bookings WHERE id = :id');
    $bookingStmt->execute([':id' => $bookingId]);
    $booking = $bookingStmt->fetch();

    if (!$booking) {
        redirect('error', 'Booking ID not found.');
    }

    $returnCheck = $pdo->prepare('SELECT id FROM returns WHERE booking_id = :booking_id');
    $returnCheck->execute([':booking_id' => $bookingId]);
    if ($returnCheck->fetch()) {
        redirect('error', 'This booking has already been returned.');
    }

    $stmt = $pdo->prepare('INSERT INTO returns (booking_id, return_date, mileage, fuel_level) VALUES (:booking_id, :return_date, :mileage, :fuel_level)');
    $stmt->execute([
        ':booking_id' => $bookingId,
        ':return_date' => $returnDate,
        ':mileage' => $mileage !== '' ? $mileage : null,
        ':fuel_level' => $fuelLevel !== '' ? $fuelLevel : null,
    ]);

    if ($booking['status'] !== 'completed') {
        $update = $pdo->prepare('UPDATE bookings SET status = "completed" WHERE id = :id');
        $update->execute([':id' => $bookingId]);
    }

    redirect('success', 'Return recorded successfully. Booking status updated to completed.');
}

if ($action === 'availability') {
    $vehicleId = trim($_POST['vehicle_id'] ?? '');
    $checkDate = trim($_POST['date'] ?? '');

    if ($vehicleId === '' || $checkDate === '') {
        redirect('error', 'Please select a vehicle and date.');
    }

    $check = $pdo->prepare(
        'SELECT COUNT(*) FROM bookings WHERE vehicle_id = :vehicle_id AND status != "cancelled" AND :check_date BETWEEN start_date AND end_date'
    );
    $check->execute([
        ':vehicle_id' => $vehicleId,
        ':check_date' => $checkDate,
    ]);

    $isAvailable = $check->fetchColumn() === 0;
    redirect('success', $isAvailable ? 'The vehicle is available on the selected date.' : 'The vehicle is booked on the selected date.', 'availability');
}



redirect('error', 'Unknown action.');
