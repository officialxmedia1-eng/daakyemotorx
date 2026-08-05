<?php
require_once __DIR__ . '/db.php';

$status = $_GET['status'] ?? '';
$message = $_GET['message'] ?? '';
$action = $_GET['action'] ?? '';

$vehicles = $pdo->query('SELECT * FROM vehicles ORDER BY id')->fetchAll();
$payments = $pdo->query(
    'SELECT p.amount, p.payment_date, p.method, p.reference, b.id AS booking_id
     FROM payments p
     JOIN bookings b ON p.booking_id = b.id
     ORDER BY p.payment_date DESC
     LIMIT 8'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daakyehene Motors</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="page-shell">
    <header class="site-header">
      <div class="brand">
        <span class="brand-mark">DM</span>
        <div>
          <h1>Daakyehene Motors</h1>
          <p>Premium vehicle rentals with seamless booking and support.</p>
        </div>
      </div>

      <nav class="site-nav">
        <a href="#inventory">Inventory</a>
        <a href="#register">Register</a>
        <a href="#booking">Booking</a>
        <a href="#return">Return</a>
        <a href="#payments">Payments</a>
        <a href="#availability">Availability</a>
      </nav>
    </header>

    <?php if ($message !== ''): ?>
      <div class="message <?= $status === 'success' ? 'message-success' : 'message-error' ?>">
        <?= h($message) ?>
      </div>
    <?php endif; ?>

    <section class="hero">
      <div>
        <p class="eyebrow">Drive the future today</p>
        <h2>Reliable cars, transparent pricing, effortless rentals.</h2>
        <p>Browse our inventory, register quickly, and manage bookings in one beautiful dashboard.</p>
        <a class="button button-primary" href="#inventory">View Inventory</a>
      </div>
      <div class="hero-panel">
        <div class="stat-card">
          <span><?= count($vehicles) ?></span>
          <p>Available vehicles</p>
        </div>
        <div class="stat-card">
          <span>4.9/5</span>
          <p>Customer satisfaction</p>
        </div>
      </div>
    </section>

    <main class="content-grid">
      <section id="inventory" class="panel">
        <div class="panel-header">
          <h2>Vehicle Inventory</h2>
          <p>Choose your ideal ride from our latest models.</p>
        </div>
        <div class="vehicle-list">
          <?php foreach ($vehicles as $vehicle): ?>
            <article class="vehicle-card">
              <h3><?= h($vehicle['name']) ?></h3>
              <p><?= h($vehicle['model_year']) ?> • <?= h($vehicle['transmission']) ?></p>
              <p class="price">GHS<?= number_format($vehicle['rate_per_day'], 2) ?><span>/ day</span></p>
              <p class="status <?= $vehicle['status'] ?>"><?= h(ucfirst($vehicle['status'])) ?></p>
              <button class="button button-secondary" type="button" onclick="document.getElementById('booking-vehicle').value='<?= h($vehicle['id']) ?>'; document.getElementById('booking').scrollIntoView({behavior:'smooth'});">Book Now</button>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section id="register" class="panel">
        <div class="panel-header">
          <h2>Customer Registration</h2>
          <p>Register once and book with confidence.</p>
        </div>
        <form method="post" action="process.php">
          <input type="hidden" name="action" value="register">
          <label>Name</label>
          <input type="text" name="full_name" placeholder="Enter full name" required>
          <label>Email</label>
          <input type="email" name="email" placeholder="you@example.com" required>
          <label>License Number</label>
          <input type="text" name="license_number" placeholder="AB1234567" required>
          <label>Phone (optional)</label>
          <input type="tel" name="phone" placeholder="+233...">
          <button type="submit" class="button button-primary">Register</button>
        </form>
      </section>

      <section id="booking" class="panel">
        <div class="panel-header">
          <h2>Booking</h2>
          <p>Reserve a vehicle for the dates you need.</p>
        </div>
        <form method="post" action="process.php">
          <input type="hidden" name="action" value="booking">
          <label>Customer Email</label>
          <input type="email" name="customer_email" placeholder="you@example.com" required>
          <label>Vehicle</label>
          <select id="booking-vehicle" name="vehicle_id" required>
            <option value="">Select a vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
              <option value="<?= h($vehicle['id']) ?>"><?= h($vehicle['name']) ?> — GHS<?= number_format($vehicle['rate_per_day'], 2) ?>/day</option>
            <?php endforeach; ?>
          </select>
          <label>Start Date</label>
          <input type="date" name="start_date" required>
          <label>End Date</label>
          <input type="date" name="end_date" required>
          <button type="submit" class="button button-primary">Book Vehicle</button>
        </form>
      </section>

      <!-- Verify OTP section removed -->

      <section id="return" class="panel">
        <div class="panel-header">
          <h2>Return Tracking</h2>
          <p>Submit return details quickly and accurately.</p>
        </div>
        <form method="post" action="process.php">
          <input type="hidden" name="action" value="return">
          <label>Booking ID</label>
          <input type="text" name="booking_id" placeholder="Enter booking ID" required>
          <label>Return Date</label>
          <input type="date" name="return_date" required>
          <label>Mileage</label>
          <input type="number" name="mileage" placeholder="Kilometers driven">
          <label>Fuel Level</label>
          <input type="text" name="fuel_level" placeholder="e.g. 75%">
          <button type="submit" class="button button-primary">Submit Return</button>
        </form>
      </section>

      <section id="payments" class="panel">
        <div class="panel-header">
          <h2>Payment History</h2>
          <p>Track your completed payments at a glance.</p>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Booking ID</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Method</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($payments) === 0): ?>
                <tr>
                  <td colspan="4">No payments recorded yet.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($payments as $payment): ?>
                  <tr>
                    <td><?= h($payment['booking_id']) ?></td>
                    <td>GHS<?= number_format($payment['amount'], 2) ?></td>
                    <td><?= h($payment['payment_date']) ?></td>
                    <td><?= h($payment['method']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section id="availability" class="panel">
        <div class="panel-header">
          <h2>Check Availability</h2>
          <p>Confirm vehicle availability before booking.</p>
        </div>
        <form method="post" action="process.php">
          <input type="hidden" name="action" value="availability">
          <label>Vehicle</label>
          <select name="vehicle_id" required>
            <option value="">Select a vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
              <option value="<?= h($vehicle['id']) ?>"><?= h($vehicle['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <label>Date</label>
          <input type="date" name="date" required>
          <button type="submit" class="button button-primary">Check</button>
        </form>
      </section>
    </main>

    <footer class="site-footer">
      <p>&copy; 2026 Daakyehene Motors. NUMBER1 CAR DEALER IN KUMASI.</p>
    </footer>
  </div>

  <!-- availability popup removed -->

  <script>
  </script>
</body>
</html>
