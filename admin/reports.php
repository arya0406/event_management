<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Page title
$page_title = "Reports";
$active_page = "reports";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get current month and year
$current_month = date('m');
$current_year = date('Y');

// Filter parameters
$filter_month = isset($_GET['month']) ? $_GET['month'] : $current_month;
$filter_year = isset($_GET['year']) ? $_GET['year'] : $current_year;
$filter_event = isset($_GET['event_id']) ? $_GET['event_id'] : '';

// Get event types for filter
$event_sql = "SELECT * FROM events ORDER BY name";
$event_result = $conn->query($event_sql);
$events = [];
while ($event = $event_result->fetch_assoc()) {
    $events[] = $event;
}

// Build WHERE clause for filtering
$where_clause = "1=1";
if (!empty($filter_event)) {
    $where_clause .= " AND b.event_id = $filter_event";
}
if (!empty($filter_month) && !empty($filter_year)) {
    $where_clause .= " AND MONTH(b.booking_date) = $filter_month AND YEAR(b.booking_date) = $filter_year";
}

// Monthly booking statistics
$monthly_stats_sql = "
    SELECT 
        MONTH(booking_date) as month,
        YEAR(booking_date) as year,
        COUNT(*) as booking_count,
        SUM(b.total_amount) as total_revenue
    FROM 
        bookings b
    WHERE 
        $where_clause
    GROUP BY 
        YEAR(booking_date), MONTH(booking_date)
    ORDER BY 
        YEAR(booking_date) DESC, MONTH(booking_date) DESC
    LIMIT 12";

$monthly_stats_result = $conn->query($monthly_stats_sql);
$monthly_stats = [];
while ($row = $monthly_stats_result->fetch_assoc()) {
    $month_name = date('F', mktime(0, 0, 0, $row['month'], 1));
    $monthly_stats[] = [
        'month_name' => $month_name,
        'year' => $row['year'],
        'booking_count' => $row['booking_count'],
        'total_revenue' => $row['total_revenue']
    ];
}

// Event type popularity
$event_popularity_sql = "
    SELECT 
        e.name as event_name,
        COUNT(b.id) as booking_count,
        SUM(b.total_amount) as total_revenue
    FROM 
        bookings b
    JOIN 
        events e ON b.event_id = e.id
    WHERE 
        $where_clause
    GROUP BY 
        e.id
    ORDER BY 
        booking_count DESC";

$event_popularity_result = $conn->query($event_popularity_sql);
$event_popularity = [];
while ($row = $event_popularity_result->fetch_assoc()) {
    $event_popularity[] = $row;
}

// Package popularity
$package_popularity_sql = "
    SELECT 
        p.name as package_name,
        e.name as event_name,
        COUNT(b.id) as booking_count,
        SUM(b.total_amount) as total_revenue
    FROM 
        bookings b
    JOIN 
        packages p ON b.package_id = p.id
    JOIN 
        events e ON p.event_id = e.id
    WHERE 
        $where_clause
    GROUP BY 
        p.id
    ORDER BY 
        booking_count DESC";

$package_popularity_result = $conn->query($package_popularity_sql);
$package_popularity = [];
while ($row = $package_popularity_result->fetch_assoc()) {
    $package_popularity[] = $row;
}

// City distribution
$city_distribution_sql = "
    SELECT 
        u.city,
        COUNT(b.id) as booking_count
    FROM 
        bookings b
    JOIN 
        users u ON b.user_id = u.id
    WHERE 
        $where_clause
    GROUP BY 
        u.city
    ORDER BY 
        booking_count DESC
    LIMIT 10";

$city_distribution_result = $conn->query($city_distribution_sql);
$city_distribution = [];
while ($row = $city_distribution_result->fetch_assoc()) {
    $city_distribution[] = $row;
}

// Recent bookings with details
$recent_bookings_sql = "
    SELECT 
        b.id as booking_id,
        b.booking_date,
        b.event_date,
        b.total_amount,
        b.status,
        u.first_name,
        u.last_name,
        u.email,
        u.mobile_number,
        e.name as event_name,
        p.name as package_name
    FROM 
        bookings b
    JOIN 
        users u ON b.user_id = u.id
    JOIN 
        events e ON b.event_id = e.id
    JOIN 
        packages p ON b.package_id = p.id
    WHERE 
        $where_clause
    ORDER BY 
        b.booking_date DESC
    LIMIT 10";

$recent_bookings_result = $conn->query($recent_bookings_sql);
$recent_bookings = [];
while ($row = $recent_bookings_result->fetch_assoc()) {
    $recent_bookings[] = $row;
}

// Total statistics
$total_stats_sql = "
    SELECT 
        COUNT(*) as total_bookings,
        SUM(total_amount) as total_revenue,
        COUNT(DISTINCT user_id) as unique_customers,
        AVG(total_amount) as average_booking_value
    FROM 
        bookings b
    WHERE 
        $where_clause";

$total_stats_result = $conn->query($total_stats_sql);
$total_stats = $total_stats_result->fetch_assoc();

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Reports Page -->
<div class="container-fluid py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-2 sidebar">
            <div class="position-sticky pt-3">
                <h6 class="sidebar-heading">MANAGEMENT</h6>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-2"></i>
                            Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="events.php">
                            <i class="fas fa-calendar-check me-2"></i>
                            Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="packages.php">
                            <i class="fas fa-box-open me-2"></i>
                            Packages
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reports.php">
                            <i class="fas fa-chart-bar me-2"></i>
                            Reports
                        </a>
                    </li>
                </ul>
                
                <h6 class="sidebar-heading mt-4">ACCOUNT</h6>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user-circle me-2"></i>
                            Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-10 ms-auto px-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Reports & Analytics</h1>
                <div class="btn-toolbar">
                    <button class="btn btn-sm btn-outline-secondary me-2" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <a href="reports.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sync"></i> Reset Filters
                    </a>
                </div>
            </div>
            
            <!-- Filter Form -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Filter Reports</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="reports.php" class="row g-3">
                        <div class="col-md-4">
                            <label for="month" class="form-label">Month</label>
                            <select class="form-select" id="month" name="month">
                                <option value="">All Months</option>
                                <?php
                                for ($i = 1; $i <= 12; $i++) {
                                    $month_name = date('F', mktime(0, 0, 0, $i, 1));
                                    $selected = ($filter_month == $i) ? 'selected' : '';
                                    echo "<option value='$i' $selected>$month_name</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="year" class="form-label">Year</label>
                            <select class="form-select" id="year" name="year">
                                <option value="">All Years</option>
                                <?php
                                for ($i = date('Y'); $i >= date('Y') - 5; $i--) {
                                    $selected = ($filter_year == $i) ? 'selected' : '';
                                    echo "<option value='$i' $selected>$i</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="event_id" class="form-label">Event Type</label>
                            <select class="form-select" id="event_id" name="event_id">
                                <option value="">All Events</option>
                                <?php foreach ($events as $event): ?>
                                    <option value="<?php echo $event['id']; ?>" <?php echo ($filter_event == $event['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($event['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Summary Stats -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <h5 class="card-title">Total Bookings</h5>
                            <h2 class="display-6"><?php echo number_format($total_stats['total_bookings']); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h5 class="card-title">Total Revenue</h5>
                            <h2 class="display-6">₹<?php echo number_format($total_stats['total_revenue']); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info">
                        <div class="card-body">
                            <h5 class="card-title">Unique Customers</h5>
                            <h2 class="display-6"><?php echo number_format($total_stats['unique_customers']); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <h5 class="card-title">Avg. Booking Value</h5>
                            <h2 class="display-6">₹<?php echo number_format($total_stats['average_booking_value']); ?></h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <!-- Monthly Stats -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Monthly Booking Statistics</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($monthly_stats) > 0): ?>
                                <canvas id="monthlyChart" width="400" height="300"></canvas>
                            <?php else: ?>
                                <div class="alert alert-info">No data available for the selected filters.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Event Popularity -->
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Event Type Popularity</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($event_popularity) > 0): ?>
                                <canvas id="eventPopularityChart" width="400" height="300"></canvas>
                            <?php else: ?>
                                <div class="alert alert-info">No data available for the selected filters.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <!-- Package Popularity -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Package Popularity</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($package_popularity) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Package Name</th>
                                                <th>Event Type</th>
                                                <th>Bookings</th>
                                                <th>Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($package_popularity as $package): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($package['package_name']); ?></td>
                                                <td><?php echo htmlspecialchars($package['event_name']); ?></td>
                                                <td><?php echo htmlspecialchars($package['booking_count']); ?></td>
                                                <td>₹<?php echo number_format($package['total_revenue']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">No data available for the selected filters.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- City Distribution -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Customer Location Distribution</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($city_distribution) > 0): ?>
                                <canvas id="cityDistributionChart" width="400" height="400"></canvas>
                            <?php else: ?>
                                <div class="alert alert-info">No data available for the selected filters.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Bookings -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <?php if (count($recent_bookings) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Customer</th>
                                        <th>Event</th>
                                        <th>Package</th>
                                        <th>Event Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_bookings as $booking): ?>
                                    <tr>
                                        <td>
                                            <a href="booking_details.php?id=<?php echo $booking['booking_id']; ?>">
                                                #<?php echo $booking['booking_id']; ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($booking['email']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                                        <td><?php echo date('d M, Y', strtotime($booking['event_date'])); ?></td>
                                        <td>₹<?php echo number_format($booking['total_amount']); ?></td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch ($booking['status']) {
                                                case 'confirmed':
                                                    $status_class = 'bg-success';
                                                    break;
                                                case 'pending':
                                                    $status_class = 'bg-warning';
                                                    break;
                                                case 'cancelled':
                                                    $status_class = 'bg-danger';
                                                    break;
                                                default:
                                                    $status_class = 'bg-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No booking data available for the selected filters.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js for Analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Chart
    <?php if (count($monthly_stats) > 0): ?>
    var monthlyData = {
        labels: <?php 
            $labels = array_map(function($item) {
                return $item['month_name'] . ' ' . $item['year'];
            }, $monthly_stats);
            echo json_encode(array_reverse($labels)); 
        ?>,
        datasets: [
            {
                label: 'Number of Bookings',
                data: <?php 
                    $booking_counts = array_map(function($item) {
                        return $item['booking_count'];
                    }, $monthly_stats);
                    echo json_encode(array_reverse($booking_counts)); 
                ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1,
                yAxisID: 'y'
            },
            {
                label: 'Revenue (₹)',
                data: <?php 
                    $revenues = array_map(function($item) {
                        return $item['total_revenue'];
                    }, $monthly_stats);
                    echo json_encode(array_reverse($revenues)); 
                ?>,
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1,
                yAxisID: 'y1'
            }
        ]
    };
    
    var monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    var monthlyChart = new Chart(monthlyCtx, {
        type: 'bar',
        data: monthlyData,
        options: {
            responsive: true,
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Bookings'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Revenue (₹)'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    <?php endif; ?>
    
    // Event Popularity Chart
    <?php if (count($event_popularity) > 0): ?>
    var eventData = {
        labels: <?php 
            $labels = array_map(function($item) {
                return $item['event_name'];
            }, $event_popularity);
            echo json_encode($labels); 
        ?>,
        datasets: [{
            label: 'Bookings',
            data: <?php 
                $booking_counts = array_map(function($item) {
                    return $item['booking_count'];
                }, $event_popularity);
                echo json_encode($booking_counts); 
            ?>,
            backgroundColor: [
                'rgba(255, 99, 132, 0.5)',
                'rgba(54, 162, 235, 0.5)',
                'rgba(255, 206, 86, 0.5)',
                'rgba(75, 192, 192, 0.5)',
                'rgba(153, 102, 255, 0.5)',
                'rgba(255, 159, 64, 0.5)'
            ],
            borderWidth: 1
        }]
    };
    
    var eventCtx = document.getElementById('eventPopularityChart').getContext('2d');
    var eventChart = new Chart(eventCtx, {
        type: 'pie',
        data: eventData,
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var label = context.label || '';
                            var value = context.raw || 0;
                            var total = context.dataset.data.reduce((a, b) => a + b, 0);
                            var percentage = Math.round((value / total) * 100);
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>
    
    // City Distribution Chart
    <?php if (count($city_distribution) > 0): ?>
    var cityData = {
        labels: <?php 
            $labels = array_map(function($item) {
                return $item['city'];
            }, $city_distribution);
            echo json_encode($labels); 
        ?>,
        datasets: [{
            label: 'Bookings by City',
            data: <?php 
                $booking_counts = array_map(function($item) {
                    return $item['booking_count'];
                }, $city_distribution);
                echo json_encode($booking_counts); 
            ?>,
            backgroundColor: [
                'rgba(255, 99, 132, 0.5)',
                'rgba(54, 162, 235, 0.5)',
                'rgba(255, 206, 86, 0.5)',
                'rgba(75, 192, 192, 0.5)',
                'rgba(153, 102, 255, 0.5)',
                'rgba(255, 159, 64, 0.5)',
                'rgba(201, 203, 207, 0.5)',
                'rgba(255, 99, 132, 0.5)',
                'rgba(54, 162, 235, 0.5)',
                'rgba(255, 206, 86, 0.5)'
            ],
            borderWidth: 1
        }]
    };
    
    var cityCtx = document.getElementById('cityDistributionChart').getContext('2d');
    var cityChart = new Chart(cityCtx, {
        type: 'doughnut',
        data: cityData,
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var label = context.label || '';
                            var value = context.raw || 0;
                            var total = context.dataset.data.reduce((a, b) => a + b, 0);
                            var percentage = Math.round((value / total) * 100);
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>