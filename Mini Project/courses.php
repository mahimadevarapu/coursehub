<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "coursehub";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session to retrieve logged-in user ID
session_start();

// Fetch the current user ID from the session
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Fetch courses and registration status
$sql = "SELECT c.id, c.course_name, c.course_link, 
               IF(sr.is_registered = 1, 1, 0) AS is_registered, 
               sr.certificate_link
        FROM courses c
        LEFT JOIN student_registration sr 
        ON c.id = sr.course_id AND sr.user_id = '$current_user_id'";

$result = $conn->query($sql);

if (!$result) {
    die("Error in SQL query: " . $conn->error);
}

// Handle registration update (AJAX request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id']) && isset($_POST['is_registered'])) {
    $course_id = $_POST['course_id'];
    $is_registered = $_POST['is_registered'];
    
    if ($current_user_id > 0) {
        // Check if the user is already registered for the course
        $check_query = "SELECT * FROM student_registration WHERE user_id = '$current_user_id' AND course_id = '$course_id'";
        $check_result = $conn->query($check_query);
        
        if ($check_result->num_rows > 0) {
            // Update registration status if the user is already registered
            $update_query = "UPDATE student_registration SET is_registered = '$is_registered' WHERE user_id = '$current_user_id' AND course_id = '$course_id'";
            $conn->query($update_query);
        } else {
            // Insert a new registration if the user is not yet registered
            $insert_query = "INSERT INTO student_registration (user_id, course_id, is_registered) VALUES ('$current_user_id', '$course_id', '$is_registered')";
            $conn->query($insert_query);
        }
    }
    exit; // End the script after handling the POST request
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Courses</title>
    <style>
        /* General Styles */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
            background: #ffffff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }

        h1 {
            text-align: center;
            color: #444;
            margin-bottom: 20px;
        }

        /* Table Styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        th, td {
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
        }

        th {
            background-color: #007bff;
            color: #fff;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        td a {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }

        td a:hover {
            text-decoration: underline;
        }

        /* Buttons */
        .register-btn, .unregister-btn, .registered-btn {
            padding: 8px 12px;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 16px;
        }

        .register-btn {
            background-color: #007bff;
        }

        .unregister-btn {
            background-color: #dc3545;
        }

        .register-btn:hover, .unregister-btn:hover {
            background-color: #0056b3;
        }

        .registered-btn {
            background-color: #28a745; /* Green color for registered */
            color: white;
            pointer-events: none; /* Disable button once it's registered */
        }

        .registered-btn:hover {
            background-color: #218838;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            th, td {
                padding: 10px;
            }

            .register-btn, .unregister-btn {
                font-size: 14px;
                padding: 5px 10px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Available Courses</h1>
    <table>
        <thead>
        <tr>
            <th>S.No.</th>
            <th>Course Name</th>
            <th>Course Link</th>
            <th>Registration Status</th>
            <th>Certificate</th>
        </tr>
        </thead>
        <tbody>
        <?php
        $sno = 1;
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $sno++ . "</td>";
                echo "<td>" . htmlspecialchars($row['course_name']) . "</td>";
                echo "<td><a href='" . htmlspecialchars($row['course_link']) . "' target='_blank'>View Course</a></td>";
                echo "<td>";
                if ($row['is_registered']) {
                    // Display Registered button if the user is already registered
                    echo "<button class='registered-btn'>Registered</button>";
                } else {
                    // Display Register button if the user is not registered
                    echo "<button class='register-btn' data-course-id='" . $row['id'] . "'>Register</button>";
                }
                echo "</td>";
                echo "<td>";
                if (!empty($row['certificate_link'])) {
                    echo "<a href='" . htmlspecialchars($row['certificate_link']) . "' target='_blank'>View Certificate</a>";
                } else {
                    echo "<form method='POST' action='upload_certificate.php' enctype='multipart/form-data'>
                            <input type='file' name='certificate' required>
                            <input type='hidden' name='course_id' value='" . $row['id'] . "'>
                            <button type='submit' class='upload-btn'>Upload</button>
                          </form>";
                }
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No courses available</td></tr>";
        }
        ?>
        </tbody>
    </table>
</div>

<script>
// Handle Register and Unregister button clicks
document.querySelectorAll('.register-btn').forEach(function(button) {
    button.addEventListener('click', function() {
        var courseId = this.getAttribute('data-course-id');

        // Send AJAX request to register for the course
        var formData = new FormData();
        formData.append('course_id', courseId);
        formData.append('is_registered', 1);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', '', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                // Change button text and style to Registered
                button.textContent = 'Registered';
                button.classList.remove('register-btn');
                button.classList.add('registered-btn');
                alert('Successfully registered for the course!');
            } else {
                alert('Failed to register.');
            }
        };
        xhr.send(formData);
    });
});

document.querySelectorAll('.unregister-btn').forEach(function(button) {
    button.addEventListener('click', function() {
        var courseId = this.getAttribute('data-course-id');

        // Send AJAX request to unregister from the course
        var formData = new FormData();
        formData.append('course_id', courseId);
        formData.append('is_registered', 0);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', '', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                alert('Successfully unregistered from the course!');
                location.reload(); // Reload the page to reflect the changes
            } else {
                alert('Failed to unregister.');
            }
        };
        xhr.send(formData);
    });
});
</script>
</body>
</html>

<?php
$conn->close();
?>
