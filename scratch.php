<?php
$_POST['my_field'] = 'Hello CI4';
require 'vendor/autoload.php';
// Let's mock IncomingRequest
$req = \Config\Services::request();
$_POST['my_field'] = 'Changed after service init';
echo "Result: " . $req->getPost('my_field');
