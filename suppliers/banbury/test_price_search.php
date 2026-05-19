<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl, [
        'trace' => 1,
        'exceptions' => true
    ]);
    
    echo "<h2>Test 1: Search books between $10 and $30</h2>";
    $result = $client->SearchAllBook('', '', '', 10.00, 30.00);
    
    $xml = simplexml_load_string($result);
    echo "<pre>";
    print_r($xml);
    echo "</pre>";
    
} catch (SoapFault $e) {
    echo "SOAP Error: " . $e->getMessage();
    echo "<pre>" . $client->__getLastRequest() . "</pre>";
}
?>