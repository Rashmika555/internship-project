<?php
// backend/mongo.php

$manager = new MongoDB\Driver\Manager("mongodb://localhost:27017");

// Database & Collection namespace
$mongoNamespace = "internship.profiles";
