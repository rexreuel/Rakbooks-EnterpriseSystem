<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// FORCE NO CACHE
ini_set('soap.wsdl_cache_enabled', 0);
ini_set('soap.wsdl_cache_ttl', 0);

$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl, [
        'trace' => 1,
        'exceptions' => true,
        'cache_wsdl' => WSDL_CACHE_NONE
    ]);
    
    echo "<h2>Test: Cancel Reservation</h2>";
    
    // CHANGE THIS to your actual order ID from the SQL insert
    $orderId = 7;  // ← CHANGE THIS!
    $customerId = 123;
    
    echo "<p>Attempting to cancel order ID: <strong>$orderId</strong> for customer: <strong>$customerId</strong></p>";
    
    // First cancellation (should succeed)
    echo "<h3>Test 1: First cancellation attempt</h3>";
    $result = $client->cancelReservation($orderId, $customerId);
    $xml = simplexml_load_string($result);
    
    echo "<pre>";
    print_r($xml);
    echo "</pre>";
    
    if ($xml->status == 'success') {
        echo "<div style='background:#e8f5e9;padding:15px;border-radius:5px;'>";
        echo "<h3>✅ Success!</h3>";
        echo "<p>{$xml->message}</p>";
        echo "</div>";
    } else {
        echo "<div style='background:#ffebee;padding:15px;border-radius:5px;'>";
        echo "<h3>❌ Failed</h3>";
        echo "<p>{$xml->message}</p>";
        echo "</div>";
    }
    
    echo "<hr>";
    
    // Second cancellation (should fail - already cancelled)
    echo "<h3>Test 2: Try cancelling again (should fail)</h3>";
    $result2 = $client->cancelReservation($orderId, $customerId);
    $xml2 = simplexml_load_string($result2);
    
    echo "<pre>";
    print_r($xml2);
    echo "</pre>";
    
    if ($xml2->status == 'failure') {
        echo "<div style='background:#fff3cd;padding:15px;border-radius:5px;'>";
        echo "<h3>✅ Correctly prevented duplicate cancellation!</h3>";
        echo "<p>{$xml2->message}</p>";
        echo "</div>";
    }
    
    echo "<hr>";
    
    // Test wrong customer ID
    echo "<h3>Test 3: Try cancelling with wrong customer ID (should fail)</h3>";
    $result3 = $client->cancelReservation($orderId, 999);
    $xml3 = simplexml_load_string($result3);
    
    echo "<pre>";
    print_r($xml3);
    echo "</pre>";
    
} catch (SoapFault $e) {
    echo "<strong style='color:red;'>SOAP Error:</strong> " . $e->getMessage();
    echo "<pre>" . htmlspecialchars($client->__getLastRequest()) . "</pre>";
}
?>