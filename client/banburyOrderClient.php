<?php
// /RAKBooks/client/banburyOrderClient.php
ini_set("soap.wsdl_cache_enabled", "0");

$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl, [
        'trace' => 1,
        'soap_version' => SOAP_1_1
    ]);

    // --------- REQUEST PAYLOAD ----------
    $params = [
        'bookid'       => 1,
        'bookQuantity' => 2,
        'customerid'   => 10,
        'cardNumber'   => "5555333322221111",
        'address'      => "Dubai, Business Bay"
    ];

    // --------- CALL SOAP FUNCTION ----------
    $resp = $client->proceedNewRequestBook($params);

    // SOAP server returns XML string → convert to SimpleXMLElement
    $xml = simplexml_load_string($resp);

    echo "<h3>Order Response</h3>";
    echo "Status: " . $xml->status . "<br>";
    echo "Message: " . $xml->message . "<br>";
    echo "Order ID: " . $xml->order_id . "<br>";

} catch (Exception $e) {
    echo "SOAP ERROR: " . $e->getMessage();
}
?>
