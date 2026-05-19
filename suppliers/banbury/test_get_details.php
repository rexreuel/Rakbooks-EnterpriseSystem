<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// FORCE CLEAR CACHE
ini_set('soap.wsdl_cache_enabled', 0);
ini_set('soap.wsdl_cache_ttl', 0);

$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl, [
        'trace' => 1,
        'exceptions' => true,
        'cache_wsdl' => WSDL_CACHE_NONE  // NO CACHE!
    ]);
    
    echo "<h2>Step 1: Check available functions</h2>";
    echo "<pre>";
    print_r($client->__getFunctions());
    echo "</pre>";
    
    echo "<hr>";
    echo "<h2>Step 2: Test Get Book Details</h2>";
    echo "<p>Fetching details for book_id: <strong>1</strong></p>";
    
    $result = $client->getBookDetails(1);
    $xml = simplexml_load_string($result);
    
    echo "<h3>Raw XML Response:</h3>";
    echo "<pre>";
    print_r($xml);
    echo "</pre>";
    
    if ($xml->status == 'found') {
        echo "<div style='background:#e8f5e9;padding:15px;border-radius:5px;margin-top:20px;'>";
        echo "<h3>✅ Book Found!</h3>";
        echo "<p><strong>Title:</strong> {$xml->title}</p>";
        echo "<p><strong>Author:</strong> {$xml->author}</p>";
        echo "<p><strong>Price:</strong> \${$xml->price}</p>";
        echo "<p><strong>Category:</strong> {$xml->category}</p>";
        echo "<p><strong>Supplier:</strong> {$xml->supplier}</p>";
        echo "</div>";
    } else {
        echo "<p style='color:red;'>❌ Book not found!</p>";
    }
    
    echo "<hr>";
    echo "<h3>Test 2: Try non-existent book (ID 9999)</h3>";
    $result2 = $client->getBookDetails(9999);
    $xml2 = simplexml_load_string($result2);
    echo "<pre>";
    print_r($xml2);
    echo "</pre>";
    
} catch (SoapFault $e) {
    echo "<strong style='color:red;'>SOAP Error:</strong> " . $e->getMessage();
    echo "<h3>Last Request:</h3>";
    echo "<pre>" . htmlspecialchars($client->__getLastRequest()) . "</pre>";
}
?>