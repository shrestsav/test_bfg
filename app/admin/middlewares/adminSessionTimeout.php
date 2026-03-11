<?php
    /**
     * Start session
     */
    session_start();

    $time = $_SERVER['REQUEST_TIME'];
    /**
     * for a 4 hours timeout, specified in seconds
     */
    $timeout_duration = 4 * 3600;

    /**
     * Here we look for the user's lastActivity timestamp. If
     * it's set and indicates our $timeout_duration has passed,
     * blow away any previous $_SESSION data and start a new one.
     */
    if (isset($_SESSION['lastActivity']) &&
        ($time - $_SESSION['lastActivity']) > $timeout_duration) {
        session_unset();
        session_destroy();
        session_start();
    }

    /**
     * Finally, update lastActivity so that our timeout
     * is based on it and not the user's login time.
     */
    $_SESSION['lastActivity'] = $time;