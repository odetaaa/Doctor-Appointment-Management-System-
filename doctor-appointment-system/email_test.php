<?php
require "mailer.php";

$result = sendMail(
  "EMAIL_MARRES@gmail.com",
  "Test Verification",
  "Ky eshte test per SMTP."
);

var_dump($result);