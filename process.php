<?php
include('inc/defaultheader.php');

session_start();


if (isset($_POST['submit'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $contact = $_POST['contact'];


    $sql = "INSERT INTO users(username, email, password, contact) VALUES (?, ?, ?, ?)";

    $stmt = $mysql->prepare($sql); 
    $stmt -> bind_param('sssi', $username, $email, $password, $contact); 

    if($stmt -> execute()){
        $response['status'] = "success"; 
        $response['message'] = "Registration Sucess! Your information added succesfully!";
    }
    else{
        $response['status'] = "error"; 
        $response['message'] = "Registration Failed!";
    }

    $stmt->close();
    $mysql->close();

    echo json_encode($response);

}
?>