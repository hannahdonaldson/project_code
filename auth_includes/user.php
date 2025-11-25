<?php

require_once 'db_login.php'; // Ensure this path is correct relative to user.php

$conn = new mysqli($hn, $un, $pw, $db);
if($conn->connect_error) die($conn->connect_error);

class User{

    public $user_id;
    public $username;
    public $user_type;

    function __construct($username){
        global $conn;

        $this->username = $username;

        $stmt = $conn->prepare("SELECT user_id, user_type FROM user WHERE username = ?");
        if (!$stmt) {
            die("Prepare failed in user.php: (" . $conn->errno . ") " . $conn->error);
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0){
            $row = $result->fetch_array(MYSQLI_ASSOC);
            $this->user_id = $row['user_id'];
            $this->user_type = $row['user_type'];
        } else {
            $this->user_id = null;
            $this->user_type = null;
        }
        $stmt->close();
    }

    function getUserType(){
        return $this->user_type;
    }
}

?>
