<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/helpers.php';

use Symfony\Component\HttpFoundation\Request;

if (strpos($_SERVER['HTTP_HOST'], 'api.mailvio') !== false) {
    // enable cors for the api endpoints
    if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] != '') {
        header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
    }
    header('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
    header('Access-Control-Max-Age: 1000');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, api-key');

    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        exit;
    }

    require_once __DIR__ . '/proxy/RestProxy.php';
    require_once __DIR__ . '/proxy/CurlWrapper.php';
    $urlParts = explode('?', $_SERVER['REQUEST_URI']);
    if (empty($_SERVER['QUERY_STRING'])) {
        $_SERVER['QUERY_STRING'] = $urlParts[1] ?? '';
    }
    // create Request object based on global vars
    $request = Request::createFromGlobals();
    // get request uri path info with removed last slash
    $requestPath = rtrim($request->getPathInfo(), '/');
    // check if endpoint path is missing and return error message
    if ($requestPath == '/v3' || strpos($requestPath, 'reseller') !== false) {
        header("HTTP/1.1 400 Bad Request");
        echo "There is no such endpoint";
        exit;
    }

    $proxy = new \RestProxy\RestProxy($request, new \RestProxy\CurlWrapper([
        "api-key: {$request->headers->get('api-key')}",
        "Content-type: application/json",
    ]));

    $proxy->register($request->getUri(), 'https://api.sendinblue.com');
    $proxy->run();

    foreach ($proxy->getHeaders() as $header) {
        header($header);
    }

    echo $proxy->getContent();
    exit;
}
elseif ($_SERVER['HTTP_HOST'] == 'app.mailvio.com' || $_SERVER['HTTP_HOST'] == 'app.mailvio.xyz' || $_SERVER['HTTP_HOST'] == 'app.mailvio.net') {
    $config = getConfigs();
    $appDomain = $config['mailvio_dashboard_domain'];
    header("Location: $appDomain/login");
    exit;
}
