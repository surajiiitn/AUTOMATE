function forgotPassword() {
    let email = prompt("Please enter your email address to reset your password:", "");

    if (email != null && email != "") {
        
        alert("A password reset link has been sent to " + email + " (Simulated)");

    } else if (email === "") {
        alert("Email cannot be empty.");
    }
}