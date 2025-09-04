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
$leads = array();
$error = "";
$success = "";
$total_leads = 0;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Search and filters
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
    $count_query = "SELECT COUNT(*) as total FROM leads WHERE 1=1";
    $params = array();
    
    // Apply search if provided
    if (!empty($search)) {
        $search_term = "%$search%";
        $query .= " AND (make LIKE ? OR model LIKE ? OR year LIKE ? OR phone LIKE ? OR email LIKE ?)";
        $count_query .= " AND (make LIKE ? OR model LIKE ? OR year LIKE ? OR phone LIKE ? OR email LIKE ?)";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
    }
    
    // Apply part type filter
    if (!empty($part_type_filter)) {
        $query .= " AND part_type = ?";
        $count_query .= " AND part_type = ?";
        $params[] = $part_type_filter;
    }
    
    // Apply date range filter
    if (!empty($date_from)) {
        $query .= " AND DATE(created_at) >= ?";
        $count_query .= " AND DATE(created_at) >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $query .= " AND DATE(created_at) <= ?";
        $count_query .= " AND DATE(created_at) <= ?";
        $params[] = $date_to;
    }
    
    // Add sorting and pagination
    $query .= " ORDER BY created_at DESC LIMIT $offset, $per_page";
    
    // Execute count query first
    $stmt_count = $conn->prepare($count_query);
    $stmt_count->execute($params);
    $count_result = $stmt_count->fetch(PDO::FETCH_ASSOC);
    $total_leads = $count_result['total'];
    
    // Calculate total pages
    $total_pages = ceil($total_leads / $per_page);
    
    // Execute main query
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle lead deletion
if(isset($_POST['delete_lead']) && isset($_POST['lead_id'])) {
    $lead_id = (int)$_POST['lead_id'];
    
    try {
        $delete_stmt = $conn->prepare("DELETE FROM leads WHERE id = ?");
        $delete_stmt->execute([$lead_id]);
        $success = "Lead #$lead_id has been deleted successfully";
        
        // Refresh the page to update the leads list
        header("Location: admin_dashboard.php?deleted=true");
        exit;
    } catch(PDOException $e) {
        $error = "Error deleting lead: " . $e->getMessage();
    }
}

// Get part types for filter dropdown
$part_types = array();
try {
    $stmt = $conn->query("SELECT DISTINCT part_type FROM leads ORDER BY part_type");
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if(!empty($row['part_type'])) {
            $part_types[] = $row['part_type'];
        }
    }
} catch(PDOException $e) {
    // Silently fail
}

// Close connection
$conn = null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PowerStroke Drive - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Roboto', sans-serif;
        }
        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background-color: #e60000;
            color: #fff;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 20px;
            font-weight: bold;
        }
        .user-info {
            display: flex;
            align-items: center;
        }
        .user-info span {
            margin-right: 15px;
        }
        .logout-btn {
            background-color: #fff;
            color: #e60000;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        .logout-btn:hover {
            background-color: #f0f0f0;
        }
        .btn {
            background-color: #e60000;
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 8px 15px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-white {
            background-color: #fff;
            color: #e60000;
        }
        .btn-white:hover {
            background-color: #f0f0f0;
        }
        .btn:hover {
            background-color: #cc0000;
        }
        .dashboard-header {
            margin: 20px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .dashboard-title {
            font-size: 24px;
            color: #333;
        }
        .dashboard-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            padding: 20px;
            flex: 1;
            min-width: 200px;
        }
        .stat-card h3 {
            font-size: 16px;
            color: #666;
            margin-bottom: 10px;
        }
        .stat-card .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #e60000;
        }
        .filter-bar {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        .filter-group label {
            display: block;
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
            align-self: flex-end;
        }
        .filter-buttons .btn {
            margin-top: 18px;
        }
        .leads-table {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #f5f5f5;
            text-align: left;
            padding: 12px 15px;
            font-size: 14px;
            color: #555;
            border-bottom: 1px solid #ddd;
        }
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }
        tr:hover {
            background-color: #f9f9f9;
        }
        .actions {
            display: flex;
            gap: 5px;
        }
        .action-btn {
            background-color: transparent;
            border: none;
            cursor: pointer;
            font-size: 14px;
            padding: 5px;
            color: #555;
        }
        .action-btn.view {
            color: #2196F3;
        }
        .action-btn.edit {
            color: #4CAF50;
        }
        .action-btn.delete {
            color: #F44336;
        }
        .action-btn:hover {
            opacity: 0.8;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 5px;
        }
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border-radius: 4px;
            background-color: #fff;
            border: 1px solid #ddd;
            color: #333;
            text-decoration: none;
            font-size: 14px;
        }
        .pagination a:hover {
            background-color: #f5f5f5;
        }
        .pagination .active {
            background-color: #e60000;
            color: #fff;
            border-color: #e60000;
        }
        .pagination .disabled {
            color: #aaa;
            cursor: not-allowed;
        }
        .success-message {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-engine {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        .badge-transmission {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        .badge-other {
            background-color: #eeeeee;
            color: #616161;
        }
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            .dashboard-stats {
                flex-direction: column;
            }
            .filter-group {
                min-width: 100%;
            }
            .filter-buttons {
                width: 100%;
                justify-content: space-between;
            }
            .filter-buttons .btn {
                flex: 1;
            }
            th, td {
                padding: 8px 10px;
            }
            .mobile-hide {
                display: none;
            }
        }
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
        }
        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            position: relative;
        }
        .close-modal {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 20px;
            cursor: pointer;
            color: #666;
        }
        .modal-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .modal-title {
            font-size: 18px;
            color: #333;
        }
        .lead-detail {
            margin-bottom: 10px;
        }
        .lead-detail-label {
            font-weight: 500;
            color: #666;
            font-size: 13px;
            display: block;
        }
        .lead-detail-value {
            font-size: 15px;
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">PowerStroke Drive Admin</div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="admin_logout.php" class="logout-btn">Logout</a>
        </div>
    </header>
    
    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Leads Dashboard</h1>
            <div class="dashboard-actions">
                <a href="export_leads.php<?php echo !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>" class="btn btn-white"><i class="fas fa-download"></i> Export CSV</a>
                <a href="admin_dashboard.php" class="btn"><i class="fas fa-sync-alt"></i> Refresh</a>
            </div>
        </div>
        
        <div class="dashboard-stats">
            <div class="stat-card">
                <h3>Total Leads</h3>
                <div class="stat-value"><?php echo $total_leads; ?></div>
            </div>
            <div class="stat-card">
                <h3>Today's Leads</h3>
                <?php
                try {
                    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM leads WHERE DATE(created_at) = CURDATE()");
                    $today_leads = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    echo '<div class="stat-value">' . $today_leads . '</div>';
                } catch(PDOException $e) {
                    echo '<div class="stat-value">0</div>';
                }
                ?>
            </div>
            <div class="stat-card">
                <h3>This Month</h3>
                <?php
                try {
                    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM leads WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
                    $month_leads = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    echo '<div class="stat-value">' . $month_leads . '</div>';
                } catch(PDOException $e) {
                    echo '<div class="stat-value">0</div>';
                }
                ?>
            </div>
        </div>
        
        <?php if(isset($_GET['deleted']) && $_GET['deleted'] == 'true'): ?>
        <div class="success-message">
            Lead has been deleted successfully.
        </div>
        <?php endif; ?>
        
        <?php if(!empty($success)): ?>
        <div class="success-message">
            <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if(!empty($error)): ?>
        <div class="error-message">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form action="" method="get" class="filter-bar">
            <div class="filter-group">
                <label for="search">Search</label>
                <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by make, model, year...">
            </div>
            
            <div class="filter-group">
                <label for="part_type">Part Type</label>
                <select id="part_type" name="part_type">
                    <option value="">All Part Types</option>
                    <?php foreach($part_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $part_type_filter === $type ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($type)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="date_from">From Date</label>
                <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            
            <div class="filter-group">
                <label for="date_to">To Date</label>
                <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            
            <div class="filter-buttons">
                <button type="submit" class="btn">Filter</button>
                <a href="admin_dashboard.php" class="btn">Reset</a>
            </div>
        </form>
        
        <div class="leads-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Part Type</th>
                        <th>Vehicle</th>
                        <th class="mobile-hide">Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($leads) > 0): ?>
                        <?php foreach($leads as $lead): ?>
                        <tr>
                            <td><?php echo $lead['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($lead['created_at'])); ?><br>
                                <small><?php echo date('h:i A', strtotime($lead['created_at'])); ?></small>
                            </td>
                            <td>
                                <?php 
                                $part_type = strtolower($lead['part_type']);
                                $badge_class = 'badge-other';
                                if($part_type === 'engine') $badge_class = 'badge-engine';
                                if($part_type === 'transmission') $badge_class = 'badge-transmission';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars(ucfirst($lead['part_type'])); ?></span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($lead['year'] . ' ' . $lead['make'] . ' ' . $lead['model']); ?>
                            </td>
                            <td class="mobile-hide">
                                <?php echo htmlspecialchars($lead['phone']); ?><br>
                                <?php if(!empty($lead['email'])): ?>
                                <small><?php echo htmlspecialchars($lead['email']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <button onclick="viewLead(<?php echo $lead['id']; ?>)" class="action-btn view" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <form method="post" action="" onsubmit="return confirm('Are you sure you want to delete this lead?');">
                                        <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
                                        <button type="submit" name="delete_lead" class="action-btn delete" title="Delete Lead">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px;">
                                No leads found. Try adjusting your filters.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php if($page > 1): ?>
                <a href="?page=1<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($part_type_filter) ? '&part_type='.urlencode($part_type_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from='.urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to='.urlencode($date_to) : ''; ?>">First</a>
                <a href="?page=<?php echo $page-1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($part_type_filter) ? '&part_type='.urlencode($part_type_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from='.urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to='.urlencode($date_to) : ''; ?>">Previous</a>
            <?php else: ?>
                <span class="disabled">First</span>
                <span class="disabled">Previous</span>
            <?php endif; ?>
            
            <?php
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            for($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($part_type_filter) ? '&part_type='.urlencode($part_type_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from='.urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to='.urlencode($date_to) : ''; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($part_type_filter) ? '&part_type='.urlencode($part_type_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from='.urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to='.urlencode($date_to) : ''; ?>">Next</a>
                <a href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($part_type_filter) ? '&part_type='.urlencode($part_type_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from='.urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to='.urlencode($date_to) : ''; ?>">Last</a>
            <?php else: ?>
                <span class="disabled">Next</span>
                <span class="disabled">Last</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Lead Details Modal -->
    <div id="leadModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <div class="modal-header">
                <h2 class="modal-title">Lead Details</h2>
            </div>
            <div id="leadDetails">
                Loading...
            </div>
        </div>
    </div>
    
    <script>
        // View lead details modal
        function viewLead(leadId) {
            const modal = document.getElementById('leadModal');
            const leadDetails = document.getElementById('leadDetails');
            
            modal.style.display = 'block';
            leadDetails.innerHTML = 'Loading...';
            
            // Fetch lead details
            fetch('admin_get_lead.php?id=' + leadId)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const lead = data.lead;
                        let html = `
                            <div class="lead-detail">
                                <span class="lead-detail-label">Lead ID</span>
                                <div class="lead-detail-value">#${lead.id}</div>
                            </div>
                            <div class="lead-detail">
                                <span class="lead-detail-label">Date & Time</span>
                                <div class="lead-detail-value">${formatDate(lead.created_at)}</div>
                            </div>
                            <div class="lead-detail">
                                <span class="lead-detail-label">Part Type</span>
                                <div class="lead-detail-value">${lead.part_type}</div>
                            </div>
                            <div class="lead-detail">
                                <span class="lead-detail-label">Vehicle</span>
                                <div class="lead-detail-value">${lead.year} ${lead.make} ${lead.model}</div>
                            </div>
                            <div class="lead-detail">
                                <span class="lead-detail-label">Phone</span>
                                <div class="lead-detail-value">${lead.phone}</div>
                            </div>`;
                            
                        if(lead.email) {
                            html += `
                            <div class="lead-detail">
                                <span class="lead-detail-label">Email</span>
                                <div class="lead-detail-value">${lead.email}</div>
                            </div>`;
                        }
                        
                        if(lead.message) {
                            html += `
                            <div class="lead-detail">
                                <span class="lead-detail-label">Message</span>
                                <div class="lead-detail-value">${lead.message}</div>
                            </div>`;
                        }
                        
                        html += `
                            <div class="lead-detail">
                                <span class="lead-detail-label">Source Page</span>
                                <div class="lead-detail-value">${lead.source_page}</div>
                            </div>`;
                            
                        leadDetails.innerHTML = html;
                    } else {
                        leadDetails.innerHTML = '<p>Error loading lead details. Please try again.</p>';
                    }
                })
                .catch(error => {
                    leadDetails.innerHTML = '<p>Error loading lead details. Please try again.</p>';
                });
        }
        
        function closeModal() {
            document.getElementById('leadModal').style.display = 'none';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('leadModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        // Format date for display
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    </script>
</body>
</html>
