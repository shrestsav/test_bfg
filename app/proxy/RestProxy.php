<?php
namespace RestProxy;

use Symfony\Component\HttpFoundation\Request;

class RestProxy
{
    const GET = "GET";
    const POST = "POST";
    const DELETE = "DELETE";
    const PUT = "PUT";
    const OPTIONS = "OPTIONS";

    private $request;
    private $curl;
    private $map;
    private $content;
    private $headers;

    private $actions = [
        self::GET     => 'doGet',
        self::POST    => 'doPost',
        self::DELETE  => 'doDelete',
        self::PUT     => 'doPut',
        self::OPTIONS => 'doOptions',
    ];

    public function __construct(Request $request, CurlWrapper $curl)
    {
        $this->request = $request;
        $this->curl    = $curl;
    }

    public function register($name, $url)
    {
        $this->map[$name] = $url;
    }

    public function run()
    {
        $url = $this->request->getPathInfo();
        foreach ($this->map as $name => $mapUrl) {
            return $this->dispatch($mapUrl . str_replace("/{$name}", NULL, $url));
        }
        throw new \Exception("Not match");
    }

    public function getHeaders()
    {
        return $this->headers;
    }

    public function getContent()
    {
        return $this->content;
    }

    private function dispatch($url)
    {
        // get request method
        $requestMethod = $this->request->getMethod();
        // if request method is GET take the query param from url
        if ($requestMethod == self::GET){
            $queryString = $this->request->getQueryString();
        } else {
            // if request is POST,PUT or DELETE take the body data
            $requestBodyData = $this->request->request->all();
            // sometimes the data could be sent as raw so the $this->request->request->all() could be empty
            if (empty($requestBodyData)){
                // takes raw data from the request
                $requestBodyJsonData = file_get_contents('php://input');
                // decode json raw data into array
                $requestBodyData = json_decode($requestBodyJsonData, true);
            }

            $queryString = $requestBodyData;
        }

        $action        = $this->getActionName($this->request->getMethod());
        $this->content = $this->curl->$action($url, $queryString);
        $this->headers = $this->curl->getHeaders();
    }

    private function getActionName($requestMethod)
    {
        if (!array_key_exists($requestMethod, $this->actions)) throw \Exception("Method not allowed");

        return $this->actions[$requestMethod];
    }
}