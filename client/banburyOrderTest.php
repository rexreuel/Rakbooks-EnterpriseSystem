<?php
ini_set("soap.wsdl_cache_enabled", "0");

$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl, [
        'trace' => 1,
        'soap_version' => SOAP_1_1
    ]);

    $params = [
        'bookid' => 1,
        'bookQuantity' => 1,
        'customerid' => 55,
        'cardNumber' => "5555444433332222",
        'address' => "SOAP Test Address"
    ];

    $resp = $client->proceedNewRequestBook($params);

    $xml = simplexml_load_string($resp);    

    echo "<pre>";
    print_r($xml);
    echo "</pre>";

} catch (Exception $e) {
    echo "SOAP ERROR: " . $e->getMessage();
}
