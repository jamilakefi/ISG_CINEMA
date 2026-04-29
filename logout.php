<?php
session_start();
include 'auth.php';

deconnecter();

// Détruire complètement la session
session_destroy();

header("Location: login.php?tab=login&bye=1");
exit;