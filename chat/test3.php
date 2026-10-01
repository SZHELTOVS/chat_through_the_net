<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');
echo 'ok';