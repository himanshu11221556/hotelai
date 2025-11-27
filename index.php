<?php
// index.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

// Debug session information
error_log("Session data: " . print_r($_SESSION, true));
error_log("API Key: " . ($_SESSION['api_key'] ?? 'not set'));

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get room statistics
$roomStats = $pdo->query("SELECT status, COUNT(*) as count FROM rooms GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);

// Get recent reservations
$reservations = $pdo->query("SELECT r.*, rm.room_number, rm.room_type 
                            FROM reservations r 
                            JOIN rooms rm ON r.room_id = rm.id 
                            ORDER BY r.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HotelAI - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .chat-container {
            height: 500px;
            display: flex;
            flex-direction: column;
        }

        .chat-messages {
            flex-grow: 1;
            overflow-y: auto;
            padding: 1rem;
            background-color: #f8f9fa;
        }

        .message {
            margin-bottom: 1rem;
            max-width: 80%;
        }

        .bot-message {
            margin-right: auto;
        }

        .user-message {
            margin-left: auto;
        }

        .message-content {
            background: white;
            padding: 1rem;
            border-radius: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .user-message .message-content {
            background: #0d6efd;
            color: white;
        }

        .message-header {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }

        .message-info {
            flex-grow: 1;
        }

        .message-time {
            font-size: 0.75rem;
            color: #6c757d;
        }

        .user-message .message-time {
            color: rgba(255,255,255,0.8);
        }

        .message-text {
            line-height: 1.5;
        }

        .typing-indicator {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: white;
            border-radius: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            max-width: 80%;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            background: #0d6efd;
            border-radius: 50%;
            margin-right: 4px;
            animation: typing 1s infinite ease-in-out;
        }

        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typing {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .chat-input-area {
            background: white;
        }

        #userInput {
            border-radius: 20px;
            padding: 0.75rem 1.25rem;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        #userInput:focus {
            box-shadow: 0 0 0 0.25rem rgba(13,110,253,0.25);
            border-color: #86b7fe;
        }

        #chatForm button {
            border-radius: 20px;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        #chatForm button:hover {
            transform: scale(1.05);
        }

        /* Custom scrollbar for chat messages */
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 3px;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body class="dashboard-page">
    <?php include 'includes/header.php'; ?>
    
    <main class="container py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($user['full_name'] ?? $user['username']) ?>&background=random" 
                             class="rounded-circle mb-3" width="100" height="100">
                        <h5><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></h5>
                        <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'manager' ? 'warning' : 'primary') ?>">
                            <?= ucfirst($user['role']) ?>
                        </span>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h6>Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <a href="book.php" class="btn btn-success btn-sm w-100 mb-2">
                            <i class="fas fa-bed"></i> Book a Room
                        </a>
                        <?php if (isManager()): ?>
                            <a href="admin/reservations.php?action=create" class="btn btn-primary btn-sm w-100 mb-2">
                                <i class="fas fa-plus"></i> New Reservation
                            </a>
                            <a href="admin/rooms.php" class="btn btn-info btn-sm w-100 mb-2">
                                <i class="fas fa-door-open"></i> Manage Rooms
                            </a>
                        <?php endif; ?>
                        <?php if (isAdmin()): ?>
                            <a href="admin/staff.php" class="btn btn-warning btn-sm w-100 mb-2">
                                <i class="fas fa-users"></i> Manage Staff
                            </a>
                        <?php endif; ?>
                        <a href="profile.php" class="btn btn-secondary btn-sm w-100 mb-2">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="logout.php" class="btn btn-danger btn-sm w-100">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h6>Room Status</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($roomStats as $stat): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?= ucfirst($stat['status']) ?></span>
                                <span class="badge bg-<?= $stat['status'] === 'available' ? 'success' : ($stat['status'] === 'occupied' ? 'danger' : 'warning') ?>">
                                    <?= $stat['count'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Recent Reservations</h5>
                        <a href="admin/reservations.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Room</th>
                                        <th>Guest</th>
                                        <th>Dates</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservations as $res): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($res['room_number']) ?> (<?= htmlspecialchars($res['room_type']) ?>)</td>
                                            <td><?= htmlspecialchars($res['guest_name']) ?></td>
                                            <td><?= date('M j', strtotime($res['check_in'])) ?> - <?= date('M j', strtotime($res['check_out'])) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $res['status'] === 'confirmed' ? 'success' : ($res['status'] === 'cancelled' ? 'danger' : 'warning') ?>">
                                                    <?= ucfirst($res['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="admin/reservations.php?action=view&id=<?= $res['id'] ?>" class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-robot me-2"></i>HotelAI Assistant
                        </h5>
                        <span class="badge bg-light text-primary">Online</span>
                    </div>
                    <div class="card-body chat-container p-0">
                        <div class="chat-messages" id="chatMessages">
                            <div class="bot-message message">
                                <div class="message-content">
                                    <div class="message-header">
                                        <img src="https://ui-avatars.com/api/?name=HotelAI&background=0D6EFD&color=fff" 
                                             class="avatar" alt="HotelAI">
                                        <div class="message-info">
                                            <div class="font-bold">HotelAI</div>
                                            <div class="message-time">Just now</div>
                                        </div>
                                    </div>
                                    <div class="message-text">
                                        Hello <?= htmlspecialchars($user['full_name'] ?? $user['username']) ?>! How can I assist you with your hotel management today?
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="chat-input-area p-3 border-top">
                            <form id="chatForm" class="d-flex gap-2">
                                <input type="text" id="userInput" 
                                       class="form-control" 
                                       placeholder="Type your message here..." 
                                       autocomplete="off">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Chatbot functionality
        const chatForm = document.getElementById('chatForm');
        const userInput = document.getElementById('userInput');
        const chatMessages = document.getElementById('chatMessages');
        let isProcessing = false;
        let currentRequest = null;
        let messageQueue = [];
        let processingQueue = false;
        let lastProcessedMessage = '';
        let lastProcessedTime = 0;
        
        // Function to process the message queue
        function processMessageQueue() {
            if (processingQueue || messageQueue.length === 0) {
                return;
            }
            
            processingQueue = true;
            const message = messageQueue.shift();
            
            // Check if this is a duplicate of the last processed message within 3 seconds
            const currentTime = Date.now();
            if (message === lastProcessedMessage && currentTime - lastProcessedTime < 3000) {
                processingQueue = false;
                processMessageQueue(); // Process next message if any
                return;
            }
            
            // Update last processed message
            lastProcessedMessage = message;
            lastProcessedTime = currentTime;
            
            // Show typing indicator
            showTypingIndicator();
            
            // Determine response type based on message
            const lowerMessage = message.toLowerCase();
            
            // Handle different types of queries
            if (lowerMessage.includes('availability') || lowerMessage.includes('room')) {
                // Room availability query
                fetchRoomAvailability()
                    .then(response => {
                        addMessage(response, 'bot');
                        processingQueue = false;
                        processMessageQueue(); // Process next message if any
                    });
            } 
            else if (lowerMessage.includes('reservation') || lowerMessage.includes('booking')) {
                // Booking query
                removeTypingIndicator();
                addMessage("You can book a room by clicking the 'Book a Room' button in the Quick Actions section. I'll help you find the perfect room for your stay!", 'bot');
                processingQueue = false;
                processMessageQueue(); // Process next message if any
            }
            else if (lowerMessage.includes('check-in') || lowerMessage.includes('arrival')) {
                // Check-in query
                fetchCheckIns()
                    .then(response => {
                        addMessage(response, 'bot');
                        processingQueue = false;
                        processMessageQueue(); // Process next message if any
                    });
            }
            else if (lowerMessage.includes('report') || lowerMessage.includes('revenue')) {
                // Revenue query
                fetchRevenueData()
                    .then(response => {
                        addMessage(response, 'bot');
                        processingQueue = false;
                        processMessageQueue(); // Process next message if any
                    });
            }
            else if (lowerMessage.includes('hello') || lowerMessage.includes('hi')) {
                // Greeting
                removeTypingIndicator();
                addMessage("Hello! I'm HotelAI, your intelligent hotel management assistant. How can I help you today? You can ask me about:\n• Room availability\n• Making a reservation\n• Check-in status\n• Revenue reports\n\nOr feel free to ask me anything else!", 'bot');
                processingQueue = false;
                processMessageQueue(); // Process next message if any
            }
            else {
                // General conversation - use a more versatile response
                handleGeneralQuestion(message)
                    .then(response => {
                        addMessage(response, 'bot');
                        processingQueue = false;
                        processMessageQueue(); // Process next message if any
                    });
            }
        }
        
        // Function to handle general questions
        function handleGeneralQuestion(message) {
            return new Promise((resolve) => {
                // Simple response generation based on keywords
                const lowerMessage = message.toLowerCase();
                let response = "";
                
                // Check for common question patterns
                if (lowerMessage.includes('how are you')) {
                    response = "I'm doing well, thank you for asking! How can I assist you today?";
                }
                else if (lowerMessage.includes('what is your name')) {
                    response = "I'm HotelAI, your intelligent hotel management assistant. I'm here to help with hotel-related tasks and answer your questions.";
                }
                else if (lowerMessage.includes('what can you do')) {
                    response = "I can help you with hotel management tasks like checking room availability, making reservations, viewing check-ins, and generating revenue reports. I can also answer general questions and engage in conversation.";
                }
                else if (lowerMessage.includes('thank you') || lowerMessage.includes('thanks')) {
                    response = "You're welcome! Is there anything else I can help you with?";
                }
                else if (lowerMessage.includes('bye') || lowerMessage.includes('goodbye')) {
                    response = "Goodbye! Have a great day!";
                }
                else if (lowerMessage.includes('weather')) {
                    response = "I don't have access to real-time weather data, but I can help you with hotel-related information. Would you like to know about room availability or make a reservation?";
                }
                else if (lowerMessage.includes('time') || lowerMessage.includes('date')) {
                    const now = new Date();
                    response = `The current time is ${now.toLocaleTimeString()} and the date is ${now.toLocaleDateString()}. How can I assist you with your hotel needs today?`;
                }
                else if (lowerMessage.includes('help')) {
                    response = "I'm here to help! You can ask me about:\n• Room availability\n• Making a reservation\n• Check-in status\n• Revenue reports\n\nOr feel free to ask me anything else!";
                }
                else {
                    // For other general questions, provide a friendly response
                    response = "I'm primarily designed to help with hotel management, but I'm happy to chat! " +
                              "You can ask me about room availability, reservations, check-ins, or revenue reports. " +
                              "Is there something specific about the hotel you'd like to know?";
                }
                
                removeTypingIndicator();
                resolve(response);
            });
        }
        
        // Function to fetch room availability
        function fetchRoomAvailability() {
            return new Promise((resolve) => {
                // Cancel any existing request
                if (currentRequest) {
                    currentRequest.abort();
                }
                
                // Create a new AbortController for this request
                const controller = new AbortController();
                currentRequest = controller;
                
                // Get API key from PHP session
                const apiKey = '<?php echo $_SESSION["api_key"] ?? ""; ?>';
                console.log('Using API key:', apiKey ? 'Key exists' : 'No key found');
                
                fetch('api/check_availability.php', { 
                    method: 'GET',
                    headers: {
                        'X-API-Key': apiKey,
                        'Content-Type': 'application/json'
                    },
                    signal: controller.signal
                })
                .then(response => {
                    console.log('API Response status:', response.status);
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('API Data:', data);
                    removeTypingIndicator();
                    if (data.success) {
                        let response = "Here are our available rooms:\n\n";
                        if (data.availableRooms && data.availableRooms.length > 0) {
                            data.availableRooms.forEach(room => {
                                response += `• ${room.room_type}: ${room.available_count} rooms available at $${room.price}/night\n`;
                            });
                            response += "\nWould you like to book one of these rooms? Click the 'Book a Room' button in the Quick Actions section.";
                        } else {
                            response = "I apologize, but it seems all rooms are currently occupied. Please check back later for availability.";
                        }
                        resolve(response);
                    } else {
                        console.error('API Error:', data.error);
                        resolve("I apologize, but I'm having trouble accessing the room database right now. Please try again in a few moments.");
                    }
                    currentRequest = null;
                })
                .catch(error => {
                    if (error.name === 'AbortError') {
                        // Request was aborted, do nothing
                        return;
                    }
                    console.error('Error fetching room availability:', error);
                    removeTypingIndicator();
                    resolve("I apologize, but I'm having trouble accessing the room database right now. Please try again in a few moments.");
                    currentRequest = null;
                });
            });
        }
        
        // Function to fetch check-ins
        function fetchCheckIns() {
            return new Promise((resolve) => {
                // Cancel any existing request
                if (currentRequest) {
                    currentRequest.abort();
                }
                
                // Create a new AbortController for this request
                const controller = new AbortController();
                currentRequest = controller;
                
                fetch('api/check_ins.php', { 
                    signal: controller.signal,
                    headers: {
                        'X-API-Key': '<?php echo $_SESSION["api_key"] ?? ""; ?>'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    removeTypingIndicator();
                    if (data.success) {
                        let response = `Today's check-ins:\n`;
                        response += `• Total arrivals: ${data.totalArrivals}\n`;
                        response += `• Checked in: ${data.checkedIn}\n`;
                        response += `• Pending: ${data.pending}\n\n`;
                        response += `Check-in time is 3 PM. Need help with your booking?`;
                        resolve(response);
                    } else {
                        resolve("Check-in time is 3 PM. I'm having trouble accessing today's check-in data right now.");
                    }
                    currentRequest = null;
                })
                .catch(error => {
                    if (error.name === 'AbortError') {
                        // Request was aborted, do nothing
                        return;
                    }
                    console.error('Error fetching check-ins:', error);
                    removeTypingIndicator();
                    resolve("Check-in time is 3 PM. I'm having trouble accessing today's check-in data right now.");
                    currentRequest = null;
                });
            });
        }
        
        // Function to fetch revenue data
        function fetchRevenueData() {
            return new Promise((resolve) => {
                // Cancel any existing request
                if (currentRequest) {
                    currentRequest.abort();
                }
                
                // Create a new AbortController for this request
                const controller = new AbortController();
                currentRequest = controller;
                
                fetch('api/revenue.php', { 
                    signal: controller.signal,
                    headers: {
                        'X-API-Key': '<?php echo $_SESSION["api_key"] ?? ""; ?>'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    removeTypingIndicator();
                    if (data.success) {
                        let response = "Here's our current revenue status:\n\n";
                        response += `• Today's Revenue: $${data.todayRevenue.toLocaleString()}\n`;
                        response += `• Monthly Revenue: $${data.monthlyRevenue.toLocaleString()}\n`;
                        response += `• Current Occupancy: ${data.occupancyRate}%\n\n`;
                        response += "Would you like to see more detailed reports?";
                        resolve(response);
                    } else {
                        resolve("I can help you with revenue reports, but I'm having trouble accessing the data right now. Please try again later.");
                    }
                    currentRequest = null;
                })
                .catch(error => {
                    if (error.name === 'AbortError') {
                        // Request was aborted, do nothing
                        return;
                    }
                    console.error('Error fetching revenue data:', error);
                    removeTypingIndicator();
                    resolve("I can help you with revenue reports, but I'm having trouble accessing the data right now. Please try again later.");
                    currentRequest = null;
                });
            });
        }
        
        // Form submission handler
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const message = userInput.value.trim();
            
            if (message) {
                // Add message to queue
                messageQueue.push(message);
                
                // Add user message to chat
                addMessage(message, 'user');
                userInput.value = '';
                
                // Process queue if not already processing
                if (!processingQueue) {
                    processMessageQueue();
                }
            }
        });
        
        // Quick action buttons
        document.querySelectorAll('.quick-action-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const action = this.textContent;
                
                // Disable all quick action buttons to prevent multiple clicks
                document.querySelectorAll('.quick-action-btn').forEach(btn => {
                    btn.disabled = true;
                });
                
                // Add message to queue
                messageQueue.push(action);
                
                // Add user message to chat
                addMessage(action, 'user');
                
                // Process queue if not already processing
                if (!processingQueue) {
                    processMessageQueue();
                }
                
                // Re-enable buttons after a delay
                setTimeout(() => {
                    document.querySelectorAll('.quick-action-btn').forEach(btn => {
                        btn.disabled = false;
                    });
                }, 3000);
            });
        });
        
        function addMessage(text, sender) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}-message`;
            
            const now = new Date();
            const timeString = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            if (sender === 'bot') {
                messageDiv.innerHTML = `
                    <div class="message-content">
                        <div class="message-header">
                            <img src="https://ui-avatars.com/api/?name=HotelAI&background=0D6EFD&color=fff" 
                                 class="avatar" alt="HotelAI">
                            <div class="message-info">
                                <div class="font-bold">HotelAI</div>
                                <div class="message-time">${timeString}</div>
                            </div>
                        </div>
                        <div class="message-text">${text}</div>
                    </div>
                `;
            } else {
                messageDiv.innerHTML = `
                    <div class="message-content">
                        <div class="message-header">
                            <div class="message-info">
                                <div class="font-bold">You</div>
                                <div class="message-time">${timeString}</div>
                            </div>
                        </div>
                        <div class="message-text">${text}</div>
                    </div>
                `;
            }
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function showTypingIndicator() {
            const typingDiv = document.createElement('div');
            typingDiv.className = 'typing-indicator';
            typingDiv.id = 'typingIndicator';
            typingDiv.innerHTML = `
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <span class="ms-2 text-muted">HotelAI is typing...</span>
            `;
            chatMessages.appendChild(typingDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        function removeTypingIndicator() {
            const typingIndicator = document.getElementById('typingIndicator');
            if (typingIndicator) {
                typingIndicator.remove();
            }
        }
    </script>
</body>
</html>