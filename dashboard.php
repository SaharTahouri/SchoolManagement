<?php
require_once "guard.php";
requireRole(["principal", "academic_vp", "executive_vp", "student"]);

$targets = [
    "principal"    => "principal/index.php",
    "executive_vp" => "executive/index.php",
    "academic_vp"  => "academic/index.php",
    "student"      => "student/index.php",
];

redirectTo($targets[$_SESSION["role"]]);
