<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration Form</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <h2>Student Registration Form</h2>

        <form action="REGISTRATION2.PHP" method="POST">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name"
                   placeholder="Enter your full name" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   placeholder="Enter your email" required>

            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone"
                   placeholder="Enter your phone number"
                   pattern="[0-9]{10}" maxlength="10" required>

            <label for="address">Address</label>
            <textarea id="address" name="address" rows="3"
                      placeholder="Enter your address" required></textarea>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="Enter password" minlength="6" required>

            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Confirm password" minlength="6" required>

            <div class="button-group">
                <input type="submit" value="Register" name="register">
                <input type="reset" value="Reset" name="reset">
            </div>
        </form>
    </main>
</body>
</html>