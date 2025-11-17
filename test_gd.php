<?php
// test_gd.php
if (extension_loaded('gd')) {
    echo "<h2 style='color:green; text-align:center; margin-top:50px;'>GD IS ENABLED!</h2>";
    echo "<p style='text-align:center;'>You can now upload photos!</p>";
    echo "<p style='text-align:center;'><a href='profile.php' style='color:blue;'>Go to Profile</a></p>";
} else {
    echo "<h2 style='color:red; text-align:center; margin-top:50px;'>GD STILL NOT ENABLED!</h2>";
    echo "<p style='text-align:center;'>Check <a href='phpinfo.php'>phpinfo()</a> for correct php.ini path.</p>";
}
?>