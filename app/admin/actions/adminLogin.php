<?php
    require_once "../../includes/helpers.php";

    /**
     * Start session
     */
    session_start();

    $post = $_POST;

    if (!empty($post)){
        /**
         * if username or password is missing from post data redirect to login page
         */
        if (!isset($post['username']) || !isset($post['password'])){
            header('Location: /admin');
            exit;
        }

        $username = strip_tags(trim($post['username']));
        $password = strip_tags(trim($post['password']));

        /**
         * check if username and password are equal to the values set in env variables
         */
        if ($username != config('admin')['username'] || $password != config('admin')['password']){
            header('Location: /admin');
            exit;
        }
        /**
         * set admin auth status in session
         */
        $_SESSION['adminIsAuthenticated'] = true;

        /**
         * redirect to dashboard
         */
        header('Location: /admin/dashboard');
        exit;
    } else {
        /**
         * redirect to login page
         */
        header('Location: /admin');
        exit;
    }