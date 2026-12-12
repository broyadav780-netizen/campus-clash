<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Result</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <h2>Registration Details</h2>

        <?php
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $name = trim($_POST["name"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            $address = trim($_POST["address"] ?? "");
            $password = $_POST["password"] ?? "";
            $confirmPassword = $_POST["confirm_password"] ?? "";

            if ($name === "" || $email === "" || $phone === "" ||
                $address === "" || $password === "" || $confirmPassword === "") {
                echo "<p class='message error'>Please fill in all registration fields.</p>";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo "<p class='message error'>Please enter a valid email address.</p>";
            } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {
                echo "<p class='message error'>Phone number must contain 10 digits.</p>";
            } elseif (strlen($password) < 6) {
                echo "<p class='message error'>Password must contain at least 6 characters.</p>";
            } elseif ($password !== $confirmPassword) {
                echo "<p class='message error'>Password and confirm password do not match.</p>";
            } else {
                $storageDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "registration-data";
                $storageFile = $storageDirectory . DIRECTORY_SEPARATOR . "registrations.csv";
                $saved = false;

                if (!is_dir($storageDirectory) &&
                    !mkdir($storageDirectory, 0700, true) &&
                    !is_dir($storageDirectory)) {
                    echo "<p class='message error'>Could not create the registration data folder. Check folder permissions.</p>";
                } else {
                    $file = fopen($storageFile, "c+");

                    if ($file === false) {
                        echo "<p class='message error'>Could not open the registration CSV file. Check folder permissions.</p>";
                    } else {
                        if (flock($file, LOCK_EX) && fseek($file, 0, SEEK_END) === 0) {
                            if (ftell($file) !== 0 ||
                                fputcsv($file, ["Registered At", "Full Name", "Email", "Phone Number", "Address"]) !== false) {
                                $saved = fputcsv($file, [
                                    date("Y-m-d H:i:s"),
                                    $name,
                                    $email,
                                    $phone,
                                    $address
                                ]) !== false && fflush($file);
                            }
                            flock($file, LOCK_UN);
                        }
                        fclose($file);

                        if ($saved) {
                            echo "<p class='message success'>Registration saved successfully. Your password is not stored.</p>";
                            echo "<p><strong>Full Name:</strong> " . htmlspecialchars($name, ENT_QUOTES, "UTF-8") . "</p>";
                            echo "<p><strong>Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, "UTF-8") . "</p>";
                            echo "<p><strong>Phone Number:</strong> " . htmlspecialchars($phone, ENT_QUOTES, "UTF-8") . "</p>";
                            echo "<p><strong>Address:</strong> " . htmlspecialchars($address, ENT_QUOTES, "UTF-8") . "</p>";
                        } else {
                            echo "<p class='message error'>Could not save the registration. Check folder permissions and try again.</p>";
                        }
                    }
                }
            }
        } else {
            echo "<p class='message error'>Please submit the registration form first.</p>";
        }
        ?>

        <div class="button-group">
            <a class="back-button" href="registation.php">Back to Form</a>
        </div>
    </main>
</body>
</html>