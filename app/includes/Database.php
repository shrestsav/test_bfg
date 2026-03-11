<?php

namespace app\config;

require_once __DIR__ .'/helpers.php';

/**
 * Class Database
 */
class Database
{
    private $host;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    /**
     * Database constructor.
     */
    public function __construct()
    {
        $databaseConfigs = config('database');

        $this->host = $databaseConfigs['host'];
        $this->db_name = $databaseConfigs['database_name'];
        $this->username = $databaseConfigs['username'];
        $this->password = $databaseConfigs['password'];
    }

    /**
     * @return \PDO
     */
    public function getConnection(){

        $this->conn = null;

        $options = [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false
        ];

        try{
            $this->conn = new \PDO("mysql:host={$this->host};dbname={$this->db_name}", $this->username, $this->password , $options);
            $this->conn->exec("set names utf8");
        }catch(\PDOException $exception){
            logError("DB connection issue for host:{$this->host}, username:{$this->username}, password:{$this->password}", __FILE__, __LINE__, $exception);
            redirect_to_error_page(500, "Connection error");
        }

        return $this->conn;
    }

    /**
     * Method that returns last created record's ID
     *
     * @return mixed
     */
    public function lastInsertId(){
        return $this->conn->lastInsertId();
    }

    /**
     * Method to perform mysql SELECT action
     *
     * @param $table
     * @param array $columns
     * @param array $where
     * @param bool $multiple if you want to return multiple rows
     *
     * @return mixed
     */
    public function selectDataFromDb($table , $columns = [] , $where = [] , $multiple = false){

        $selectStr = '*';
        $whereStr = '';

        if (count($columns)){
            $selectStr = implode(',' , $columns);
        }

        if(count($where)){
            $whereStr = 'WHERE ';

            foreach ($where as $key => $value){
                if (is_array($value)){
                    $whereStr .= "`" . $key . "`" . ' IN' . " ('" . implode("', '", $value) ."')";
                } else {
                    $whereStr .= "`" . $key . "`" . '=' . "'" . $value ."'";
                }
                if (strlen(next($where))) $whereStr .= "AND ";
            }
        }

        $query = $this->conn->prepare("SELECT {$selectStr} FROM {$table} {$whereStr}");
        $query->execute();

        return $multiple ? $query->fetchAll() : $query->fetch();
    }

    /**
     * Method to perform mysql INSERT INTO action
     *
     * @param $table
     * @param $data
     */
    public function insertDataToDb($table , $data){

        $columnsStr = implode(',' , array_keys($data));
        $valuesStr = '';

        foreach ($data as $value){
            $valuesStr .= "'" . $value . "'";

            if (strlen(next($data))){
                $valuesStr .= ',';
            }
        }

        try{
            $query = $this->conn->prepare("INSERT INTO {$table} ({$columnsStr}) VALUES ({$valuesStr})");
        }
        catch(\PDOException $exception){
            errorLog("Failed to prepare SQL: INSERT INTO {$table} ({$columnsStr}) VALUES ({$valuesStr}). Error message: ".$exception->getMessage(), "CRITICAL", __FILE__, __LINE__);
            exit;
        }

        return $query->execute();

    }

    /**
     * Method to perform mysql UPDATE action
     *
     * @param $table
     * @param $data
     * @param $where
     *
     * @return mixed
     */
    public function updateDataInDb($table , $data , $where = []){

        $dataStr = '';
        $whereStr = '';

        foreach ($data as $key => $value){
            $dataStr .= $key . '=' . "'" . $value . "'";
            if (strlen(next($data))) $dataStr .= ",";
        }

        if(count($where)){
            $whereStr = 'WHERE ';

            foreach ($where as $key => $value){
                $whereStr .= $key . '=' . "'" . $value ."'";
                if (strlen(next($where))) $whereStr .= "AND ";
            }
        }

        try{
            $query = $this->conn->prepare("UPDATE {$table} SET {$dataStr} {$whereStr}");
        }
        catch(\PDOException $exception){
            errorLog("Failed to prepare SQL: UPDATE {$table} SET {$dataStr} {$whereStr}. Error message: ".$exception->getMessage(), "CRITICAL", __FILE__, __LINE__);
            exit;
        }

        return $query->execute();
    }

    /**
     * Method to perform mysql DELETE action
     *
     * @param $table
     * @param $column
     * @param $value
     *
     * @return mixed
     */
    public function deleteDataFromDb($table , $column , $value){
        try{
            $query = $this->conn->prepare("DELETE FROM {$table} WHERE {$column}='{$value}'");
        }
        catch(\PDOException $exception){
            errorLog("Failed to prepare SQL: DELETE FROM {$table} WHERE {$column}='{$value}. Error message: ".$exception->getMessage(), "CRITICAL", __FILE__, __LINE__);
            exit;
        }

        return $query->execute();
    }

    /**
     * A function to just write your own damn query
     *
     *@param string $sql with YOUR query and binded params
     *@param array $params array where keys are the binders and the values the values of the binders.
     *@param tinyint $multiple 0 if you don't want to fetch. 1 for 1 row. and 2 for multiple.
     *
     *@return mixed
    */
    public function query($sql, $params, $multiple = 0){

        try{
            $query = $this->conn->prepare($sql);
            $query->execute($params);
        }
        catch(\PDOException $exception){
            errorLog("Failed to execute SQL: $sql with params: ".json_encode($params).". Error message: ".$exception->getMessage(), "CRITICAL", __FILE__, __LINE__);
            exit;
        }


        switch($multiple){
            case "0":
                return true;
                break;
            case "1":
                return $query->fetch();
                break;
            case "2":
                return $query->fetchAll();
                break;
        }
    }

    /**
     * Begin DB transaction
     */
    public function beginTransaction(){
        $this->conn->beginTransaction();
    }

    /**
     * Commit DB changes
     */
    public function commit(){
        $this->conn->commit();
    }

    /**
     * Rollback DB changes
     */
    public function rollback(){
        $this->conn->rolback();
    }
}
