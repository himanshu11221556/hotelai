<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Get available rooms
$availableRooms = $pdo->query("SELECT * FROM rooms WHERE status = 'available' ORDER BY room_number")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = (int)$_POST['room_id'];
    $guest_name = trim($_POST['guest_name']);
    $guest_email = trim($_POST['guest_email']);
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $adults = (int)$_POST['adults'];
    $children = (int)$_POST['children'];
    
    // Validate inputs
    $errors = [];
    if (empty($room_id)) $errors[] = 'Room is required';
    if (empty($guest_name)) $errors[] = 'Guest name is required';
    if (!filter_var($guest_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if (empty($check_in) || empty($check_out)) $errors[] = 'Dates are required';
    if (strtotime($check_in) >= strtotime($check_out)) $errors[] = 'Check-out must be after check-in';
    if ($adults <= 0) $errors[] = 'At least one adult required';

    if (empty($errors)) {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Create reservation
            $stmt = $pdo->prepare("INSERT INTO reservations (room_id, user_id, guest_name, guest_email, check_in, check_out, adults, children, status) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $success = $stmt->execute([$room_id, $_SESSION['user_id'] ?? null, $guest_name, $guest_email, $check_in, $check_out, $adults, $children]);
            
            if ($success) {
                // Update room status
                $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?")->execute([$room_id]);
                
                $pdo->commit();
                $_SESSION['success'] = 'Booking request submitted successfully! Our staff will review and confirm your reservation shortly.';
                header("Location: book.php");
                exit();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HotelAI - Book a Room</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .datepicker { z-index: 10000 !important; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="container py-4">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h2>Book a Room</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="bookingForm">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="check_in" class="form-label">Check-in Date</label>
                                    <input type="date" name="check_in" id="check_in" class="form-control datepicker" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="check_out" class="form-label">Check-out Date</label>
                                    <input type="date" name="check_out" id="check_out" class="form-control datepicker" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="room_id" class="form-label">Room Type</label>
                                    <select name="room_id" id="room_id" class="form-select" required>
                                        <option value="">Select Room</option>
                                        <?php foreach ($availableRooms as $room): ?>
                                            <option value="<?= $room['id'] ?>" data-price="<?= $room['price'] ?>">
                                                <?= htmlspecialchars($room['room_type']) ?> - $<?= number_format($room['price'], 2) ?>/night
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Total Price</label>
                                    <div class="form-control" id="totalPrice">$0.00</div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="guest_name" class="form-label">Guest Name</label>
                                    <input type="text" name="guest_name" id="guest_name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="guest_email" class="form-label">Guest Email</label>
                                    <input type="email" name="guest_email" id="guest_email" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="adults" class="form-label">Adults</label>
                                    <input type="number" name="adults" id="adults" class="form-control" min="1" value="1" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="children" class="form-label">Children</label>
                                    <input type="number" name="children" id="children" class="form-control" min="0" value="0">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Booking Request</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Room Information</h5>
                    </div>
                    <div class="card-body">
                        <div id="roomInfo">
                            <p class="text-muted">Select a room to see details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script>
        // Initialize date pickers with enhanced configuration
        flatpickr('#check_in', {
            minDate: 'today',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'F j, Y',
            disableMobile: false,
            onChange: function(selectedDates, dateStr, instance) {
                // Update check-out min date when check-in is selected
                const checkOutPicker = document.querySelector('#check_out')._flatpickr;
                if (selectedDates[0]) {
                    checkOutPicker.set('minDate', selectedDates[0]);
                }
                calculateTotal();
            }
        });

        flatpickr('#check_out', {
            minDate: 'today',
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'F j, Y',
            disableMobile: false,
            onChange: function() {
                calculateTotal();
            }
        });
        
        // Calculate total price
        function calculateTotal() {
            const roomSelect = document.getElementById('room_id');
            const checkIn = document.getElementById('check_in');
            const checkOut = document.getElementById('check_out');
            const totalPrice = document.getElementById('totalPrice');
            
            if (roomSelect.value && checkIn.value && checkOut.value) {
                const price = parseFloat(roomSelect.options[roomSelect.selectedIndex].dataset.price);
                const nights = Math.ceil((new Date(checkOut.value) - new Date(checkIn.value)) / (1000 * 60 * 60 * 24));
                const total = price * nights;
                totalPrice.textContent = `$${total.toFixed(2)}`;
            } else {
                totalPrice.textContent = '$0.00';
            }
        }
        
        // Update room information
        function updateRoomInfo() {
            const roomSelect = document.getElementById('room_id');
            const roomInfo = document.getElementById('roomInfo');
            
            if (roomSelect.value) {
                const option = roomSelect.options[roomSelect.selectedIndex];
                roomInfo.innerHTML = `
                    <h6>${option.textContent}</h6>
                    <p class="mb-0">Price per night: $${parseFloat(option.dataset.price).toFixed(2)}</p>
                `;
            } else {
                roomInfo.innerHTML = '<p class="text-muted">Select a room to see details</p>';
            }
        }
        
        // Add event listeners
        document.getElementById('room_id').addEventListener('change', () => {
            calculateTotal();
            updateRoomInfo();
        });
    </script>
</body>
</html> 