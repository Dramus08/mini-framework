<h1>hello la famille</h1>

<?php
require '../vendor/autoload.php';

use Router\Route;
use Router\Router;
//$mailer =new \Core\Mailer();
echo "".($title ??"Brouillon")."</br>";

abstract class AppException extends Exception {}

class ExceptionALL extends AppException {
   protected $timestamp; 
public function __construct($message=NULL, $code=0)
 {
 parent::__construct($message, $code); 
 $this->timestamp = time(); 
 }

 public function getTimestamp(){
  return $this->timestamp;
 }
}
 function inverse($x) {
    if (!$x) {
        throw new Exception('Division par zéro.');
    }
    else return 1/$x;
 }
echo dirname(__FILE__); echo "\n";
echo __FILE__;echo "\n";

echo __LINE__; echo "\n";

 $s=new Attribute();$r=new ArrayObject(); $i=new Attribute();$o=$s;

echo  "verification : i==s = ". $i==$s."\n"; 
echo "verification : i===o = ". $i===$o."\n";
echo "verification : i===o = ". $i==$o."\n";
 ?> 