let inactivityTime = function () {
    let time;
    window.onload = resetTimer;
    // DOM Events
    document.onmousemove = resetTimer;
    document.onkeypress = resetTimer;

    function logout() {
        alert("You are now logged out due to inactivity.");
        window.location.href = '/Poultrix/assets/pages/auth/logout.php';
    }

    function resetTimer() {
        clearTimeout(time);
        time = setTimeout(logout, 1800000);  // 1000 milliseconds = 1 second, 1800000 = 30 minutes
    }
};

inactivityTime();