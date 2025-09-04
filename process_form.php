<?php

/**
 * PowerStroke Drive - Form Handler
 * Processes form submissions, stores data in MySQL database, and sends email notifications
 
 */
 date_default_timezone_set('America/New_York');
 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// phpinfo(); 



// Database connection parameters
$db_host = "198.12.242.197";      // Change if your MySQL host is different
$db_name = "powerstrokedrive";
$db_user = "powerstrokedrive"; // Replace with your actual database username
$db_pass = "Ioe1WyycFmb*";  // Replace with your actual database password



// Email settings
$admin_email = "akhilgusain2@gmail.com";
$from_email = "noreply@powerstrokedrive.com";

// Initialize response array
$response = array(
    'success' => false,
    'message' => ''
);

// Helper function to detect AJAX request
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// Helper function to send JSON and exit
function sendJson($response) {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data and sanitize inputs
    $part_type = filter_input(INPUT_POST, 'part-type', FILTER_SANITIZE_SPECIAL_CHARS);
    $make = filter_input(INPUT_POST, 'make', FILTER_SANITIZE_SPECIAL_CHARS);
    $model = filter_input(INPUT_POST, 'model', FILTER_SANITIZE_SPECIAL_CHARS);
    $year = filter_input(INPUT_POST, 'year', FILTER_SANITIZE_SPECIAL_CHARS);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = isset($_POST['email']) ? filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) : '';
    $message = isset($_POST['message']) ? filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS) : '';
    
    // Validate required fields
    if (empty($part_type) || empty($make) || empty($model) || empty($year) || empty($phone)) {
        $response['message'] = "Please fill all required fields.";
        if (isAjaxRequest()) sendJson($response);
        // Classic POST fallback
        echo json_encode($response); exit;
    }
    
    // Additional validation
    if (!preg_match("/^(19|20)\d{2}$/", $year)) {
        $response['message'] = "Please enter a valid 4-digit year.";
        if (isAjaxRequest()) sendJson($response);
        echo json_encode($response); exit;
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = "Please enter a valid email address.";
        if (isAjaxRequest()) sendJson($response);
        echo json_encode($response); exit;
    }
    try {
        // Connect to database
        $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Prepare SQL and bind parameters
        $stmt = $conn->prepare("INSERT INTO leads (part_type, make, model, year, phone, email, message, created_at, source_page) 
                               VALUES (:part_type, :make, :model, :year, :phone, :email, :message, NOW(), :source_page)");
        
        $stmt->bindParam(':part_type', $part_type);
        $stmt->bindParam(':make', $make);
        $stmt->bindParam(':model', $model);
        $stmt->bindParam(':year', $year);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':message', $message);
        
        // Get the source page (which form was submitted)
        $source_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'direct';
        $stmt->bindParam(':source_page', $source_page);
        
        // Execute the query
        if ($stmt->execute()) {
            $lead_id = $conn->lastInsertId();
            
            // Send email notification
            $subject = "New Lead Notification - PowerStroke Drive";
            
            // Build the email message
            $email_message = "You have received a new quote request from PowerStroke Drive website.\n\n";
            $email_message .= "Lead ID: #" . $lead_id . "\n";
            $email_message .= "Part Type: " . $part_type . "\n";
            $email_message .= "Vehicle: " . $year . " " . $make . " " . $model . "\n";
            $email_message .= "Phone: " . $phone . "\n";
            
            if (!empty($email)) {
                $email_message .= "Email: " . $email . "\n";
            }
            
            if (!empty($message)) {
                $email_message .= "Additional Details: " . $message . "\n";
            }
            
            $email_message .= "\nSource Page: " . $source_page . "\n";
            $email_message .= "Date/Time: " . date('Y-m-d H:i:s') . "\n";
            
            // Set email headers
            $headers = "From: " . $from_email . "\r\n";
            $headers .= "Reply-To: " . ($email ?: $from_email) . "\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            
            // Send the email
            if (mail($admin_email, $subject, $email_message, $headers)) {
                $response['success'] = true;
                $response['message'] = "Thank you! Your message has been sent successfully. We will get back to you shortly.";
            } else {
                $response['success'] = false;
                $response['message'] = "Database error: Could not save your request. Please try again later or contact us directly.";
            }
        } else {
            $response['success'] = false;
            $response['message'] = "Database error: Could not save your request. Please try again later or contact us directly.";
        }
    } catch(PDOException $e) {
        $response['success'] = false;
        $response['message'] = "Database error: " . $e->getMessage();
        error_log("Database Error in form submission: " . $e->getMessage(), 0);
    }
    $conn = null;
    if (isAjaxRequest()) {
        sendJson($response);
        // Never reach here for AJAX
    }
    // Classic POST fallback: just print the message
    if ($response['success']) {
        echo 'Thank you! Your message has been sent successfully. We will get back to you shortly.';
    } else {
        echo 'Error: ' . htmlspecialchars($response['message']);
    }
    exit;
}
