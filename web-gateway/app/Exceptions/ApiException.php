<?php
 
namespace App\Exceptions;
 
use Exception;
 
class ApiException extends Exception
{
    public $code;
    public $message;
    public $data;

    public function __construct($code, $message, $data){
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }
}