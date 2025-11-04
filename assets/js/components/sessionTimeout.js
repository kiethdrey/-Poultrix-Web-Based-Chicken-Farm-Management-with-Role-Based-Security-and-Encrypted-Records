let inactivityTime = function () {
    let time;
    window.onload = resetTimer;
    document.onmousemove = resetTimer;
    document.onkeypress = resetTimer;

    function logout() {
        alert("You are now logged out due to inactivity.");
        window.location.href = '/assets/pages/auth/logout.php'; // ✅ Updated path
    }

    function resetTimer() {
        clearTimeout(time);
        time = setTimeout(logout, 1800000); // 30 minutes
    }
};

inactivityTime();
