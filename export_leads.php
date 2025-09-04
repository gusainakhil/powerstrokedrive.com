<?php
session_start();

// Check if admin is logged in
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

// Database connection parameters
$db_host = "198.12.242.197";      // Change if your MySQL host is different
$db_name = "powerstrokedrive";
$db_user = "powerstrokedrive"; 
$db_pass = "Ioe1WyycFmb*";

// Initialize variables
$error = "";

// Get search and filters from query parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$part_type_filter = isset($_GET['part_type']) ? $_GET['part_type'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

try {
    // Connect to database
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Build the query with filters
    $query = "SELECT * FROM leads WHERE 1=1";
    $params = array();
    
    // Apply search if provided
    if (!empty($search)) {
        $search_term = "%$search%";
        $query .= " AND (make LIKE ? OR model LIKE ? OR year LIKE ? OR phone LIKE ? OR email LIKE ?)";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
    }
    
    // Apply part type filter
    if (!empty($part_type_filter)) {
        $query .= " AND part_type = ?";
        $params[] = $part_type_filter;
    }
    
    // Apply date range filter
    if (!empty($date_from)) {
        $query .= " AND DATE(created_at) >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $query .= " AND DATE(created_at) <= ?";
        $params[] = $date_to;
    }
    
    // Add sorting
    $query .= " ORDER BY created_at DESC";
    
    // Execute main query
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="powerstrokedrive_leads_' . date('Y-m-d_His') . '.csv"');
    
    // Create a file pointer connected to the output stream
    $output = fopen('php://output', 'w');
    
    // Output the column headings
    fputcsv($output, [
        'ID', 
        'Created At', 
        'Part Type', 
        'Year', 
        'Make', 
        'Model', 
        'Name', 
        'Phone', 
        'Email', 
        'Message',
        'VIN'
    ]);
    
    // Output each row of the data
    foreach ($leads as $lead) {
        fputcsv($output, [
            $lead['id'],
            $lead['created_at'],
            $lead['part_type'],
            $lead['year'],
            $lead['make'],
            $lead['model'],
            $lead['name'],
            $lead['phone'],
            $lead['email'],
            $lead['message'],
            $lead['vin']
        ]);
    }
    
    // Close file pointer
    fclose($output);
    
} catch(PDOException $e) {
    // If there's an error, stop the CSV download and show error
    header("Content-Type: text/html");
    echo "Database error: " . $e->getMessage();
}

// Close connection
$conn = null;
?>
